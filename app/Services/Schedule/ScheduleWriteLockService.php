<?php

namespace App\Services\Schedule;

use App\Models\Schedule\ScheduleWriteLock;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Serializes schedule mutations so validation and writes see one consistent state.
 */
class ScheduleWriteLockService
{
    public function acquire(): void
    {
        if (DB::connection()->transactionLevel() < 1) {
            throw new LogicException('Блокировка расписания должна выполняться внутри транзакции.');
        }

        // An Eloquent update takes an exclusive row lock on MySQL and starts a
        // write transaction on SQLite, where SELECT ... FOR UPDATE is ignored.
        // The increment ensures a real write even when timestamps have only
        // second-level precision.
        $updated = ScheduleWriteLock::query()
            ->whereKey(ScheduleWriteLock::GLOBAL_LOCK_ID)
            ->increment('lock_version');

        if ($updated !== 1) {
            throw new LogicException('Не найдена блокировка расписания. Выполните миграции базы данных.');
        }
    }
}
