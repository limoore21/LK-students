<?php

namespace App\Services\Schedule;

use App\Models\Schedule\ScheduleImport;
use App\Models\User;
use App\Services\Schedule\Import\ScheduleGroupRegistrar;
use App\Services\Schedule\Import\ScheduleImportListParser;
use App\Services\Schedule\Import\ScheduleImportReader;
use App\Services\Schedule\Import\ScheduleImportRejected;
use App\Services\Schedule\Import\ScheduleImportWriter;
use App\Support\ScheduleGridParser;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Импорт расписания из файла (.xlsx, .csv).
 *
 * Поддерживаются два вида файлов:
 *  - «сетка» (дни по строкам, группы по столбцам) — как в реальных файлах учебной части;
 *  - плоский список (одна строка = одно занятие).
 *
 * Сам сервис отвечает за сценарий и сообщения о результате; чтение файла,
 * разбор, группы и запись в базу вынесены в App\Services\Schedule\Import\*.
 */
class ScheduleImportService
{
    public function __construct(
        private readonly ScheduleAccessService $accessService,
        private readonly ScheduleWriteLockService $writeLock,
        private readonly ScheduleImportReader $reader,
        private readonly ScheduleImportListParser $listParser,
        private readonly ScheduleGroupRegistrar $groups,
        private readonly ScheduleImportWriter $writer,
    ) {
    }

    /**
     * Импорт файла расписания на две недели.
     * Возвращает результат: success, created, updated, removed, permanent_rooms,
     * need_assignment, groups_count, errors, warnings, message.
     *
     * @param  bool  $replace  Заменять расписание на даты из файла (удалять занятия,
     *                         которых в файле нет). Иначе только добавлять и обновлять.
     * @param  bool  $createMissingGroups  Создавать группы из файла, которых нет в системе.
     */
    public function import(User $actor, UploadedFile $file, bool $replace = true, bool $createMissingGroups = false): array
    {
        if (! $this->accessService->canManage($actor)) {
            throw new AuthorizationException('Импорт расписания доступен только учебной части.');
        }

        $fileName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $rows = $this->reader->read($file, $extension);
        } catch (\Throwable $e) {
            report($e);

            $message = 'Не удалось безопасно прочитать файл. Проверьте, что это корректный CSV или XLSX-файл.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        if (empty($rows['header'])) {
            $message = 'Файл пустой или не содержит заголовков.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        $table = $rows['data'] === []
            ? [$rows['header']]
            : array_merge([$rows['header']], $rows['data']);

        if (ScheduleGridParser::looksLikeGrid($table)) {
            return $this->importGrid($actor, $fileName, $rows, $replace, $createMissingGroups);
        }

        return $this->importList($actor, $fileName, $rows, $replace);
    }

    /**
     * Импорт файла-«сетки»: дни по строкам, группы по столбцам.
     *
     * @param  array{header: array, data: array}  $rows
     */
    private function importGrid(User $actor, string $fileName, array $rows, bool $replace, bool $createMissing = false): array
    {
        $table = array_merge([$rows['header']], $rows['data']);
        $parsed = ScheduleGridParser::parse($table);

        if ($parsed['lessons'] === []) {
            $message = 'В файле не найдено ни одного занятия. Проверьте, что в первой строке — названия групп, '
                .'во втором столбце — номера пар, а в первом — даты вида «Пн 09.11.26».';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        $existing = $this->groups->allByName();

        $missing = array_values(array_filter(
            $parsed['groups'],
            fn ($name) => ! $existing->has(mb_strtolower(trim($name)))
        ));

        if ($missing !== [] && ! $createMissing) {
            $message = 'В файле есть группы, которых нет в системе: '
                .implode(', ', array_slice($missing, 0, 15))
                .(count($missing) > 15 ? ' и ещё '.count($missing) - 15 : '')
                .'. Поставьте галочку «Создать отсутствующие группы» и загрузите файл снова.';

            $this->logImport($actor, $fileName, 'error', $message);

            $result = $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
            $result['missing_groups'] = $missing;

            return $result;
        }

        $errors = $parsed['errors'];

        // Сначала валидируем весь файл: некорректные строки не должны оставлять
        // созданные из него группы в базе.
        if ($errors !== []) {
            $message = 'В файле есть строки, которые не удалось разобрать ('.count($errors).'). '
                .'Исправьте их и загрузите файл снова.';

            $this->logImport($actor, $fileName, 'error', $message.' '.implode(' ', array_slice($errors, 0, 20)));

            return $this->result(false, 0, 0, 0, 0, 0, $errors, $message);
        }

        try {
            return DB::transaction(function () use ($actor, $fileName, $replace, $parsed, $createMissing) {
                $this->writeLock->acquire();

                // Обновляем справочник после получения блокировки, чтобы два
                // параллельных импорта не создали одну и ту же группу.
                $existing = $this->groups->allByName();
                $missing = array_values(array_filter(
                    $parsed['groups'],
                    fn ($name) => ! $existing->has(mb_strtolower(trim($name)))
                ));

                if ($missing !== [] && $createMissing) {
                    $this->groups->createMissing($missing, $existing);
                }

                $items = [];
                $seen = [];

                foreach ($parsed['lessons'] as $lesson) {
                    $group = $existing->get(mb_strtolower(trim($lesson['group'])));

                    if ($group === null) {
                        continue;
                    }

                    $key = $group->id.'|'.$lesson['date'].'|'.$lesson['pair_number'].'|'.$lesson['subgroup'];

                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;

                    $items[] = [
                        'excel_row' => $lesson['row'],
                        'group_id' => $group->id,
                        'group_name' => $group->name,
                        'date' => $lesson['date'],
                        'pair_number' => $lesson['pair_number'],
                        'subject_name' => $lesson['subject'],
                        'teacher_name' => $lesson['teacher'],
                        'room_number' => $lesson['room'],
                        'subgroup' => $lesson['subgroup'],
                    ];
                }

                $result = $this->save($actor, $fileName, $items, $replace, $parsed['dates']);

                if (! $result['success']) {
                    // save() returns business errors as a result; throwing here rolls
                    // back newly-created groups and any nested writes before returning it.
                    throw new ScheduleImportRejected($result);
                }

                return $result;
            });
        } catch (ScheduleImportRejected $exception) {
            $result = $exception->result;

            // The failed transaction also rolls back save()'s log entry.
            $this->logImport($actor, $fileName, 'error', $result['message']);

            return $result;
        }
    }

    /**
     * Импорт файла-списка: одна строка = одно занятие.
     *
     * @param  array{header: array, data: array}  $rows
     */
    private function importList(User $actor, string $fileName, array $rows, bool $replace): array
    {
        $parsed = $this->listParser->parse($rows, $this->groups->allByName());

        if ($parsed['fatal']) {
            $message = $parsed['errors'][0] ?? 'Файл не соответствует формату.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, $parsed['errors'], $message);
        }

        if (! empty($parsed['errors'])) {
            $message = 'Обнаружены ошибки в файле. Исправьте строки и повторите загрузку. ' . implode(' ', $parsed['errors']);
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, $parsed['errors'], $message);
        }

        if (empty($parsed['items'])) {
            $message = 'В файле нет строк с данными.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        return $this->save($actor, $fileName, $parsed['items'], $replace, null);
    }

    /**
     * Проверить конфликты, записать занятия в базу и записать результат импорта в журнал.
     *
     * @param  array<int, array<string, mixed>>  $items  разобранные занятия
     * @param  array<int, string>|null  $dates  даты из файла (Y-m-d); null — вычислить из $items
     */
    private function save(User $actor, string $fileName, array $items, bool $replace, ?array $dates): array
    {
        if ($items === []) {
            $message = 'В файле нет строк с данными.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        return DB::transaction(function () use ($actor, $fileName, $items, $replace, $dates) {
            $this->writeLock->acquire();

            if ($dates === null) {
                $dates = array_values(array_unique(array_map(fn ($i) => $i['date'], $items)));
            }

            $groupIdsInFile = array_values(array_unique(array_map(fn ($i) => (int) $i['group_id'], $items)));

            // Ошибки (занятость преподавателя) блокируют импорт, пересечения кабинетов — предупреждения.
            $conflicts = $this->writer->checkDbConflicts($items, $groupIdsInFile, $dates, $replace);

            if (! empty($conflicts['errors'])) {
                $message = 'Обнаружены конфликты с текущим расписанием. '.implode(' ', $conflicts['errors']);
                $this->logImport($actor, $fileName, 'error', $message);

                return $this->result(false, 0, 0, 0, 0, 0, $conflicts['errors'], $message);
            }

            // Предупреждения не блокируют импорт: пересечения кабинетов в базе и внутри файла.
            $warnings = array_values(array_unique(array_merge(
                $conflicts['warnings'],
                $this->writer->roomOverlaps($items),
            )));

            $stats = $this->writer->persist($actor, $items, $replace, $dates);

            $message = "Файл {$fileName} успешно импортирован. Загружено ".($stats['created'] + $stats['updated'])
                ." занятий для {$stats['groups_count']} учебных групп (новых: {$stats['created']}, обновлено: {$stats['updated']}).";

            if ($replace) {
                $message .= " Удалено устаревших занятий: {$stats['removed']}.";
            }

            $message .= " Назначено постоянных кабинетов: {$stats['permanent_rooms']}. Требуют ежедневного назначения: {$stats['need_assignment']}.";

            if ($warnings !== []) {
                $message .= ' Предупреждений: '.count($warnings).'.';
            }

            $this->logImport($actor, $fileName, 'success', $message);

            return $this->result(
                true,
                $stats['created'],
                $stats['updated'],
                $stats['permanent_rooms'],
                $stats['need_assignment'],
                $stats['groups_count'],
                [],
                $message,
                $stats['removed'],
                $warnings,
            );
        });
    }

    private function logImport(User $actor, string $fileName, string $status, string $message): void
    {
        ScheduleImport::create([
            'group_id' => null,
            'uploaded_by' => $actor->id,
            'file_name' => $fileName,
            'status' => $status,
            'message' => mb_substr($message, 0, 5000),
            'imported_at' => now(),
        ]);
    }

    private function result(bool $success, int $created, int $updated, int $permanentRooms, int $needAssignment, int $groupsCount, array $errors, string $message, int $removed = 0, array $warnings = []): array
    {
        return [
            'success' => $success,
            'created' => $created,
            'updated' => $updated,
            'removed' => $removed,
            'permanent_rooms' => $permanentRooms,
            'need_assignment' => $needAssignment,
            'groups_count' => $groupsCount,
            'errors' => $errors,
            'warnings' => $warnings,
            'message' => $message,
        ];
    }
}
