<?php

return [
    'version' => 1,
    'table' => 'settings',

    'columns' => [
        'meta_key' => ['VARCHAR(60)', 'NOT NULL', 'UNIQUE'],
        'meta_value' => ['TEXT', 'NULL',],
        'meta_type' => ['VARCHAR(10)', 'NOT NULL'], // int, bool, string, json
    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
    ],
];
