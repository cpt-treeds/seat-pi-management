<?php

namespace EveScout\SeatPi\Models;

use Illuminate\Database\Eloquent\Model;

class StockLedger extends Model
{
    protected $table = 'seat_pi_stock_ledger';
    protected $guarded = [];
    protected $casts = ['recorded_at' => 'datetime'];
}
