<?php

namespace App\Support;

use App\Models\MillingHourlyReading;
use Illuminate\Support\Collection;

/**
 * Hourly tonnage is never stored (PRD section 7). It is the difference between two successive
 * feed totalizer readings of the SAME mill, and belongs to the later reading.
 * Floats are enough here: a totalizer in the millions keeps well under 15 significant digits.
 */
class MillingTonnage
{
    /** Latest earlier reading of the same mill that is not Rejected. */
    public static function previousFor(string $mill, string $date, string $time, ?int $exceptId = null): ?MillingHourlyReading
    {
        $time = substr($time, 0, 5) . ':00';

        return MillingHourlyReading::notRejected()
            ->where('mill', $mill)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where(function ($q) use ($date, $time) {
                $q->whereDate('reading_date', '<', $date)
                  ->orWhere(fn ($w) => $w->whereDate('reading_date', $date)->where('reading_time', '<', $time));
            })
            ->latestFirst()
            ->first();
    }

    /**
     * tonnes  = NULL for the first reading of a mill, and for a decrease.
     * minutes = time since the previous reading, shown next to every tonnage.
     * flag    = 'check' when the totalizer went down (reset or entry error).
     *
     * @return array{reading:MillingHourlyReading,previous:?MillingHourlyReading,tonnes:?float,minutes:?int,flag:?string}
     */
    public static function pair(?MillingHourlyReading $previous, MillingHourlyReading $current): array
    {
        if (! $previous) {
            return ['reading' => $current, 'previous' => null, 'tonnes' => null, 'minutes' => null, 'flag' => null];
        }

        $tonnes = round((float) $current->feed_totalizer_t - (float) $previous->feed_totalizer_t, 4);

        $minutes = (int) $previous->reading_date->copy()->setTimeFromTimeString((string) $previous->reading_time)
            ->diffInMinutes($current->reading_date->copy()->setTimeFromTimeString((string) $current->reading_time));

        if ($tonnes < 0) {
            return ['reading' => $current, 'previous' => $previous, 'tonnes' => null, 'minutes' => $minutes, 'flag' => 'check'];
        }

        return ['reading' => $current, 'previous' => $previous, 'tonnes' => $tonnes, 'minutes' => $minutes, 'flag' => null];
    }

    /** Tonnage rows of one mill for the operating dates $from..$to (inclusive), oldest first. */
    public static function rows(string $mill, string $from, string $to): Collection
    {
        $previous = MillingHourlyReading::notRejected()
            ->where('mill', $mill)
            ->where('operating_date', '<', $from)
            ->latestFirst()
            ->first();

        $rows = collect();

        MillingHourlyReading::notRejected()
            ->where('mill', $mill)
            ->whereBetween('operating_date', [$from, $to])
            ->orderBy('reading_date')->orderBy('reading_time')
            ->get()
            ->each(function ($reading) use (&$previous, $rows) {
                $rows->push(self::pair($previous, $reading));
                $previous = $reading;
            });

        return $rows;
    }

    /**
     * Ore milled in a period. Each mill is worked out from its own readings, and 'all' is the sum of
     * the mills' own results. NULL means nothing can be calculated yet, never 0.
     */

    public static function total(array $mills, string $from, string $to, string $shift = 'all'): array
    {
        $out = [];

        foreach ($mills as $mill) {
            $values = self::rows($mill, $from, $to)
                ->filter(fn ($r) => $shift === 'all' || $r['reading']->shift === $shift)
                ->pluck('tonnes')->filter(fn ($t) => $t !== null);

            $out[$mill] = $values->isEmpty() ? null : round($values->sum(), 4);
        }

        $known = array_filter($out, fn ($t) => $t !== null);
        $out['all'] = $known ? round(array_sum($known), 4) : null;

        return $out;
    }
}
