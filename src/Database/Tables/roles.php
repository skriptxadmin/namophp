<?php

return [
    'version' => 1,
    'table' => 'roles',

    'columns' => [
        'id' => ['INT', 'NOT NULL', 'AUTO_INCREMENT', 'PRIMARY KEY'],
        'slug' => ['VARCHAR(50)', 'NOT NULL', 'UNIQUE'],
        'name' => ['VARCHAR(100)', 'NOT NULL'],
        'description' => ['VARCHAR(255)', 'NULL'],
        'status' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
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
        'KEY idx_status (status)',
    ],
];
