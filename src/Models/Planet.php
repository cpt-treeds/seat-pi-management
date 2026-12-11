<?php

namespace EveScout\SeatPi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Planet extends Model
{
    protected $table = 'seat_pi_planets';
    protected $guarded = [];
    protected $casts = ['layout' => 'array', 'last_update' => 'datetime', 'expires_at' => 'datetime', 'is_present' => 'boolean'];

    public function stock(): HasMany
    {
        return $this->hasMany(StockLedger::class, 'planet_id', 'planet_id')
            ->where('character_id', $this->character_id);
    }
}
