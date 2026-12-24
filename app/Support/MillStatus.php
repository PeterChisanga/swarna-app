<?php

namespace App\Support;

use App\Models\MillingDensityReading;
use App\Models\MillingHourlyReading;
use App\Models\MillingMillEvent;
use Carbon\Carbon;

/**
 * Whether each ball mill counts as running.
 * - A mill that was switched off by hand stays off until it is switched on by hand.
 * - Otherwise it is running when a Production reading (hourly or density), or the moment it was switched on,
 *   is within plant.mill_down_after_minutes, and the latest hourly reading in that window does not have a feed rate of 0.
 * The app has no signal from the machine itself.
 */
class MillStatus
{
    public const MILLS = ['BM1', 'BM2'];

    public static function current(): array
    {
        $downAfter = (int) config('plant.mill_down_after_minutes', 30);
        $time      = now()->format('H:i');
        $shift     = ShiftHelper::shiftFor($time);
        $opDate    = ShiftHelper::operatingDate(now()->toDateString(), $time);

        $mills = [];
        foreach (self::MILLS as $mill) {
            $mills[$mill] = self::forMill($mill, $downAfter, $opDate, $shift);
        }

        return ['mills' => $mills, 'shift' => $shift, 'serverNow' => now()->timestamp, 'downAfterMinutes' => $downAfter];
    }

    /** 90 -> "1 h 30 min", 30 -> "30 min". */
    public static function duration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? $h . ' h ' : '') . ($m ? $m . ' min' : ''));
    }

    /** "11:00", or "21 Oct 11:00" when it was not today. */
    private static function clock(Carbon $t): string
    {
        return ($t->isToday() ? '' : $t->format('d M') . ' ') . $t->format('H:i');
    }

    private static function forMill(string $mill, int $downAfter, string $opDate, string $shift): array
    {
        $hourly  = MillingHourlyReading::notRejected()->where('mill', $mill)->latestFirst()->first();
        $density = MillingDensityReading::notRejected()->where('mill', $mill)->latestFirst()->first();
        $event   = MillingMillEvent::with('enteredBy')->notRejected()->where('mill', $mill)->latestFirst()->first();

        $at = fn ($r) => $r ? $r->reading_date->copy()->setTimeFromTimeString((string) $r->reading_time) : null;

        $hourlyAt  = $at($hourly);
        $eventAt   = $at($event);
        $isOff     = $event && $event->event === 'Stopped';
        $startedAt = ($event && ! $isOff) ? $eventAt : null;

        // Latest sign of life: a reading, or the moment the mill was switched on.
        $lastAt   = null;
        $lastKind = null;

        foreach ([['Hourly reading', $hourlyAt], ['Density reading', $at($density)], ['Switched on', $startedAt]] as [$kind, $t]) {
            if ($t && (! $lastAt || $t->gt($lastAt))) {
                $lastAt   = $t;
                $lastKind = $kind;
            }
        }

        $out = [
            'state' => 'none', 'status' => 'No readings yet', 'reason' => null, 'hint' => null, 'offBy' => null,
            'manualOff' => false, 'since' => null, 'sinceLabel' => null, 'downAt' => null,
            'last' => null, 'feed' => null, 'milled' => null,
        ];

        if (! $lastAt && ! $isOff) {
            return $out;
        }

        $milled = MillingTonnage::total([$mill], $opDate, $opDate, $shift)[$mill];

        $out['last']   = $lastAt ? $lastKind . ' · ' . self::clock($lastAt) : null;
        $out['milled'] = $milled !== null ? ShiftHelper::num($milled, 't') : null;

        if ($isOff) {
            $out['state']      = 'stopped';
            $out['status']     = 'Switched off';
            $out['manualOff']  = true;
            $out['reason']     = 'Switched off: ' . $event->reason;
            $out['offBy']      = 'By ' . ($event->enteredBy?->name ?? '-') . ' at ' . self::clock($eventAt);
            $out['since']      = $eventAt->timestamp;
            $out['sinceLabel'] = 'Switched off for';

            if ($lastAt && $lastAt->gt($eventAt)) {
                $out['hint'] = 'A reading was entered after the switch-off. Switch the mill on if it is running.';
            }

            return $out;
        }

        $now      = now()->timestamp;
        $limit    = $downAfter * 60;
        $stale    = ($now - $lastAt->timestamp) >= $limit;
        $feedZero = $hourly
            && ($now - $hourlyAt->timestamp) < $limit
            && (! $startedAt || $hourlyAt->gt($startedAt))
            && (float) $hourly->feed_rate_tph == 0.0;

        $out['since'] = $lastAt->timestamp;

        if ($stale) {
            $out['state']      = 'stopped';
            $out['status']     = 'Not running';
            $out['reason']     = 'No reading for over ' . self::duration($downAfter);
            $out['sinceLabel'] = 'No reading for';
        } elseif ($feedZero) {
            $out['state']      = 'stopped';
            $out['status']     = 'Not running';
            $out['reason']     = 'Feed rate 0 on the last hourly reading';
            $out['sinceLabel'] = 'Since last reading';
        } else {
            $out['state']      = 'running';
            $out['status']     = 'Running';
            $out['sinceLabel'] = 'Since last reading';
            $out['downAt']     = $lastAt->timestamp + $limit;
            $out['feed']       = $hourly ? ShiftHelper::num($hourly->feed_rate_tph, 't/h') : null;
        }

        return $out;
    }
}
