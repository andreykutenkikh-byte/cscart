<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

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
