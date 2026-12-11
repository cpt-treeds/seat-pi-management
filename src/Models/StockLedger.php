<?php

namespace EveScout\SeatPi\Models;

use Seat\Services\Models\ExtensibleModel;

class StockLedger extends ExtensibleModel
{
    protected $table = 'seat_pi_stock_ledger';
    protected $guarded = [];
    protected $casts = ['recorded_at' => 'datetime'];
}
