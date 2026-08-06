<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return [CONTROLLER_STATUS_NO_PAGE];
}

if ($mode !== 'update_warehouses') {
    return [CONTROLLER_STATUS_NO_PAGE];
}

$company_id = (int) Registry::get('runtime.company_id');
$redirect_url = 'addons.update?addon=cp_low_stock_categories'
    . '&selected_section=settings'
    . '&selected_sub_section=cp_low_stock_categories_warehouses';

if ($company_id <= 0) {
    fn_set_notification('E', __('error'), __('dv_low_stock_history.select_storefront'));

    return [CONTROLLER_STATUS_OK, $redirect_url];
}

$requested_ids = isset($_REQUEST['dv_low_stock_warehouse_ids'])
    ? (array) $_REQUEST['dv_low_stock_warehouse_ids']
    : [];
$warehouse_ids = fn_dv_low_stock_history_validate_warehouse_ids($company_id, $requested_ids);

if (!$warehouse_ids) {
    fn_set_notification('E', __('error'), __('dv_low_stock_history.warehouse_required'));

    return [CONTROLLER_STATUS_OK, $redirect_url];
}

$old_warehouse_ids = fn_dv_low_stock_history_get_warehouse_ids($company_id);
$changed = $old_warehouse_ids !== $warehouse_ids;
$result = [
    'baseline' => 0,
    'resolved' => 0,
];

db_query('START TRANSACTION');
try {
    fn_dv_low_stock_history_save_warehouse_ids($company_id, $warehouse_ids);
    if ($changed) {
        $result = fn_dv_low_stock_history_rebuild_company_queue($company_id, true);
    }
    db_query('COMMIT');
} catch (Throwable $exception) {
    db_query('ROLLBACK');
    error_log('DV low stock warehouse settings update failed: ' . $exception->getMessage());
    fn_set_notification('E', __('error'), __('dv_low_stock_history.warehouse_save_failed'));

    return [CONTROLLER_STATUS_OK, $redirect_url];
}

$warehouse_names = fn_dv_low_stock_history_get_warehouse_names($warehouse_ids, $company_id);
fn_set_notification(
    'N',
    __('notice'),
    __('dv_low_stock_history.warehouses_saved', [
        '[warehouses]' => implode(', ', $warehouse_names),
        '[baseline]'   => (int) $result['baseline'],
        '[resolved]'   => (int) $result['resolved'],
    ])
);

return [CONTROLLER_STATUS_OK, $redirect_url];
