<?php

namespace Database\Seeders\Journal;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    /** У всех демо-аккаунтов один пароль */
    private const PASSWORD = 'password';

    public function run(): void
    {
        $group = $this->resolveGroup();

        $cadet = $this->makeUser('Курсант Демо', 'cadet@demo.ru', 'user');
        $sergeant = $this->makeUser('Старшина Демо', 'sergeant@demo.ru', 'sergeant');
        $curator = $this->makeUser('Куратор Демо', 'curator@demo.ru', 'curator');
        $commander = $this->makeUser('Командир роты Демо', 'commander@demo.ru', 'commander');
        $admin = $this->makeUser('Админ Демо', 'admin@demo.ru', 'admin');

        // Курсант и старшина состоят в группе
        $this->attachToGroup($cadet, $group->id);
        $this->attachToGroup($sergeant, $group->id);

        // Куратор закреплён за группой, командир — за ротой
        $group->update(['curator_id' => $curator->id]);

        DB::table('companies')
            ->where('id', $group->company_id)
            ->update([
                'commander_id' => $commander->id,
                'updated_at' => now(),
            ]);

        $this->command?->info('Демо-аккаунты готовы. Группа: ' . $group->name);
        $this->command?->table(
            ['Роль', 'Логин', 'Пароль'],
            [
                ['Курсант', 'cadet@demo.ru', self::PASSWORD],
                ['Старшина', 'sergeant@demo.ru', self::PASSWORD],
                ['Куратор', 'curator@demo.ru', self::PASSWORD],
                ['Командир роты', 'commander@demo.ru', self::PASSWORD],
                ['Админ', 'admin@demo.ru', self::PASSWORD],
            ]
        );
    }

    /** Берём группу «ИС-21», если её нет — первую группу, а если и её нет — создаём */
    private function resolveGroup(): Group
    {
        $group = Group::query()->where('name', 'ИС-21')->first()
            ?? Group::query()->orderBy('id')->first();

        if ($group !== null) {
            return $group;
        }

        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Демо-отделение',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Group::create([
            'name' => 'ИС-21',
            'company_id' => $companyId,
            'course' => 2,
        ]);
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => Hash::make(self::PASSWORD),
            ],
        );
    }

    /** Привязать пользователя к группе через student_profiles */
    private function attachToGroup(User $user, int $groupId): void
    {
        $profile = DB::table('student_profiles')->where('user_id', $user->id)->first();

        if ($profile === null) {
            DB::table('student_profiles')->insert([
                'user_id' => $user->id,
                'group_id' => $groupId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('student_profiles')
            ->where('user_id', $user->id)
            ->update([
                'group_id' => $groupId,
                'updated_at' => now(),
            ]);
    }
}