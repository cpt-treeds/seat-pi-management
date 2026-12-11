<?php

return [
    'discord_webhook_url' => env('SEAT_PI_DISCORD_WEBHOOK_URL'),
    'extractor_alert_hours' => (int) env('SEAT_PI_ALERT_EXTRACTOR_HOURS', 12),
    'market_region_id' => (int) env('SEAT_PI_MARKET_REGION_ID', 10000002),
    'market_refresh_minutes' => (int) env('SEAT_PI_MARKET_REFRESH_MINUTES', 60),
    'esi_base_url' => 'https://esi.evetech.net/latest',
    'esi_datasource' => 'tranquility',
    'esi_user_agent' => env('EVE_ESI_USER_AGENT', 'SeAT-PI-Management/0.1 (admin contact required)'),
    'pi_scope' => 'esi-planets.manage_planets.v1',
    'permissions' => [
        'view' => 'seat-pi.view',
        'manage' => 'seat-pi.manage',
        'finance' => 'seat-pi.finance',
    ],
];
