<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * One rule for the date and time of every Milling reading (PRD R2, R3).
 * The reading cannot be in the future. shift and operating_date are derived here, never posted.
 */
class ReadingStamp
{
    /** @return array{reading_date:string,reading_time:string,operating_date:string,shift:string} */
    public static function make(string $date, string $time): array
    {
        $time = substr($time, 0, 5);

        $at = Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time);

        if ($at->gt(now()->addMinute())) {
            throw ValidationException::withMessages([
                'reading_time' => ['The reading date and time cannot be in the future.'],
            ]);
        }

        return [
            'reading_date'   => $date,
            'reading_time'   => $time,
            'operating_date' => ShiftHelper::millingOperatingDate($date, $time),
            'shift'          => ShiftHelper::millingShiftFor($time),
        ];
    }
}
