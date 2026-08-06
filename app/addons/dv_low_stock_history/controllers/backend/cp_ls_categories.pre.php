<?php

defined('BOOTSTRAP') or die('Access denied');

if ($mode !== 'cron_send_notify') {
    return;
}

$configured_password = (string) Tygh\Registry::get(
    'addons.cp_low_stock_categories.cron_password'
);
$provided_password = isset($_REQUEST['cron_password'])
    ? (string) $_REQUEST['cron_password']
    : '';

if (
    $configured_password === ''
    || $provided_password === ''
    || !hash_equals($configured_password, $provided_password)
) {
    return;
}

try {
    fn_dv_low_stock_history_scan_scoped_products();
} catch (Throwable $exception) {
    error_log('DV low stock warehouse pre-send validation failed: ' . $exception->getMessage());

    return [CONTROLLER_STATUS_NO_PAGE];
}
