<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

if ($mode !== 'view') {
    return;
}

$product = Tygh::$app['view']->getTemplateVars('product');
$company_id = (int) Registry::get('runtime.company_id');

if (empty($product['product_id'])
    || !$company_id
    || !empty($product['company_id']) && (int) $product['company_id'] !== $company_id
) {
    return;
}

$rules = fn_dv_product_feature_notices_get_active_rules($company_id, CART_LANGUAGE);
if (!$rules) {
    return;
}

$feature_ids = [];
foreach ($rules as $rule) {
    foreach ($rule['conditions'] as $condition_row) {
        $feature_ids[] = (int) $condition_row['feature_id'];
    }
}
$feature_ids = array_values(array_unique(array_filter($feature_ids)));
if (!$feature_ids) {
    return;
}

$feature_values = fn_dv_product_feature_notices_get_product_feature_values(
    $product,
    $feature_ids,
    $company_id,
    CART_LANGUAGE
);
$notices = fn_dv_product_feature_notices_match_rules($rules, $feature_values, $company_id);

if ($notices) {
    Tygh::$app['view']->assign('dv_product_feature_notices', $notices);
}
