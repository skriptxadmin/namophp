<?php

return [
    'version' => 1,
    'table' => 'bus_request_stops',

    'columns' => [
        'trip_id' => ['VARCHAR(36)', 'NOT NULL'],
        'location' => ['VARCHAR(150)', 'NOT NULL'],
        'latitude' => ['DECIMAL(10,7)', 'NOT NULL'],
        'longitude' => ['DECIMAL(10,7)', 'NOT NULL'],
        'event_type' => ['CHAR(1)', 'NOT NULL'],
        'event_day' => ['TINYINT', 'UNSIGNED', 'NOT NULL', 'DEFAULT 1'],
        'event_time' => ['TIME', 'NOT NULL'],
        'created_at' => ['DATETIME', 'NOT NULL'],
    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
        'KEY idx_trip_id (trip_id)',
        'KEY idx_location (location)',
    ],
];
