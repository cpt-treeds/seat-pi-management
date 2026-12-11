<?php

namespace EveScout\SeatPi\Models;

use Illuminate\Database\Eloquent\Model;

class MarketPrice extends Model
{
    protected $table = 'seat_pi_market_prices';
    protected $guarded = [];
    protected $casts = ['updated_at' => 'datetime'];
}
