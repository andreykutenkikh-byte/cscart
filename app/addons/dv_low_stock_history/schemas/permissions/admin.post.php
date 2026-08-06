<?php

defined('BOOTSTRAP') or die('Access denied');

$schema['dv_low_stock_history'] = [
    'permissions' => 'manage_catalog',
    'modes'       => [
        'update_warehouses' => [
            'permissions' => 'manage_catalog',
        ],
    ],
];

return $schema;
