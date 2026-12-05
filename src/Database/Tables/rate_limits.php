<?php

return [
    'version' => 1,
    'table' => 'rate_limits',

    'columns' => [
        'id' => ['INT', 'NOT NULL', 'AUTO_INCREMENT', 'PRIMARY KEY'],
        'ip_hash' => ['CHAR(64)', 'NOT NULL'],
        'endpoint' => ['VARCHAR(100)', 'NOT NULL'],
        'request_count' => ['INT UNSIGNED', 'NOT NULL', 'DEFAULT 1'],
        'window_start' => ['INT UNSIGNED', 'NOT NULL'],
         'created_by' => ['INT', 'NULL'],
        'updated_by' => ['INT', 'NULL'],
        'deleted_by' => ['INT', 'NULL'],
        'created_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP'],
        'updated_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP', 'ON UPDATE CURRENT_TIMESTAMP'],
        'deleted_at' => ['TIMESTAMP', 'NULL']
    ],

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