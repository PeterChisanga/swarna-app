<?php


namespace App\Models;

use App\Support\ShiftHelper;
use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;


class MillingDensityReading extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_density_readings';

    protected $fillable = [
        'mill', 'ball_mill_density', 'classifier_density', 'water_flowrate_m3h', 'water_totalizer_m3',
    ];

    protected $casts = [
        'ball_mill_density'  => 'decimal:4',
        'classifier_density' => 'decimal:4',
        'water_flowrate_m3h' => 'decimal:4',
        'water_totalizer_m3' => 'decimal:6',
    ];

    public function summaryText(): string
    {
        $parts = [
            'Ball mill ' . ShiftHelper::num($this->ball_mill_density),
            'Classifier ' . ShiftHelper::num($this->classifier_density),
        ];

        if ($this->water_flowrate_m3h !== null) {
            $parts[] = 'Water ' . ShiftHelper::num($this->water_flowrate_m3h, 'm³/h');
        }

        return $this->mill . ' · ' . implode(' · ', $parts);
    }

    public function detailPayload(): array
    {
        return [
            'title'       => 'Density reading details',
            'meta'        => $this->detailMeta('Density reading'),
            'rows'        => [
                ['label' => 'Ball mill density', 'value' => ShiftHelper::num($this->ball_mill_density, 'SG')],
                ['label' => 'Classifier density', 'value' => ShiftHelper::num($this->classifier_density, 'SG')],
                ['label' => 'Water flow rate', 'value' => ShiftHelper::num($this->water_flowrate_m3h, 'm³/h')],
                ['label' => 'Water totalizer', 'value' => ShiftHelper::num($this->water_totalizer_m3, 'm³')],
            ],
            'notes'       => $this->notes,
            'review_note' => $this->review_note,
        ];
    }
}
