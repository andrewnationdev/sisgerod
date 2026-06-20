<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seat extends Model
{
    protected $table = 'seats';

    protected $fillable = [
        'trip_id',
        'trip_section_id',
        'passenger_name',
        'passenger_cpf',
        'seat_number',
        'trip_date',
        'trip_time',
        'amount_paid',
    ];

    protected $casts = [
        'seat_number' => 'integer',
        'trip_date' => 'date',
        'amount_paid' => 'decimal:2',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(TripSection::class, 'trip_section_id');
    }
}