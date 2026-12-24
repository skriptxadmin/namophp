<?php

return [
    'version' => 1,
    'table' => 'users',

    'columns' => [
        'role_id' => ['INT(10)', 'NOT NULL'],
        'fullname' => ['VARCHAR(100)', 'NOT NULL'],
        'username' => ['VARCHAR(50)', 'NOT NULL', 'UNIQUE'],
        'email' => ['VARCHAR(50)', 'NULL', 'UNIQUE'],
        'mobile' => ['VARCHAR(50)', 'NOT NULL', 'UNIQUE'],
        'password' => ['TEXT', 'NOT NULL'],
        'password_updated_at' => ['DATETIME', 'NOT NULL'],
        'active' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
        'KEY idx_status (username)',
    ],
];
