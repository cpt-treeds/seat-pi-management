<?php

return [
    'discord_webhook_url' => env('SEAT_PI_DISCORD_WEBHOOK_URL'),
    'extractor_alert_hours' => (int) env('SEAT_PI_ALERT_EXTRACTOR_HOURS', 12),
    'pi_scope' => 'esi-planets.manage_planets.v1',
];
