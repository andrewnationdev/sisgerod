<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bus extends Model
{
    protected $fillable = [
        'plate',
        'fleet_number',   // Prefixo/Nº na frota
        'model',          // Modelo/Carroceria
        'total_seats',
        'is_active',
    ];

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
