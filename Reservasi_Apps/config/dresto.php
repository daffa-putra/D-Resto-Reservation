<?php

return [
    'admin_email' => env('ADMIN_EMAIL', 'admin@dresto.local'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_name' => env('ADMIN_NAME', "D'RESTO Admin"),

    'reservation' => [
        'timezone' => 'Asia/Kuala_Lumpur',
        'open_time' => '11:00',
        'close_time' => '23:00',
        'durations' => [60, 90, 120, 150, 180, 210, 240],
        'min_guests' => 1,
        'max_guests' => 100,
        'max_advance_days' => 90,
    ],

    'groups' => [
        // Upper bound for any group request (venue may hold far fewer seats).
        'max_guests' => 100,
        // Per-dish serving cap for group orders.
        'max_dish_qty' => 100,
    ],
];
