<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailySequence extends Model
{
    protected $fillable = [
        'sequence_date',
        'last_number',
    ];

    protected $casts = [
        'last_number' => 'integer',
    ];
}
