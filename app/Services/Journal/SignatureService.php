<?php

namespace App\Services\Journal;

use App\Models\EducationalProcess\DaySignature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SignatureService
{
    public const LEVEL_SERGEANT = 'sergeant';
    public const LEVEL_COMMANDER = 'commander';

    /**
     * Подписать учебный день за группу.
     * Повторная подпись тем же уровнем просто обновляет время.
     */
    public function sign(User $actor, int $groupId, string $date, string $level): DaySignature
    {
        if (! in_array($level, [self::LEVEL_SERGEANT, self::LEVEL_COMMANDER], true)) {
            throw new InvalidArgumentException('Неизвестный уровень подписи.');
        }

        return DB::transaction(function () use ($actor, $groupId, $date, $level) {
            // whereDate, потому что в базе дата может храниться вместе со временем
            $signature = DaySignature::query()
                ->where('group_id', $groupId)
                ->whereDate('date', $date)
                ->first();

            if ($signature === null) {
                $signature = DaySignature::create([
                    'group_id' => $groupId,
                    'date' => $date,
                ]);
            }

            if ($level === self::LEVEL_SERGEANT) {
                $signature->update([
                    'sergeant_id' => $actor->id,
                    'sergeant_signed_at' => now(),
                ]);
            } else {
                $signature->update([
                    'commander_id' => $actor->id,
                    'commander_signed_at' => now(),
                ]);
            }

            return $signature->fresh();
        });
    }
}
