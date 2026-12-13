<?php

namespace EveScout\SeatPi\Models;

use Seat\Services\Models\ExtensibleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Planet extends ExtensibleModel
{
    protected $table = 'seat_pi_planets';
    protected $guarded = [];
    protected $casts = ['layout' => 'array', 'last_update' => 'datetime', 'contents_updated_at' => 'datetime', 'expires_at' => 'datetime', 'is_present' => 'boolean'];

    public function character(): BelongsTo
    {
        return $this->belongsTo(PiCharacter::class, 'character_id', 'character_id');
    }

    public function stock(): HasMany
    {
        return $this->hasMany(StockLedger::class, 'planet_id', 'planet_id')
            ->where('character_id', $this->character_id);
    }
}
