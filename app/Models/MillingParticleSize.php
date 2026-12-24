<?php

namespace App\Models;
use App\Support\ShiftHelper;
use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;

class MillingParticleSize extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_particle_size';

    protected $fillable = ['mill', 'stream_name', 'passing_75um_pct', 'passing_106um_pct', 'retained_pct'];

    protected $casts = [
        'passing_75um_pct'  => 'decimal:4',
        'passing_106um_pct' => 'decimal:4',
        'retained_pct'      => 'decimal:4',
    ];

    public function summaryText(): string
    {
        $parts = [];

        if ($this->passing_75um_pct !== null) {
            $parts[] = '75 µm passing ' . ShiftHelper::num($this->passing_75um_pct, '%');
        }
        if ($this->passing_106um_pct !== null) {
            $parts[] = '106 µm passing ' . ShiftHelper::num($this->passing_106um_pct, '%');
        }
        if ($this->retained_pct !== null) {
            $parts[] = 'Retained ' . ShiftHelper::num($this->retained_pct, '%');
        }

        return $this->mill . ' · ' . $this->stream_name . ' · ' . implode(' · ', array_slice($parts, 0, 2));
    }

    public function detailPayload(): array
    {
        return [
            'title'       => 'Particle size details',
            'meta'        => $this->detailMeta('Particle size'),
            'rows'        => [
                ['label' => 'Stream', 'value' => $this->stream_name],
                ['label' => '% passing 75 µm', 'value' => ShiftHelper::num($this->passing_75um_pct, '%')],
                ['label' => '% passing 106 µm', 'value' => ShiftHelper::num($this->passing_106um_pct, '%')],
                ['label' => '% retained', 'value' => ShiftHelper::num($this->retained_pct, '%')],
            ],
            'notes'       => $this->notes,
            'review_note' => $this->review_note,
        ];
    }
}
