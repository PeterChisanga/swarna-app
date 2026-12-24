<?php

namespace App\Models;

use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;

class MillingBallCharge extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_ball_charge';

    protected $fillable = ['mill', 'ball_size_mm', 'quantity_mt'];

    protected $casts = ['quantity_mt' => 'decimal:4'];
}
