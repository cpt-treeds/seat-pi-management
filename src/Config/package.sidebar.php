<?php

return [
    'seat-pi' => [
        'name' => 'seat-pi',
        'label' => 'pi',
        'permission' => 'seat-pi.view',
        'icon' => 'fas fa-globe-americas',
        'route_segment' => 'seat-pi',
        'entries' => [
            [
                'name' => 'overview',
                'label' => 'overview',
                'icon' => 'fas fa-tachometer-alt',
                'route' => 'seatpi::dashboard',
            ],
            [
                'name' => 'planets',
                'label' => 'planets',
                'icon' => 'fas fa-globe',
                'route' => 'seatpi::planets',
            ],
            [
                'name' => 'systems',
                'label' => 'systems',
                'icon' => 'fas fa-sitemap',
                'route' => 'seatpi::systems',
            ],
            [
                'name' => 'templates',
                'label' => 'PI templates',
                'icon' => 'fas fa-copy',
                'route' => 'seatpi::templates',
            ],
            [
                'name' => 'settings',
                'label' => 'settings',
                'icon' => 'fas fa-cog',
                'route' => 'seatpi::settings',
                'permission' => 'seat-pi.settings',
            ],
        ],
    ],
];
