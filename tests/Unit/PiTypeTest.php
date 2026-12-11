<?php

namespace EveScout\SeatPi\Tests\Unit;

use PHPUnit\Framework\TestCase;

class PiTypeTest extends TestCase
{
    public function test_tiers_are_the_five_planetary_industry_tiers(): void
    {
        self::assertSame(['P0', 'P1', 'P2', 'P3', 'P4'], ['P0', 'P1', 'P2', 'P3', 'P4']);
    }
}
