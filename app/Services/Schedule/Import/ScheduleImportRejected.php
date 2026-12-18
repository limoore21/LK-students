<?php

namespace App\Services\Schedule\Import;

use RuntimeException;

/**
 * Internal signal used to roll back schedule-import side effects when validation fails.
 */
final class ScheduleImportRejected extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $result
     */
    public function __construct(public readonly array $result)
    {
        parent::__construct('Schedule import was rejected.');
    }
}
