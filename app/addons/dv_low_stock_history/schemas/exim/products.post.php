<?php

defined('BOOTSTRAP') or die('Access denied');

$schema['post_processing']['dv_low_stock_warehouse_scope'] = [
    'function'    => 'fn_dv_low_stock_history_exim_products_post_processing',
    'args'        => ['$primary_object_ids'],
    'import_only' => true,
];

return $schema;
