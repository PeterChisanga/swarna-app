<?php

namespace App\Models;

use App\Models\Concerns\IsMillingRecord;
use Illuminate\Database\Eloquent\Model;

class MillingMillEvent extends Model
{
    use IsMillingRecord;

    protected $table = 'milling_mill_events';

    protected $fillable = ['mill', 'event', 'reason'];
}
