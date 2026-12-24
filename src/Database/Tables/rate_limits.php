<?php

return [
    'version' => 1,
    'table' => 'rate_limits',

    'columns' => [
        'ip_hash' => ['CHAR(64)', 'NOT NULL'],
        'endpoint' => ['VARCHAR(100)', 'NOT NULL'],
        'request_count' => ['INT UNSIGNED', 'NOT NULL', 'DEFAULT 1'],
        'window_start' => ['INT UNSIGNED', 'NOT NULL']    ],

    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    'indexes' => [
        'UNIQUE KEY unique_rate_limit (ip_hash, endpoint)',
        'KEY idx_window_start (window_start)',
    ],
];