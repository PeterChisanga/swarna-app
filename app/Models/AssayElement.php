<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssayElement extends Model
{
    /** Default element suite (PRD 12.3): column => label. These are columns, not rows of this table. */
    public const DEFAULTS = [
        'tcu_pct'  => 'Total copper (TCu)',
        'ascu_pct' => 'Acid-soluble copper (AsCu)',
        'scu_pct' => 'Sulphide copper (SCu)',
        'fe_pct'   => 'Iron (Fe)',
        'zn_pct'   => 'Zinc (Zn)',
        'ca_pct'   => 'Calcium (Ca)',
        's_pct'    => 'Sulphur (S)',
        'k_pct'    => 'Potassium (K)',
        'mg_pct'   => 'Magnesium (Mg)',
        'sio2_pct' => 'Silica (SiO2)',
        'co_pct'   => 'Cobalt (Co)',
    ];

    protected $table = 'assay_elements';

    protected $fillable = ['element_key', 'label', 'unit', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    /** Keys an Admin-added element may not use: tcu, ascu, aicu, fe, zn, ca, s, k, mg, sio2, co. */
    public static function reservedKeys(): array
    {
        return array_map(fn ($column) => preg_replace('/_pct$/', '', $column), array_keys(self::DEFAULTS));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
