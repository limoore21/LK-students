<?php

namespace Database\Seeders\Schedule;

use App\Models\Schedule\BellScheduleSlot;
use App\Models\Schedule\BellScheduleTemplate;
use Illuminate\Database\Seeder;

class BellScheduleTemplateSeeder extends Seeder
{
    public function run(): void
    {
        // Создаем основной шаблон
        $defaultTemplate = BellScheduleTemplate::create([
            'name' => 'Обычное расписание (1 семестр)',
            'is_default' => true,
        ]);

        // Добавляем пару звонков
        BellScheduleSlot::create(['template_id' => $defaultTemplate->id, 'pair_number' => 1, 'start_time' => '08:30', 'end_time' => '10:00', 'break_minutes' => 10]);
        BellScheduleSlot::create(['template_id' => $defaultTemplate->id, 'pair_number' => 2, 'start_time' => '10:10', 'end_time' => '11:40', 'break_minutes' => 10]);
        BellScheduleSlot::create(['template_id' => $defaultTemplate->id, 'pair_number' => 3, 'start_time' => '11:50', 'end_time' => '13:20', 'break_minutes' => 40]); // Обед

        // Создаем второй шаблон (сокращенный)
        $shortTemplate = BellScheduleTemplate::create([
            'name' => 'Сокращенное расписание',
            'is_default' => false,
        ]);

        BellScheduleSlot::create(['template_id' => $shortTemplate->id, 'pair_number' => 1, 'start_time' => '08:30', 'end_time' => '09:50', 'break_minutes' => 10]);
        BellScheduleSlot::create(['template_id' => $shortTemplate->id, 'pair_number' => 2, 'start_time' => '10:00', 'end_time' => '11:20', 'break_minutes' => 10]);
    }
}
