<?php

namespace App\Models;

use App\Support\ShiftHelper;
use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;

class MillingHourlyReading extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_hourly_readings';

    protected $fillable = ['mill', 'feed_rate_tph', 'feed_totalizer_t', 'belt_speed_ms'];

    protected $casts = [
        'feed_rate_tph'    => 'decimal:4',
        'feed_totalizer_t' => 'decimal:6',
        'belt_speed_ms'    => 'decimal:4',
    ];

    public function summaryText(): string
    {
        return $this->mill . ' · Feed ' . ShiftHelper::num($this->feed_rate_tph, 't/h')
            . ' · Totalizer ' . number_format((float) $this->feed_totalizer_t, 2) . ' t';
    }

    public function detailPayload(): array
    {
        return [
            'title'       => 'Hourly reading details',
            'meta'        => $this->detailMeta('Hourly reading'),
            'rows'        => [
                ['label' => 'Feed rate', 'value' => ShiftHelper::num($this->feed_rate_tph, 't/h')],
                ['label' => 'Feed totalizer', 'value' => ShiftHelper::num($this->feed_totalizer_t, 't')],
                ['label' => 'Belt speed', 'value' => ShiftHelper::num($this->belt_speed_ms, 'm/s')],
            ],
            'notes'       => $this->notes,
            'review_note' => $this->review_note,
        ];
    }
}
