<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    return [CONTROLLER_STATUS_OK];
}

if (
    $mode !== 'update'
    || empty($_REQUEST['addon'])
    || $_REQUEST['addon'] !== 'cp_low_stock_categories'
) {
    return;
}

$subsections = (array) Tygh::$app['view']->getTemplateVars('subsections');
$subsections['history'] = [
    'name'        => 'history',
    'section_id'  => 'dv_low_stock_history',
    'position'    => 20,
    'type'        => 'TAB',
    'description' => __('dv_low_stock_history.tab'),
    'object_id'   => 'dv_low_stock_history',
    'object_type' => 'S',
    'parent_id'   => '',
];

$params = $_REQUEST;
$params['company_id'] = (int) Registry::get('runtime.company_id');
[$history, $history_search] = fn_dv_low_stock_history_get_history($params);

Tygh::$app['view']->assign([
    'subsections'                    => $subsections,
    'dv_low_stock_history'           => $history,
    'dv_low_stock_history_search'    => $history_search,
]);
