<?php

namespace Database\Seeders\Achievements;

use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\AchievementReviewHistory;
use App\Models\Achievements\StudentAchievement;
use App\Models\EducationalProcess\StudentProfile;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Тестовые данные для проверки модерации достижений.
 *
 * Запуск:  php artisan db:seed --class=AchievementModerationTestSeeder
 *
 * Учётные записи (пароль у всех: password):
 *   curator1@lk.test — классный руководитель группы ИСП-31
 *   curator2@lk.test — классный руководитель группы ИСП-32
 *   cadet1@lk.test, cadet2@lk.test, cadet3@lk.test — курсанты ИСП-31
 *   cadet4@lk.test — курсант ИСП-32
 *
 * Сидер можно запускать повторно — записи обновляются, а не дублируются.
 */
class AchievementModerationTestSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([AchievementCategorySeeder::class, AchievementLevelSeeder::class]);

        $curator1 = $this->user('curator1@lk.test', 'Петрова Анна Сергеевна', 'curator');
        $curator2 = $this->user('curator2@lk.test', 'Смирнов Олег Викторович', 'curator');

        $isp31 = $this->group('ИСП-31', $curator1);
        $isp32 = $this->group('ИСП-32', $curator2);

        $cadet1 = $this->cadet('cadet1@lk.test', ['Иванов', 'Иван', 'Петрович'], $isp31);
        $cadet2 = $this->cadet('cadet2@lk.test', ['Сидорова', 'Мария', 'Андреевна'], $isp31);
        $cadet3 = $this->cadet('cadet3@lk.test', ['Кузнецов', 'Алексей', 'Игоревич'], $isp31);
        $cadet4 = $this->cadet('cadet4@lk.test', ['Морозов', 'Дмитрий', 'Олегович'], $isp32);

        // --- Очередь куратора 1 (должна идти от ранних к поздним: 001 → 002 → 003)
        $this->achievement('ACH-2026-TST001', $cadet1, [
            'title' => '1 место в городской олимпиаде по информатике',
            'category' => 'academic', 'level' => 'city',
            'achieved_at' => now()->subWeeks(3),
            'student_comment' => 'Олимпиада проходила на базе АГТУ, личный зачёт.',
            'submitted_at' => now()->subDays(3),
        ], 'pdf');

        $this->achievement('ACH-2026-TST002', $cadet2, [
            'title' => 'Участие в региональных соревнованиях по плаванию',
            'category' => 'sport', 'level' => 'regional',
            'achieved_at' => now()->subMonth(),
            'submitted_at' => now()->subDays(2),
        ], 'jpg');

        $this->achievement('ACH-2026-TST003', $cadet1, [
            'title' => 'Сертификат волонтёра городского марафона',
            'category' => 'volunteering', 'level' => 'city',
            'achieved_at' => now()->subWeeks(2),
            'show_in_profile' => false,
            'submitted_at' => now()->subHours(5),
        ], 'png');

        // --- История: одобренная заявка
        $this->achievement('ACH-2026-TST004', $cadet2, [
            'title' => 'Диплом участника научной конференции «Шаг в будущее»',
            'category' => 'science', 'level' => 'national',
            'achieved_at' => now()->subMonths(2),
            'status' => 'approved',
            'submitted_at' => now()->subDays(10),
            'reviewed_by' => $curator1->id,
            'reviewed_at' => now()->subDays(9),
            'reviewer_comment' => 'Отличный результат!',
        ], 'pdf');

        // --- История: отклонённая заявка и её повторная подача (parent_id)
        $rejected = $this->achievement('ACH-2026-TST005', $cadet3, [
            'title' => 'Грамота за победу в конкурсе чтецов',
            'category' => 'creative', 'level' => 'regional',
            'achieved_at' => now()->subMonth(),
            'status' => 'rejected',
            'submitted_at' => now()->subDays(8),
            'reviewed_by' => $curator1->id,
            'reviewed_at' => now()->subDays(7),
            'rejection_reason' => 'Неверно выбран уровень: в грамоте указан городской конкурс.',
        ], 'jpg');

        $this->achievement('ACH-2026-TST006', $cadet3, [
            'title' => 'Грамота за победу в конкурсе чтецов',
            'category' => 'creative', 'level' => 'city',
            'achieved_at' => now()->subMonth(),
            'student_comment' => 'Исправил уровень на городской.',
            'parent_id' => $rejected->id,
            'submitted_at' => now()->subDay(),
        ], 'jpg');

        // --- Черновик: куратор его видеть не должен
        $this->achievement('ACH-2026-TST007', $cadet3, [
            'title' => 'Черновик: участие в шахматном турнире',
            'category' => 'sport', 'level' => 'institute',
            'achieved_at' => now()->subDays(4),
            'status' => 'draft',
        ]);

        // --- Заявка группы ИСП-32: куратор 1 получит 403, видит только куратор 2
        $this->achievement('ACH-2026-TST008', $cadet4, [
            'title' => '2 место во всероссийском хакатоне',
            'category' => 'academic', 'level' => 'national',
            'achieved_at' => now()->subWeeks(1),
            'submitted_at' => now()->subDays(4),
        ], 'pdf');
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'role' => $role, 'password' => Hash::make('password'), 'email_verified_at' => now()]
        );
    }

    private function group(string $name, User $curator): Group
    {
        // Моделей отделений и рот в проекте пока нет — используем query builder
        $departmentId = DB::table('departments')->where('name', 'Тестовое отделение')->value('id')
            ?? DB::table('departments')->insertGetId([
                'name' => 'Тестовое отделение', 'created_at' => now(), 'updated_at' => now(),
            ]);

        $companyId = DB::table('companies')->where('department_id', $departmentId)->value('id')
            ?? DB::table('companies')->insertGetId([
                'department_id' => $departmentId, 'created_at' => now(), 'updated_at' => now(),
            ]);

        return Group::updateOrCreate(
            ['name' => $name],
            ['company_id' => $companyId, 'course' => 3, 'curator_id' => $curator->id]
        );
    }

    private function cadet(string $email, array $fio, Group $group): User
    {
        [$lastName, $firstName, $middleName] = $fio;

        $cadet = $this->user($email, "{$lastName} {$firstName}", 'user');

        $profile = StudentProfile::updateOrCreate(
            ['user_id' => $cadet->id],
            [
                'last_name' => $lastName,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'course' => $group->course,
                'group_name' => $group->name,
            ]
        );
        // group_id нет в $fillable у StudentProfile
        $profile->forceFill(['group_id' => $group->id])->save();

        return $cadet;
    }

    private function achievement(string $number, User $cadet, array $data, ?string $fileType = null): StudentAchievement
    {
        $status = $data['status'] ?? 'pending';

        $attributes = [
            'user_id' => $cadet->id,
            'group_id' => $cadet->profile()->value('group_id'),
            'category_id' => AchievementCategory::where('code', $data['category'])->value('id'),
            'level_id' => AchievementLevel::where('code', $data['level'])->value('id'),
            'title' => $data['title'],
            'achieved_at' => $data['achieved_at'],
            'student_comment' => $data['student_comment'] ?? null,
            'show_in_profile' => $data['show_in_profile'] ?? true,
            'status' => $status,
            'parent_id' => $data['parent_id'] ?? null,
            'submitted_at' => $data['submitted_at'] ?? null,
            'reviewed_by' => $data['reviewed_by'] ?? null,
            'reviewed_at' => $data['reviewed_at'] ?? null,
            'rejection_reason' => $data['rejection_reason'] ?? null,
            'reviewer_comment' => $data['reviewer_comment'] ?? null,
        ];

        if ($fileType !== null) {
            $attributes = array_merge($attributes, $this->storeDocument($number, $cadet, $fileType));
        }

        $achievement = StudentAchievement::updateOrCreate(['request_number' => $number], $attributes);

        // История проверок пересоздаётся при каждом запуске сидера
        $achievement->history()->delete();

        if ($status !== 'draft') {
            AchievementReviewHistory::create([
                'achievement_id' => $achievement->id,
                'reviewer_id' => $cadet->id,
                'action' => $achievement->parent_id ? 'reopened' : 'submitted',
                'comment' => $achievement->student_comment,
                'created_at' => $achievement->submitted_at,
            ]);
        }

        if (in_array($status, ['approved', 'rejected'], true)) {
            AchievementReviewHistory::create([
                'achievement_id' => $achievement->id,
                'reviewer_id' => $achievement->reviewed_by,
                'action' => $status,
                'reason' => $achievement->rejection_reason,
                'comment' => $achievement->reviewer_comment,
                'created_at' => $achievement->reviewed_at,
            ]);
        }

        return $achievement;
    }

    /**
     * Кладёт тестовый файл в закрытое хранилище storage/app/private/achievements.
     */
    private function storeDocument(string $number, User $cadet, string $type): array
    {
        $profile = $cadet->profile;
        $latinName = $this->transliterate("{$profile->last_name} {$profile->first_name}");

        [$content, $mime] = match ($type) {
            'pdf' => [$this->makePdf($number, $latinName), 'application/pdf'],
            'jpg' => [$this->makeImage($number, $latinName, 'jpg'), 'image/jpeg'],
            'png' => [$this->makeImage($number, $latinName, 'png'), 'image/png'],
        };

        $path = "achievements/user_{$cadet->id}/{$number}.{$type}";
        Storage::disk('local')->put($path, $content);

        return [
            'document_path' => $path,
            'document_original_name' => "Грамота_{$number}.{$type}",
            'document_mime' => $mime,
            'document_size' => strlen($content),
        ];
    }

    /**
     * Простейший одностраничный PDF (стандартный шрифт Helvetica поддерживает только латиницу).
     */
    private function makePdf(string $number, string $name): string
    {
        $stream = "BT /F1 32 Tf 170 700 Td (DIPLOMA) Tj ET\n"
            . "BT /F1 16 Tf 72 640 Td (Awarded to: {$name}) Tj ET\n"
            . "BT /F1 14 Tf 72 610 Td (Test document for achievement moderation) Tj ET\n"
            . "BT /F1 12 Tf 72 580 Td (Request: {$number}) Tj ET\n"
            . "BT /F1 10 Tf 72 100 Td (LK-students test seeder) Tj ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * Картинка «грамоты» через GD. Если расширение GD не установлено — минимальная картинка 1×1.
     */
    private function makeImage(string $number, string $name, string $type): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode($type === 'png'
                ? 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg=='
                : '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        }

        $image = imagecreatetruecolor(800, 560);
        $background = imagecolorallocate($image, 255, 250, 235);
        $border = imagecolorallocate($image, 180, 140, 40);
        $text = imagecolorallocate($image, 60, 50, 30);

        imagefill($image, 0, 0, $background);
        imagesetthickness($image, 8);
        imagerectangle($image, 20, 20, 779, 539, $border);
        imagesetthickness($image, 2);
        imagerectangle($image, 40, 40, 759, 519, $border);

        imagestring($image, 5, 330, 120, 'CERTIFICATE', $text);
        imagestring($image, 4, 120, 220, 'Awarded to: ' . $name, $text);
        imagestring($image, 3, 120, 270, 'Test document for achievement moderation', $text);
        imagestring($image, 3, 120, 300, 'Request: ' . $number, $text);
        imagestring($image, 2, 120, 470, 'LK-students test seeder', $text);

        ob_start();
        $type === 'png' ? imagepng($image) : imagejpeg($image, null, 90);
        return (string) ob_get_clean();
    }

    private function transliterate(string $value): string
    {
        return Str::ascii($value, 'ru');
    }
}
