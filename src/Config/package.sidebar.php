<?php

return [
    'seat-pi' => [
        'name' => 'seat-pi',
        'label' => 'pi',
        'icon' => 'fas fa-globe-americas',
        'route_segment' => 'seat-pi',
        'entries' => [
            [
                'name' => 'overview',
                'label' => 'overview',
                'icon' => 'fas fa-tachometer-alt',
                'route' => 'seatpi::dashboard',
                'permission' => 'seat-pi.overview',
            ],
            [
                'name' => 'planets',
                'label' => 'planets',
                'icon' => 'fas fa-globe',
                'route' => 'seatpi::planets',
                'permission' => 'seat-pi.planets',
            ],
            [
                'name' => 'extractors',
                'label' => 'extractors',
                'icon' => 'fas fa-crosshairs',
                'route' => 'seatpi::dashboard',
                'permission' => 'seat-pi.extractors',
            ],
            [
                'name' => 'settings',
                'label' => 'settings',
                'icon' => 'fas fa-cog',
                'route' => 'seatpi::settings',
                'permission' => 'seat-pi.settings',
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
