<?php

return [
    'seat-pi' => [
        'name' => 'seat-pi',
        'label' => 'seat-pi::menu.label',
        'permission' => 'seat-pi.view',
        'icon' => 'fas fa-globe-americas',
        'route_segment' => 'seat-pi',
        'entries' => [
            [
                'name' => 'overview',
                'label' => 'seat-pi::menu.overview',
                'icon' => 'fas fa-tachometer-alt',
                'route' => 'seatpi::dashboard',
            ],
            [
                'name' => 'planets',
                'label' => 'seat-pi::menu.planets',
                'icon' => 'fas fa-globe',
                'route' => 'seatpi::planets',
            ],
        ],
    ],
];
