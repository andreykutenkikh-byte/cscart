<?php

use Tygh\Registry;
use Tygh\Settings;

defined('BOOTSTRAP') or die('Access denied');

/**
 * Ensures that copied upgrades of this companion add-on have their storage table.
 */
function fn_dv_low_stock_history_ensure_warehouse_scope_table()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $table_name = Registry::get('config.table_prefix') . 'dv_low_stock_warehouse_scope';
    if (!db_get_field('SHOW TABLES LIKE ?s', $table_name)) {
        db_query(
            'CREATE TABLE IF NOT EXISTS ?:dv_low_stock_warehouse_scope ('
            . ' company_id int unsigned NOT NULL,'
            . ' warehouse_ids varchar(255) NOT NULL DEFAULT ?s,'
            . ' updated_at int unsigned NOT NULL DEFAULT 0,'
            . ' PRIMARY KEY (company_id)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8',
            ''
        );
    }

    $ready = true;
}

/**
 * Normalizes a warehouse ID list for comparison and storage.
 */
function fn_dv_low_stock_history_normalize_warehouse_ids($warehouse_ids)
{
    if (!is_array($warehouse_ids)) {
        $warehouse_ids = explode(',', (string) $warehouse_ids);
    }

    $warehouse_ids = array_values(array_unique(array_filter(array_map(
        'intval',
        $warehouse_ids
    ))));
    sort($warehouse_ids, SORT_NUMERIC);

    return $warehouse_ids;
}

/**
 * Returns active stock locations that belong to the selected company.
 */
function fn_dv_low_stock_history_get_available_warehouses($company_id, $lang_code = CART_LANGUAGE)
{
    if ((int) $company_id <= 0) {
        return [];
    }

    return db_get_array(
        'SELECT sl.store_location_id, sl.store_type, sl.position, sld.name'
        . ' FROM ?:store_locations AS sl'
        . ' LEFT JOIN ?:store_location_descriptions AS sld'
        . ' ON sld.store_location_id = sl.store_location_id AND sld.lang_code = ?s'
        . ' WHERE sl.company_id = ?i AND sl.status = ?s'
        . ' ORDER BY sl.position, sld.name',
        $lang_code,
        $company_id,
        'A'
    );
}

/**
 * Filters submitted IDs against active stock locations owned by the company.
 */
function fn_dv_low_stock_history_validate_warehouse_ids($company_id, $warehouse_ids)
{
    $requested_ids = fn_dv_low_stock_history_normalize_warehouse_ids($warehouse_ids);
    if (!$requested_ids) {
        return [];
    }

    $available_ids = array_map(
        'intval',
        array_column(fn_dv_low_stock_history_get_available_warehouses($company_id), 'store_location_id')
    );
    $validated_ids = array_values(array_intersect($requested_ids, $available_ids));
    sort($validated_ids, SORT_NUMERIC);

    return $validated_ids;
}

/**
 * Gets the warehouse scope configured for a company.
 */
function fn_dv_low_stock_history_get_warehouse_ids($company_id)
{
    fn_dv_low_stock_history_ensure_warehouse_scope_table();

    $warehouse_ids = db_get_field(
        'SELECT warehouse_ids FROM ?:dv_low_stock_warehouse_scope WHERE company_id = ?i',
        $company_id
    );

    return fn_dv_low_stock_history_normalize_warehouse_ids($warehouse_ids);
}

/**
 * Saves a validated warehouse scope for a company.
 */
function fn_dv_low_stock_history_save_warehouse_ids($company_id, array $warehouse_ids)
{
    fn_dv_low_stock_history_ensure_warehouse_scope_table();

    $warehouse_ids = fn_dv_low_stock_history_validate_warehouse_ids($company_id, $warehouse_ids);
    if (!$warehouse_ids) {
        return false;
    }

    db_query(
        'REPLACE INTO ?:dv_low_stock_warehouse_scope ?e',
        [
            'company_id'    => (int) $company_id,
            'warehouse_ids' => implode(',', $warehouse_ids),
            'updated_at'    => TIME,
        ]
    );

    return true;
}

/**
 * Returns configured company IDs.
 */
function fn_dv_low_stock_history_get_scoped_company_ids()
{
    fn_dv_low_stock_history_ensure_warehouse_scope_table();

    return array_map(
        'intval',
        db_get_fields(
            'SELECT company_id FROM ?:dv_low_stock_warehouse_scope WHERE warehouse_ids <> ?s',
            ''
        )
    );
}

/**
 * Gets readable warehouse names for notifications and settings UI.
 */
function fn_dv_low_stock_history_get_warehouse_names(array $warehouse_ids, $company_id)
{
    $warehouse_ids = fn_dv_low_stock_history_validate_warehouse_ids($company_id, $warehouse_ids);
    if (!$warehouse_ids) {
        return [];
    }

    return db_get_fields(
        'SELECT sld.name FROM ?:store_locations AS sl'
        . ' LEFT JOIN ?:store_location_descriptions AS sld'
        . ' ON sld.store_location_id = sl.store_location_id AND sld.lang_code = ?s'
        . ' WHERE sl.company_id = ?i AND sl.store_location_id IN (?n)'
        . ' ORDER BY sl.position, sld.name',
        CART_LANGUAGE,
        $company_id,
        $warehouse_ids
    );
}

/**
 * Sums product stock only at configured active warehouses.
 *
 * Returns null when warehouse scoping is not configured for the product company.
 */
function fn_dv_low_stock_history_get_monitored_amount($product_id, $company_id = null)
{
    $product_id = (int) $product_id;
    if ($product_id <= 0) {
        return null;
    }

    if ($company_id === null) {
        $company_id = (int) db_get_field(
            'SELECT company_id FROM ?:products WHERE product_id = ?i',
            $product_id
        );
    }

    $warehouse_ids = fn_dv_low_stock_history_get_warehouse_ids($company_id);
    if (!$warehouse_ids) {
        return null;
    }

    $amount = db_get_field(
        'SELECT COALESCE(SUM(wpa.amount), 0)'
        . ' FROM ?:warehouses_products_amount AS wpa'
        . ' INNER JOIN ?:store_locations AS sl ON sl.store_location_id = wpa.warehouse_id'
        . ' WHERE wpa.product_id = ?i'
        . ' AND wpa.warehouse_id IN (?n)'
        . ' AND sl.company_id = ?i AND sl.status = ?s',
        $product_id,
        $warehouse_ids,
        $company_id,
        'A'
    );

    return max(0, (int) $amount);
}

/**
 * Runs the vendor threshold matcher with the product company's setting values.
 */
function fn_dv_low_stock_history_compare_thresholds($product_id, $company_id)
{
    if (!function_exists('fn_cp_low_stock_categories_compare_thresholds')) {
        return null;
    }

    static $settings_by_company = [];
    if (!isset($settings_by_company[$company_id])) {
        $settings = Settings::instance();
        $settings_by_company[$company_id] = [
            'feature_id' => $settings->getValue(
                'feature_id',
                'cp_low_stock_categories',
                $company_id
            ),
            'threshold_variants' => $settings->getValue(
                'threshold_variants',
                'cp_low_stock_categories',
                $company_id
            ),
        ];
    }

    $feature_key = 'addons.cp_low_stock_categories.feature_id';
    $threshold_key = 'addons.cp_low_stock_categories.threshold_variants';
    $old_feature_id = Registry::get($feature_key);
    $old_threshold_variants = Registry::get($threshold_key);

    Registry::set($feature_key, $settings_by_company[$company_id]['feature_id']);
    Registry::set($threshold_key, $settings_by_company[$company_id]['threshold_variants']);

    try {
        return fn_cp_low_stock_categories_compare_thresholds($product_id);
    } finally {
        Registry::set($feature_key, $old_feature_id);
        Registry::set($threshold_key, $old_threshold_variants);
    }
}

/**
 * Checks the same category scope as the vendor add-on.
 */
function fn_dv_low_stock_history_is_product_tracked($product_id)
{
    static $tracked = [];

    if (array_key_exists($product_id, $tracked)) {
        return $tracked[$product_id];
    }

    $tracked[$product_id] = false;
    if (!function_exists('fn_cp_low_stock_categories_check_parent_category')) {
        return false;
    }

    $product_categories = db_get_array(
        'SELECT pc.category_id, c.id_path'
        . ' FROM ?:products_categories AS pc'
        . ' INNER JOIN ?:categories AS c ON c.category_id = pc.category_id'
        . ' WHERE pc.product_id = ?i',
        $product_id
    );

    foreach ($product_categories as $category_data) {
        if (fn_cp_low_stock_categories_check_parent_category(
            $category_data['id_path'],
            $category_data['category_id'],
            true,
            false
        )) {
            $tracked[$product_id] = true;
            break;
        }
    }

    return $tracked[$product_id];
}

/**
 * Returns products inside the vendor add-on's enabled category trees.
 */
function fn_dv_low_stock_history_get_monitored_product_ids($company_id)
{
    $feature_id = (int) Settings::instance()->getValue(
        'feature_id',
        'cp_low_stock_categories',
        $company_id
    );
    if ($feature_id <= 0) {
        return [];
    }

    $root_category_ids = array_map(
        'intval',
        db_get_fields('SELECT category_id FROM ?:categories WHERE cp_on_notification = ?s', 'Y')
    );
    if (!$root_category_ids) {
        return [];
    }

    $category_condition = [];
    foreach ($root_category_ids as $category_id) {
        $category_condition[] = db_quote(
            '(c.category_id = ?i OR c.id_path LIKE ?l)',
            $category_id,
            '%/' . $category_id . '/%'
        );
        $category_condition[] = db_quote('c.id_path LIKE ?l', $category_id . '/%');
        $category_condition[] = db_quote('c.id_path LIKE ?l', '%/' . $category_id);
    }

    return array_map(
        'intval',
        db_get_fields(
            'SELECT DISTINCT p.product_id'
            . ' FROM ?:products AS p'
            . ' INNER JOIN ?:products_categories AS pc ON pc.product_id = p.product_id'
            . ' INNER JOIN ?:categories AS c ON c.category_id = pc.category_id'
            . ' INNER JOIN ?:product_features_values AS pfv'
            . ' ON pfv.product_id = p.product_id'
            . ' AND pfv.feature_id = ?i AND pfv.lang_code = ?s'
            . ' WHERE p.company_id = ?i AND p.status = ?s'
            . ' AND (' . implode(' OR ', $category_condition) . ')',
            $feature_id,
            CART_LANGUAGE,
            $company_id,
            'A'
        )
    );
}

/**
 * Checks all fail-closed conditions for a low-stock notification.
 */
function fn_dv_low_stock_history_is_notification_eligible(
    $product_status,
    $tracked,
    $threshold,
    $amount
) {
    return $product_status === 'A'
        && $tracked
        && $threshold !== null
        && $threshold > 0
        && $amount !== null
        && $amount > 0
        && $amount < $threshold;
}

/**
 * Chooses a queue state without creating duplicate low-stock episodes.
 */
function fn_dv_low_stock_history_decide_queue_status($current_status, $eligible, $baseline = false)
{
    if (!$eligible) {
        return 'resolved';
    }

    if ($baseline) {
        return $current_status === 'send' ? 'send' : 'baseline';
    }

    if (in_array($current_status, ['send', 'baseline'], true)) {
        return $current_status;
    }

    return 'new';
}

/**
 * Synchronizes one queue row from selected-warehouse stock.
 */
function fn_dv_low_stock_history_sync_product_queue($product_id, $baseline = false)
{
    $product_id = (int) $product_id;
    $product = db_get_row(
        'SELECT company_id, status FROM ?:products WHERE product_id = ?i',
        $product_id
    );
    if (!$product) {
        return [
            'scoped' => false,
            'action' => 'unchanged',
        ];
    }

    $company_id = (int) $product['company_id'];
    $amount = fn_dv_low_stock_history_get_monitored_amount($product_id, $company_id);

    if ($amount === null) {
        return [
            'scoped' => false,
            'action' => 'unchanged',
        ];
    }

    $threshold = fn_dv_low_stock_history_compare_thresholds($product_id, $company_id);
    $tracked = fn_dv_low_stock_history_is_product_tracked($product_id);
    $eligible = fn_dv_low_stock_history_is_notification_eligible(
        $product['status'],
        $tracked,
        $threshold,
        $amount
    );

    $queue_item = db_get_row(
        'SELECT queue_id, status, amount, threshold'
        . ' FROM ?:cp_low_stock_queue'
        . ' WHERE product_id = ?i'
        . ' ORDER BY queue_id DESC LIMIT 1',
        $product_id
    );
    $current_status = $queue_item['status'] ?? null;
    $desired_status = fn_dv_low_stock_history_decide_queue_status(
        $current_status,
        $eligible,
        $baseline
    );
    $threshold = max(0, (int) $threshold);
    $action = 'unchanged';

    if (!$queue_item) {
        if ($desired_status !== 'resolved') {
            db_query(
                'INSERT INTO ?:cp_low_stock_queue ?e',
                [
                    'product_id' => $product_id,
                    'amount'     => $amount,
                    'threshold'  => $threshold,
                    'created_at' => TIME,
                    'notified_at'=> 0,
                    'status'     => $desired_status,
                ]
            );
            $action = $desired_status;
        }
    } else {
        $update = [
            'amount'    => $amount,
            'threshold' => $threshold,
        ];

        if ($current_status !== $desired_status) {
            $update['status'] = $desired_status;
            if ($desired_status === 'new') {
                $update['created_at'] = TIME;
                $update['notified_at'] = 0;
            }
            $action = $desired_status;
        } elseif (
            (int) $queue_item['amount'] !== $amount
            || (int) $queue_item['threshold'] !== $threshold
        ) {
            $action = 'refreshed';
        }

        if ($action !== 'unchanged') {
            db_query(
                'UPDATE ?:cp_low_stock_queue SET ?u WHERE queue_id = ?i',
                $update,
                $queue_item['queue_id']
            );
        }
    }

    return [
        'scoped'       => true,
        'action'       => $action,
        'product_id'   => $product_id,
        'company_id'   => $company_id,
        'product_status' => $product['status'],
        'amount'       => $amount,
        'threshold'    => $threshold,
        'eligible'     => $eligible,
        'queue_status' => $desired_status,
    ];
}

/**
 * Builds a duplicate-safe baseline when the warehouse selection changes.
 */
function fn_dv_low_stock_history_rebuild_company_queue($company_id, $baseline = true)
{
    $product_ids = fn_dv_low_stock_history_get_monitored_product_ids($company_id);
    $queue_product_ids = db_get_fields(
        'SELECT DISTINCT q.product_id'
        . ' FROM ?:cp_low_stock_queue AS q'
        . ' INNER JOIN ?:products AS p ON p.product_id = q.product_id'
        . ' WHERE p.company_id = ?i',
        $company_id
    );
    $product_ids = array_values(array_unique(array_merge(
        $product_ids,
        array_map('intval', $queue_product_ids)
    )));

    $result = [
        'checked'   => 0,
        'new'       => 0,
        'baseline'  => 0,
        'resolved'  => 0,
        'refreshed' => 0,
        'unchanged' => 0,
    ];

    foreach ($product_ids as $product_id) {
        $sync_result = fn_dv_low_stock_history_sync_product_queue($product_id, $baseline);
        if (empty($sync_result['scoped'])) {
            continue;
        }

        $result['checked']++;
        $action = $sync_result['action'];
        if (isset($result[$action])) {
            $result[$action]++;
        }
    }

    return $result;
}

/**
 * Detects stock transitions that bypass product hooks, including CommerceML stock writes.
 */
function fn_dv_low_stock_history_scan_scoped_products()
{
    $result = [];
    foreach (fn_dv_low_stock_history_get_scoped_company_ids() as $company_id) {
        $result[$company_id] = fn_dv_low_stock_history_rebuild_company_queue(
            $company_id,
            false
        );
    }

    return $result;
}

/**
 * Performs the final fail-closed validation for one pending notification.
 */
function fn_dv_low_stock_history_prepare_notification_queue_item(array $item)
{
    if (empty($item['product_id']) || empty($item['queue_id'])) {
        return null;
    }

    $sync_result = fn_dv_low_stock_history_sync_product_queue($item['product_id'], false);
    if (empty($sync_result['scoped'])) {
        return $item;
    }

    $queue_item = db_get_row(
        'SELECT status, amount, threshold FROM ?:cp_low_stock_queue WHERE queue_id = ?i',
        $item['queue_id']
    );
    if (empty($queue_item) || $queue_item['status'] !== 'new') {
        return null;
    }

    $item['amount'] = (int) $queue_item['amount'];
    $item['threshold'] = (int) $queue_item['threshold'];

    return $item;
}

/**
 * Reconciles the queue after standard product imports complete.
 */
function fn_dv_low_stock_history_exim_products_post_processing(array $primary_object_ids)
{
    foreach ($primary_object_ids as $object_id) {
        if (!empty($object_id['product_id'])) {
            fn_dv_low_stock_history_sync_product_queue((int) $object_id['product_id']);
        }
    }

    return true;
}

/**
 * Runs after warehouse and vendor stock handlers.
 */
function fn_dv_low_stock_history_update_product_amount(
    $new_amount,
    $product_id,
    $cart_id,
    $tracking,
    $notify,
    $order_info,
    $amount_delta,
    $current_amount,
    $original_amount,
    $sign
) {
    try {
        fn_dv_low_stock_history_sync_product_queue((int) $product_id);
    } catch (Throwable $exception) {
        error_log('DV low stock warehouse amount sync failed: ' . $exception->getMessage());
    }
}

/**
 * Runs after the vendor add-on's product update handler.
 */
function fn_dv_low_stock_history_update_product_post($product_data, $product_id, $lang_code, $create)
{
    try {
        fn_dv_low_stock_history_sync_product_queue((int) $product_id);
    } catch (Throwable $exception) {
        error_log('DV low stock warehouse product sync failed: ' . $exception->getMessage());
    }
}

/**
 * Adds unit snapshots to the existing low-stock log entry.
 */
function fn_dv_low_stock_history_save_log(
    $type,
    $action,
    $data,
    $user_id,
    &$content,
    $event_type = null,
    $object_primary_keys = []
) {
    if (
        $type !== 'cp_low_stock'
        || $action !== 'send'
        || empty($data['product_id'])
        || !is_array($content)
    ) {
        return;
    }

    try {
        $pieces_per_m2 = fn_dv_low_stock_history_get_pieces_per_m2((int) $data['product_id']);
        $amount = isset($data['amount']) && is_numeric($data['amount'])
            ? (float) $data['amount']
            : null;

        if ($pieces_per_m2 === null || $amount === null || $amount < 0) {
            return;
        }

        $content['dv_low_stock_history.pieces_per_m2'] = $pieces_per_m2;
        $content['dv_low_stock_history.square_meters'] = round($amount / $pieces_per_m2, 3);
    } catch (Throwable $exception) {
        error_log('DV low stock history snapshot failed: ' . $exception->getMessage());
    }
}

/**
 * Returns the configured pieces-per-square-meter feature value for a product.
 */
function fn_dv_low_stock_history_get_pieces_per_m2($product_id)
{
    $feature_id = (int) Registry::get('addons.cp_low_stock_categories.feature_id');
    if ($product_id <= 0 || $feature_id <= 0) {
        return null;
    }

    if (function_exists('fn_cp_low_stock_categories_get_feature_variant_products')) {
        $feature = fn_cp_low_stock_categories_get_feature_variant_products($product_id, $feature_id);
    } else {
        $feature = db_get_row(
            'SELECT pfv.value_int, pfvd.variant'
            . ' FROM ?:product_features_values AS pfv'
            . ' LEFT JOIN ?:product_feature_variant_descriptions AS pfvd'
            . ' ON pfvd.variant_id = pfv.variant_id AND pfvd.lang_code = ?s'
            . ' WHERE pfv.product_id = ?i AND pfv.feature_id = ?i AND pfv.lang_code = ?s',
            CART_LANGUAGE,
            $product_id,
            $feature_id,
            CART_LANGUAGE
        );
    }

    $value = $feature['value_int'] ?? ($feature['variant'] ?? null);

    return fn_dv_low_stock_history_extract_positive_number($value);
}

/**
 * Extracts a positive decimal value from imported feature text.
 */
function fn_dv_low_stock_history_extract_positive_number($value)
{
    if ($value === null || $value === '') {
        return null;
    }

    $normalized = str_replace(',', '.', trim((string) $value));
    if (!preg_match('/-?\d+(?:\.\d+)?/u', $normalized, $matches)) {
        return null;
    }

    $number = (float) $matches[0];

    return $number > 0 ? $number : null;
}

/**
 * Gets notification history from CS-Cart's append-only event log.
 */
function fn_dv_low_stock_history_get_history(array $params, $items_per_page = 50)
{
    $params['page'] = isset($params['page']) ? (int) $params['page'] : 1;
    $params['items_per_page'] = isset($params['items_per_page'])
        ? (int) $params['items_per_page']
        : (int) $items_per_page;
    $params['history_started_at'] = (int) db_get_field(
        'SELECT install_datetime FROM ?:addons WHERE addon = ?s',
        'dv_low_stock_history'
    );

    $condition = db_quote(
        ' WHERE type = ?s AND action = ?s AND timestamp >= ?i',
        'cp_low_stock',
        'send',
        $params['history_started_at']
    );

    if (!empty($params['company_id'])) {
        $condition .= db_quote(' AND company_id = ?i', (int) $params['company_id']);
    }

    $params['total_items'] = (int) db_get_field('SELECT COUNT(*) FROM ?:logs' . $condition);
    $limit = db_paginate($params['page'], $params['items_per_page'], $params['total_items']);
    $rows = db_get_array(
        'SELECT log_id, timestamp, company_id, content'
        . ' FROM ?:logs'
        . $condition
        . ' ORDER BY timestamp DESC, log_id DESC'
        . $limit
    );

    $history = [];
    foreach ($rows as $row) {
        $content = @unserialize($row['content'], ['allowed_classes' => false]);
        if (!is_array($content)) {
            continue;
        }

        $product_label = (string) ($content['product'] ?? '');
        $product_id = 0;
        if (preg_match('/\s*\(#(\d+)\)\s*$/u', $product_label, $matches)) {
            $product_id = (int) $matches[1];
            $product_name = trim(preg_replace('/\s*\(#\d+\)\s*$/u', '', $product_label));
        } else {
            $product_name = $product_label;
        }

        $amount = isset($content['cp_low_stock_categories.log.amount'])
            && is_numeric($content['cp_low_stock_categories.log.amount'])
            ? (float) $content['cp_low_stock_categories.log.amount']
            : null;
        $pieces_per_m2 = isset($content['dv_low_stock_history.pieces_per_m2'])
            ? fn_dv_low_stock_history_extract_positive_number(
                $content['dv_low_stock_history.pieces_per_m2']
            )
            : null;

        if ($pieces_per_m2 === null && $product_id > 0) {
            $pieces_per_m2 = fn_dv_low_stock_history_get_pieces_per_m2($product_id);
        }

        $square_meters = isset($content['dv_low_stock_history.square_meters'])
            && is_numeric($content['dv_low_stock_history.square_meters'])
            ? (float) $content['dv_low_stock_history.square_meters']
            : null;

        if ($square_meters === null && $amount !== null && $pieces_per_m2 !== null) {
            $square_meters = $amount / $pieces_per_m2;
        }

        $history[] = [
            'log_id'                => (int) $row['log_id'],
            'timestamp'             => (int) $row['timestamp'],
            'company_id'            => (int) $row['company_id'],
            'product_id'            => $product_id,
            'product_name'          => $product_name,
            'product_code'          => trim((string) ($content['cp_ls_product_code'] ?? '')),
            'amount'                => $amount,
            'amount_formatted'      => fn_dv_low_stock_history_format_number($amount, 3),
            'pieces_per_m2'         => $pieces_per_m2,
            'pieces_per_m2_display' => fn_dv_low_stock_history_format_number($pieces_per_m2, 4),
            'square_meters'         => $square_meters,
            'square_meters_display' => fn_dv_low_stock_history_format_number($square_meters, 3),
        ];
    }

    return [$history, $params];
}

/**
 * Formats a decimal without meaningless trailing zeroes.
 */
function fn_dv_low_stock_history_format_number($value, $precision)
{
    if ($value === null || !is_numeric($value)) {
        return null;
    }

    $formatted = number_format((float) $value, (int) $precision, ',', ' ');

    return rtrim(rtrim($formatted, '0'), ',');
}
