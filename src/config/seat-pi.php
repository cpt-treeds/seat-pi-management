<?php

return [
    'discord_webhook_url' => env('SEAT_PI_DISCORD_WEBHOOK_URL'),
    'extractor_alert_hours' => (int) env('SEAT_PI_ALERT_EXTRACTOR_HOURS', 12),
    'pi_scope' => 'esi-planets.manage_planets.v1',
    'janice_api_key' => env('SEAT_PI_JANICE_API_KEY'),
    'janice_markets' => [
        'amarr' => (int) env('SEAT_PI_JANICE_AMARR_MARKET', 115),
        'jita' => (int) env('SEAT_PI_JANICE_JITA_MARKET', 2),
    ],
];
