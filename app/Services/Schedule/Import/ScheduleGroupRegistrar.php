<?php

namespace App\Services\Schedule\Import;

use App\Models\Group;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Поиск групп из файла и создание отсутствующих.
 *
 * Группы учебной части постоянны: создаются один раз, дальше каждый год
 * меняется только состав курсантов.
 */
class ScheduleGroupRegistrar
{
    /**
     * Все группы, ключ — название в нижнем регистре (без пробелов по краям).
     *
     * @return Collection<string, Group>
     */
    public function allByName(): Collection
    {
        return Group::query()
            ->get()
            ->keyBy(fn (Group $g) => mb_strtolower(trim($g->name)));
    }

    /**
     * Создать перечисленные группы и вернуть их в том же справочнике.
     *
     * @param  array<int, string>  $names
     * @param  Collection<string, Group>  $existing
     * @return Collection<string, Group>
     */
    public function createMissing(array $names, Collection $existing): Collection
    {
        if ($names === []) {
            return $existing;
        }

        $companyId = $this->defaultCompanyId();

        DB::transaction(function () use ($names, $companyId, $existing) {
            foreach ($names as $name) {
                $group = Group::create([
                    'name' => trim($name),
                    'course' => self::courseFromName($name),
                    'company_id' => $companyId,
                ]);

                $existing->put(mb_strtolower(trim($name)), $group);
            }
        });

        return $existing;
    }

    /**
     * Курс из названия группы: «11 ММ» -> 1, «31 ИСП» -> 3.
     *
     * Группы постоянны, меняется только состав: первая цифра — курс.
     * Если название не по шаблону — курс не заполняем.
     */
    public static function courseFromName(string $name): ?int
    {
        if (! preg_match('#^\s*([1-6])\d#u', trim($name), $match)) {
            return null;
        }

        return (int) $match[1];
    }

    /**
     * Отделение и рота по умолчанию — для групп, созданных при импорте.
     *
     * study_groups.company_id обязателен (NOT NULL), поэтому перед созданием
     * группы нужна хотя бы одна рота. Если справочники пусты — создаём.
     *
     * Отдельной модели Department/Company в проекте пока нет (таблицы общие
     * для журнала и достижений), поэтому здесь единственное место модуля,
     * где используется конструктор запросов к этим справочникам.
     */
    private function defaultCompanyId(): int
    {
        $departmentId = DB::table('departments')->orderBy('id')->value('id');

        if ($departmentId === null) {
            $departmentId = DB::table('departments')->insertGetId([
                'name' => 'Учебное отделение',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $companyId = DB::table('companies')
            ->where('department_id', $departmentId)
            ->orderBy('id')
            ->value('id');

        if ($companyId === null) {
            $companyId = DB::table('companies')->insertGetId([
                'department_id' => $departmentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return (int) $companyId;
    }
}
