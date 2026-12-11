<?php

namespace EveScout\SeatPi\Models;

use Seat\Services\Models\ExtensibleModel;

class MarketPrice extends ExtensibleModel
{
    protected $table = 'seat_pi_market_prices';
    protected $guarded = [];
    protected $casts = ['updated_at' => 'datetime'];
}
