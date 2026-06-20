<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $fillable = [
        'bus_id',
        'driver_id',
        'seat_configuration',
        'days_of_week',
    ];

    protected $casts = [
        'days_of_week' => 'array',
    ];

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(TripSection::class);
    }

    public function getItineraryAttribute(): string
    {
        $first = $this->sections()->orderBy('arrival_time', 'asc')->first()?->city_name;
        $last = $this->sections()->orderBy('arrival_time', 'desc')->first()?->city_name;

        if (!$first)
            return "Viagem #{$this->id}";

        return $first === $last ? $first : "{$first} X {$last}";
    }
}