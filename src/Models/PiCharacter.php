<?php

namespace EveScout\SeatPi\Models;

use Seat\Services\Models\ExtensibleModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PiCharacter extends ExtensibleModel
{
    protected $table = 'seat_pi_characters';
    protected $guarded = [];
    protected $casts = ['opted_in' => 'boolean', 'last_synced_at' => 'datetime'];

    public function planets(): HasMany
    {
        return $this->hasMany(Planet::class, 'character_id', 'character_id');
    }
}
