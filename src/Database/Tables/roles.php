<?php

return [
    'version' => 1,
    'table' => 'roles',

    'columns' => [
        'slug' => ['VARCHAR(50)', 'NOT NULL', 'UNIQUE'],
        'name' => ['VARCHAR(100)', 'NOT NULL'],
        'description' => ['VARCHAR(255)', 'NULL'],
        'status' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
        'KEY idx_slug (slug)',
    ],
];
