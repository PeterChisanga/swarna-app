<?php

namespace App\Models;
use App\Support\ShiftHelper;
use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MillingFeedAnalysis extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_feed_analysis';

    protected $fillable = ['stream_name', 'mill'];

    public function __construct(array $attributes = [])
    {
        // The eleven default element columns come from one list (AssayElement::DEFAULTS).
        $columns = array_keys(AssayElement::DEFAULTS);

        $this->mergeFillable($columns);
        $this->mergeCasts(array_fill_keys($columns, 'decimal:4'));

        parent::__construct($attributes);
    }

    /** Values of Admin-added elements. A blank element has no row. */
    public function extras(): HasMany
    {
        return $this->hasMany(MillingFeedAnalysisExtra::class, 'feed_analysis_id');
    }

    public function summaryText(): string
    {
        return $this->mill . ' · ' . $this->stream_name . ' · TCu ' . ShiftHelper::num($this->tcu_pct, '%');
    }

    public function detailPayload(): array
    {
        $rows = [['label' => 'Stream', 'value' => $this->stream_name]];

        foreach (AssayElement::DEFAULTS as $column => $label) {
            $rows[] = ['label' => $label, 'value' => ShiftHelper::num($this->{$column}, '%')];
        }

        foreach ($this->extras as $extra) {
            $rows[] = ['label' => $extra->element->label, 'value' => ShiftHelper::num($extra->value, $extra->element->unit)];
        }

        return [
            'title'       => 'Feed analysis details',
            'meta'        => $this->detailMeta('Feed analysis'),
            'rows'        => $rows,
            'notes'       => $this->notes,
            'review_note' => $this->review_note,
        ];
    }
}
