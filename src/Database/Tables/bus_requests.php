<?php

return [
    'version' => 1,
    'table' => 'bus_requests',

    'columns' => [
        'trip_id' => ['VARCHAR(36)', 'NOT NULL', 'UNIQUE'],
        'bus_number' => ['VARCHAR(20)', 'NULL'],
        'vehicle_number' => ['VARCHAR(20)', 'NULL'],
        'bus_name' => ['VARCHAR(100)', 'NULL'],
        'description' => ['TEXT', 'NULL'],
        'mobile' => ['VARCHAR(20)', 'NOT NULL'],
        'requestor_name' => ['VARCHAR(100)', 'NOT NULL'],
        'status' => ['VARCHAR(20)', 'NOT NULL', 'DEFAULT \'pending\''],
        'created_at' => ['DATETIME', 'NOT NULL'],
    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
        'KEY idx_bus_number (bus_number)',
        'KEY idx_vehicle_number (vehicle_number)',
        'KEY idx_mobile (mobile)',
        'KEY idx_status (status)',
    ],
];