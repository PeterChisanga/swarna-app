<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Standard columns (PRD 12.2) shared by the Milling report tables. */
trait IsMillingRecord
{
    public function initializeIsMillingRecord(): void
    {
        $this->mergeFillable([
            'reading_date', 'reading_time', 'operating_date', 'shift', 'entry_group_id', 'status',
            'entered_by', 'reviewed_by', 'reviewed_at', 'review_note',
            'last_edited_by', 'last_edited_at', 'notes',
        ]);

        $this->mergeCasts([
            'reading_date'   => 'date:Y-m-d',
            'operating_date' => 'date:Y-m-d',
            'reviewed_at'    => 'datetime',
            'last_edited_at' => 'datetime',
        ]);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    /** Rejected records are hidden from pages and calculations. Pending is normal. */
    public function scopeNotRejected(Builder $q): Builder
    {
        return $q->where('status', '!=', 'Rejected');
    }

    /** The page filters: operating date, shift (Day/Night/all) and mill (BM1/BM2/all). */
    public function scopeInView(Builder $q, string $date, string $shift = 'all', string $mill = 'all'): Builder
    {
        return $q->where('operating_date', $date)
            ->when($shift !== 'all', fn (Builder $w) => $w->where('shift', $shift))
            ->when($mill !== 'all', fn (Builder $w) => $w->where('mill', $mill));
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('reading_date')->orderByDesc('reading_time');
    }

    public function getTimeShortAttribute(): string
    {
        return substr((string) $this->reading_time, 0, 5);
    }

    public function getSortKeyAttribute(): string
    {
        return $this->reading_date->toDateString() . ' ' . $this->reading_time;
    }

    /** Header of the View pop-up. */
    public function detailMeta(string $report): array
    {
        return [
            'Report'     => $report,
            'Mill'       => $this->mill,
            'Date'       => $this->reading_date->format('d M Y'),
            'Time'       => $this->time_short,
            'Shift'      => $this->shift,
            'Status'     => $this->status,
            'Entered by' => $this->enteredBy?->name ?? '-',
        ];
    }
}
