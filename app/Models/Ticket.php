<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'trip_id',
        'trip_section_id',
        'passenger_name',
        'passenger_cpf',
        'seat_number',
        'amount_paid',
        'trip_date'
    ];

    // Relação com a Viagem (Ônibus, Motorista, etc)
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    // Relação com a Sessão (Preço e Trecho)
    public function tripSection(): BelongsTo
    {
        return $this->belongsTo(TripSection::class);
    }
}