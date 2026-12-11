<?php

namespace EveScout\SeatPi\Models;

use Seat\Services\Models\ExtensibleModel;

class PiType extends ExtensibleModel
{
    protected $table = 'seat_pi_types';
    protected $guarded = [];
}
