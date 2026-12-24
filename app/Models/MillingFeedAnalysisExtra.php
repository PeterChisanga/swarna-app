<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MillingFeedAnalysisExtra extends Model
{
    protected $table = 'milling_feed_analysis_extras';

    protected $fillable = ['feed_analysis_id', 'element_id', 'value'];

    protected $casts = ['value' => 'decimal:4'];

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(MillingFeedAnalysis::class, 'feed_analysis_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(AssayElement::class, 'element_id');
    }
}
