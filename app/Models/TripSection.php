<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TripSection extends Model
{
    protected $fillable = [
        'trip_id',
        'city_name',
        'arrival_time',
        'price',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
