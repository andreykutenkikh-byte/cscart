<?php

defined('BOOTSTRAP') or die('Access denied');

$schema['dv_product_feature_notices'] = [
    'permissions' => [
        'GET'  => 'view_dv_product_feature_notices',
        'POST' => 'manage_dv_product_feature_notices',
    ],
    'modes' => [
        'manage' => [
            'permissions' => 'view_dv_product_feature_notices',
        ],
        'update' => [
            'permissions' => [
                'GET'  => 'view_dv_product_feature_notices',
                'POST' => 'manage_dv_product_feature_notices',
            ],
        ],
        'features' => [
            'permissions' => 'view_dv_product_feature_notices',
        ],
        'feature_variants' => [
            'permissions' => 'view_dv_product_feature_notices',
        ],
        'delete' => [
            'permissions' => 'manage_dv_product_feature_notices',
        ],
        'm_delete' => [
            'permissions' => 'manage_dv_product_feature_notices',
        ],
        'm_update' => [
            'permissions' => 'manage_dv_product_feature_notices',
        ],
        'update_status' => [
            'permissions' => 'manage_dv_product_feature_notices',
        ],
    ],
];

return $schema;
