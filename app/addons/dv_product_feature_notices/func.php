<?php

use Tygh\Enum\ObjectStatuses;
use Tygh\Enum\ProductFeatures;
use Tygh\Languages\Languages;
use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

/**
 * Gets notification rules for the administration list.
 *
 * @param array  $params
 * @param int    $items_per_page
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_rules(array $params = [], $items_per_page = 0, $lang_code = DESCR_SL)
{
    $params = array_merge([
        'page'           => 1,
        'items_per_page' => $items_per_page,
        'status'         => '',
        'company_id'     => 0,
        'q'              => '',
    ], $params);

    $condition = '1';
    $condition .= fn_get_company_condition('rules.company_id');

    if (!empty($params['company_id'])) {
        $condition .= db_quote(' AND rules.company_id = ?i', $params['company_id']);
    }

    if (in_array($params['status'], [ObjectStatuses::ACTIVE, ObjectStatuses::DISABLED], true)) {
        $condition .= db_quote(' AND rules.status = ?s', $params['status']);
    }

    if (fn_string_not_empty($params['q'])) {
        $condition .= db_quote(' AND rules.internal_name LIKE ?l', '%' . trim($params['q']) . '%');
    }

    $limit = '';
    if (!empty($params['items_per_page'])) {
        $params['total_items'] = (int) db_get_field(
            'SELECT COUNT(*) FROM ?:dv_product_feature_notice_rules AS rules WHERE ?p',
            $condition
        );
        $limit = db_paginate($params['page'], $params['items_per_page'], $params['total_items']);
    }

    $rules = db_get_array(
        'SELECT rules.*, descriptions.title, companies.company,'
        . ' (SELECT COUNT(*) FROM ?:dv_product_feature_notice_conditions AS condition_rows'
        . ' WHERE condition_rows.rule_id = rules.rule_id) AS conditions_count'
        . ' FROM ?:dv_product_feature_notice_rules AS rules'
        . ' LEFT JOIN ?:dv_product_feature_notice_descriptions AS descriptions'
        . ' ON descriptions.rule_id = rules.rule_id AND descriptions.lang_code = ?s'
        . ' LEFT JOIN ?:companies AS companies ON companies.company_id = rules.company_id'
        . ' WHERE ?p ORDER BY rules.position, rules.rule_id ?p',
        $lang_code,
        $condition,
        $limit
    );

    return [$rules, $params];
}

/**
 * Gets one rule and prepares its conditions for the admin form.
 *
 * @param int    $rule_id
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_rule($rule_id, $lang_code = DESCR_SL)
{
    $rule_id = (int) $rule_id;
    if (!$rule_id) {
        return [];
    }

    $condition = db_quote('rules.rule_id = ?i', $rule_id);
    $condition .= fn_get_company_condition('rules.company_id');

    $rule = db_get_row(
        'SELECT rules.*, descriptions.title, descriptions.content, companies.company'
        . ' FROM ?:dv_product_feature_notice_rules AS rules'
        . ' LEFT JOIN ?:dv_product_feature_notice_descriptions AS descriptions'
        . ' ON descriptions.rule_id = rules.rule_id AND descriptions.lang_code = ?s'
        . ' LEFT JOIN ?:companies AS companies ON companies.company_id = rules.company_id'
        . ' WHERE ?p',
        $lang_code,
        $condition
    );

    if (!$rule) {
        return [];
    }

    $conditions = db_get_array(
        'SELECT * FROM ?:dv_product_feature_notice_conditions'
        . ' WHERE rule_id = ?i ORDER BY position, condition_id',
        $rule_id
    );

    $feature_ids = array_values(array_unique(array_map('intval', array_column($conditions, 'feature_id'))));
    $features = fn_dv_product_feature_notices_get_feature_definitions(
        (int) $rule['company_id'],
        $feature_ids,
        $lang_code
    );
    $variants = fn_dv_product_feature_notices_get_feature_variants(array_keys($features), $lang_code);

    foreach ($conditions as &$condition_row) {
        $condition_row = fn_dv_product_feature_notices_prepare_condition_for_admin(
            $condition_row,
            $features,
            $variants
        );
    }
    unset($condition_row);

    $rule['conditions'] = $conditions;

    return $rule;
}

/**
 * Creates or updates a rule.
 *
 * @param array  $rule_data
 * @param int    $rule_id
 * @param string $lang_code
 * @param array  $errors
 *
 * @return int|false
 */
function fn_dv_product_feature_notices_update_rule(array $rule_data, $rule_id, $lang_code, array &$errors)
{
    $rule_id = (int) $rule_id;
    $existing_rule = $rule_id
        ? fn_dv_product_feature_notices_get_rule($rule_id, $lang_code)
        : [];

    if ($rule_id && !$existing_rule) {
        $errors[] = __('dv_product_feature_notices.rule_not_available');
        return false;
    }

    $runtime_company_id = (int) Registry::get('runtime.company_id');
    if ($existing_rule) {
        $company_id = (int) $existing_rule['company_id'];
    } elseif ($runtime_company_id) {
        $company_id = $runtime_company_id;
    } else {
        $company_id = isset($rule_data['company_id']) ? (int) $rule_data['company_id'] : 0;
    }

    $internal_name = isset($rule_data['internal_name']) ? trim((string) $rule_data['internal_name']) : '';
    $title = isset($rule_data['title']) ? trim((string) $rule_data['title']) : '';
    $content = isset($rule_data['content']) ? (string) $rule_data['content'] : '';
    $status = isset($rule_data['status']) && $rule_data['status'] === ObjectStatuses::ACTIVE
        ? ObjectStatuses::ACTIVE
        : ObjectStatuses::DISABLED;
    $match_mode = isset($rule_data['match_mode']) && $rule_data['match_mode'] === 'any' ? 'any' : 'all';
    $position = isset($rule_data['position']) ? max(0, (int) $rule_data['position']) : 0;

    if ($internal_name === '') {
        $errors[] = __('dv_product_feature_notices.internal_name_required');
    }

    if (!fn_dv_product_feature_notices_is_company_available($company_id)) {
        $errors[] = __('dv_product_feature_notices.storefront_required');
    }

    $raw_conditions = isset($rule_data['conditions']) && is_array($rule_data['conditions'])
        ? $rule_data['conditions']
        : [];
    $conditions = fn_dv_product_feature_notices_normalize_conditions(
        $raw_conditions,
        $company_id,
        $lang_code
    );

    if ($status === ObjectStatuses::ACTIVE) {
        if (fn_dv_product_feature_notices_is_content_empty($content)) {
            $errors[] = __('dv_product_feature_notices.active_content_required');
        }

        $condition_errors = [];
        if (!fn_dv_product_feature_notices_validate_conditions(
            $conditions,
            $company_id,
            $lang_code,
            $condition_errors
        )) {
            $errors = array_merge($errors, $condition_errors);
        }
    }

    if ($errors) {
        return false;
    }

    $now = TIME;
    $db_rule = [
        'company_id'        => $company_id,
        'internal_name'     => $internal_name,
        'status'            => $status,
        'match_mode'        => $match_mode,
        'position'          => $position,
        'updated_timestamp' => $now,
    ];

    db_query('START TRANSACTION');

    try {
        if ($rule_id) {
            db_query(
                'UPDATE ?:dv_product_feature_notice_rules SET ?u WHERE rule_id = ?i',
                $db_rule,
                $rule_id
            );
        } else {
            $db_rule['timestamp'] = $now;
            $rule_id = (int) db_query(
                'INSERT INTO ?:dv_product_feature_notice_rules ?e',
                $db_rule
            );
        }

        $description = [
            'rule_id'   => $rule_id,
            'lang_code' => $lang_code,
            'title'     => $title,
            'content'   => $content,
        ];

        if ($existing_rule) {
            db_query(
                'REPLACE INTO ?:dv_product_feature_notice_descriptions ?e',
                $description
            );
        } else {
            foreach (Languages::getAll() as $description['lang_code'] => $language) {
                db_query(
                    'REPLACE INTO ?:dv_product_feature_notice_descriptions ?e',
                    $description
                );
            }
        }

        db_query(
            'DELETE FROM ?:dv_product_feature_notice_conditions WHERE rule_id = ?i',
            $rule_id
        );

        foreach ($conditions as $condition_row) {
            $condition_row['rule_id'] = $rule_id;
            db_query(
                'INSERT INTO ?:dv_product_feature_notice_conditions ?e',
                $condition_row
            );
        }

        db_query('COMMIT');
    } catch (Throwable $exception) {
        db_query('ROLLBACK');
        $errors[] = __('dv_product_feature_notices.save_failed');
        return false;
    }

    fn_dv_product_feature_notices_clear_rules_cache($company_id);

    return $rule_id;
}

/**
 * Deletes a rule after standard company ownership validation.
 *
 * @param int $rule_id
 *
 * @return bool
 */
function fn_dv_product_feature_notices_delete_rule($rule_id)
{
    $rule_id = (int) $rule_id;
    if (!$rule_id || !fn_check_company_id('dv_product_feature_notice_rules', 'rule_id', $rule_id)) {
        return false;
    }

    $company_id = (int) db_get_field(
        'SELECT company_id FROM ?:dv_product_feature_notice_rules WHERE rule_id = ?i',
        $rule_id
    );

    db_query('START TRANSACTION');
    try {
        db_query('DELETE FROM ?:dv_product_feature_notice_conditions WHERE rule_id = ?i', $rule_id);
        db_query('DELETE FROM ?:dv_product_feature_notice_descriptions WHERE rule_id = ?i', $rule_id);
        db_query('DELETE FROM ?:dv_product_feature_notice_rules WHERE rule_id = ?i', $rule_id);
        db_query('COMMIT');
    } catch (Throwable $exception) {
        db_query('ROLLBACK');
        return false;
    }

    fn_dv_product_feature_notices_clear_rules_cache($company_id);

    return true;
}

/**
 * Changes rule status and prevents activation of incomplete rules.
 *
 * @param int    $rule_id
 * @param string $status
 * @param string $lang_code
 * @param string $error
 *
 * @return bool
 */
function fn_dv_product_feature_notices_update_status($rule_id, $status, $lang_code, &$error)
{
    $rule_id = (int) $rule_id;
    $status = $status === ObjectStatuses::ACTIVE ? ObjectStatuses::ACTIVE : ObjectStatuses::DISABLED;

    if (!$rule_id || !fn_check_company_id('dv_product_feature_notice_rules', 'rule_id', $rule_id)) {
        $error = __('dv_product_feature_notices.rule_not_available');
        return false;
    }

    if ($status === ObjectStatuses::ACTIVE && !fn_dv_product_feature_notices_can_activate_rule(
        $rule_id,
        $lang_code,
        $error
    )) {
        return false;
    }

    $company_id = (int) db_get_field(
        'SELECT company_id FROM ?:dv_product_feature_notice_rules WHERE rule_id = ?i',
        $rule_id
    );

    db_query(
        'UPDATE ?:dv_product_feature_notice_rules SET status = ?s, updated_timestamp = ?i WHERE rule_id = ?i',
        $status,
        TIME,
        $rule_id
    );
    fn_dv_product_feature_notices_clear_rules_cache($company_id);

    return true;
}

/**
 * Validates a persisted rule before status activation.
 *
 * @param int    $rule_id
 * @param string $lang_code
 * @param string $error
 *
 * @return bool
 */
function fn_dv_product_feature_notices_can_activate_rule($rule_id, $lang_code, &$error)
{
    $rule = fn_dv_product_feature_notices_get_rule($rule_id, $lang_code);
    if (!$rule) {
        $error = __('dv_product_feature_notices.rule_not_available');
        return false;
    }

    if (fn_dv_product_feature_notices_is_content_empty($rule['content'])) {
        $error = __('dv_product_feature_notices.active_content_required');
        return false;
    }

    $conditions = [];
    foreach ($rule['conditions'] as $condition_row) {
        $conditions[] = [
            'feature_id' => (int) $condition_row['feature_id'],
            'operator'   => $condition_row['operator'],
            'value'      => fn_dv_product_feature_notices_encode_values($condition_row['values']),
            'position'   => (int) $condition_row['position'],
        ];
    }

    $condition_errors = [];
    if (!fn_dv_product_feature_notices_validate_conditions(
        $conditions,
        (int) $rule['company_id'],
        $lang_code,
        $condition_errors
    )) {
        $error = reset($condition_errors);
        return false;
    }

    return true;
}

/**
 * Normalizes submitted condition rows for storage.
 *
 * @param array  $rows
 * @param int    $company_id
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_normalize_conditions(array $rows, $company_id, $lang_code)
{
    $feature_ids = [];
    foreach ($rows as $row) {
        if (!empty($row['feature_id'])) {
            $feature_ids[] = (int) $row['feature_id'];
        }
    }

    $features = fn_dv_product_feature_notices_get_feature_definitions(
        (int) $company_id,
        array_values(array_unique($feature_ids)),
        $lang_code
    );
    $operators = fn_dv_product_feature_notices_get_operators();
    $conditions = [];
    $position = 0;

    foreach ($rows as $row) {
        $feature_id = isset($row['feature_id']) ? (int) $row['feature_id'] : 0;
        $operator = isset($row['operator']) ? (string) $row['operator'] : '';
        if (!$feature_id || !isset($operators[$operator])) {
            continue;
        }

        $values = [];
        if (!in_array($operator, ['is_filled', 'is_empty'], true)) {
            $feature_type = isset($features[$feature_id]['feature_type'])
                ? $features[$feature_id]['feature_type']
                : '';

            if (fn_dv_product_feature_notices_is_selectable_type($feature_type)) {
                if ($operator === 'any_of') {
                    $values = isset($row['value_variants']) ? (array) $row['value_variants'] : [];
                } elseif (isset($row['value_variant'])) {
                    $values = [(string) $row['value_variant']];
                }
            } elseif ($operator === 'any_of') {
                $values = fn_dv_product_feature_notices_split_values(
                    isset($row['value_list']) ? $row['value_list'] : ''
                );
            } elseif (isset($row['value_text'])) {
                $values = [(string) $row['value_text']];
            }
        }

        $values = array_values(array_unique(array_filter(array_map(
            static function ($value) {
                return trim((string) $value);
            },
            $values
        ), static function ($value) {
            return $value !== '';
        })));

        $conditions[] = [
            'feature_id' => $feature_id,
            'operator'   => $operator,
            'value'      => fn_dv_product_feature_notices_encode_values($values),
            'position'   => isset($row['position']) ? max(0, (int) $row['position']) : $position,
        ];
        $position += 10;
    }

    return $conditions;
}

/**
 * Validates conditions for an active rule.
 *
 * @param array  $conditions
 * @param int    $company_id
 * @param string $lang_code
 * @param array  $errors
 *
 * @return bool
 */
function fn_dv_product_feature_notices_validate_conditions(
    array $conditions,
    $company_id,
    $lang_code,
    array &$errors
) {
    if (!$conditions) {
        $errors[] = __('dv_product_feature_notices.active_conditions_required');
        return false;
    }

    $feature_ids = array_values(array_unique(array_map('intval', array_column($conditions, 'feature_id'))));
    $features = fn_dv_product_feature_notices_get_feature_definitions($company_id, $feature_ids, $lang_code);
    $variants = fn_dv_product_feature_notices_get_feature_variants(array_keys($features), $lang_code);
    $operators = fn_dv_product_feature_notices_get_operators();

    foreach ($conditions as $condition_row) {
        $feature_id = (int) $condition_row['feature_id'];
        $operator = $condition_row['operator'];
        $values = fn_dv_product_feature_notices_decode_values($condition_row['value']);

        if (!isset($features[$feature_id])) {
            $errors[] = __('dv_product_feature_notices.feature_unavailable', ['[id]' => $feature_id]);
            continue;
        }

        if (!isset($operators[$operator])) {
            $errors[] = __('dv_product_feature_notices.invalid_operator');
            continue;
        }

        if (in_array($operator, ['equals', 'any_of'], true) && !$values) {
            $errors[] = __('dv_product_feature_notices.condition_value_required');
            continue;
        }

        $feature_type = $features[$feature_id]['feature_type'];
        if (fn_dv_product_feature_notices_is_selectable_type($feature_type) && $values) {
            $available_variant_ids = isset($variants[$feature_id])
                ? array_map('strval', array_keys($variants[$feature_id]))
                : [];
            if (array_diff(array_map('strval', $values), $available_variant_ids)) {
                $errors[] = __('dv_product_feature_notices.variant_unavailable');
            }
        }

        if ($feature_type === ProductFeatures::NUMBER_FIELD && $values) {
            foreach ($values as $value) {
                if (fn_dv_product_feature_notices_normalize_number($value) === null) {
                    $errors[] = __('dv_product_feature_notices.invalid_number');
                    break;
                }
            }
        }
    }

    $errors = array_values(array_unique($errors));

    return !$errors;
}

/**
 * Gets feature definitions available to the selected storefront.
 *
 * @param int    $company_id
 * @param array  $feature_ids
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_feature_definitions($company_id, array $feature_ids = [], $lang_code = DESCR_SL)
{
    $company_id = (int) $company_id;
    if (!$company_id) {
        return [];
    }

    $condition = db_quote(
        'features.feature_type != ?s AND features.status = ?s'
        . ' AND features.company_id IN (?n)'
        . ' AND (parent_features.feature_id IS NULL OR parent_features.status = ?s)',
        ProductFeatures::GROUP,
        ObjectStatuses::ACTIVE,
        [0, $company_id],
        ObjectStatuses::ACTIVE
    );

    if ($feature_ids) {
        $condition .= db_quote(' AND features.feature_id IN (?n)', $feature_ids);
    }

    $features = db_get_hash_array(
        'SELECT features.feature_id, features.feature_type, features.company_id,'
        . ' descriptions.description, descriptions.internal_name'
        . ' FROM ?:product_features AS features'
        . ' LEFT JOIN ?:product_features AS parent_features'
        . ' ON parent_features.feature_id = features.parent_id'
        . ' LEFT JOIN ?:product_features_descriptions AS descriptions'
        . ' ON descriptions.feature_id = features.feature_id AND descriptions.lang_code = ?s'
        . ' WHERE ?p ORDER BY descriptions.description, features.feature_id',
        'feature_id',
        $lang_code,
        $condition
    );

    foreach ($features as &$feature) {
        $feature['name'] = trim((string) $feature['description']);
        if ($feature['name'] === '') {
            $feature['name'] = trim((string) $feature['internal_name']);
        }
        if ($feature['name'] === '') {
            $feature['name'] = '#' . $feature['feature_id'];
        }
        $feature['selectable'] = fn_dv_product_feature_notices_is_selectable_type($feature['feature_type']);
        $feature['numeric'] = $feature['feature_type'] === ProductFeatures::NUMBER_FIELD;
    }
    unset($feature);

    return $features;
}

/**
 * Gets variants grouped by feature ID.
 *
 * @param array  $feature_ids
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_feature_variants(array $feature_ids, $lang_code = DESCR_SL)
{
    $feature_ids = array_values(array_unique(array_filter(array_map('intval', $feature_ids))));
    if (!$feature_ids) {
        return [];
    }

    $rows = db_get_array(
        'SELECT variants.feature_id, variants.variant_id, descriptions.variant'
        . ' FROM ?:product_feature_variants AS variants'
        . ' LEFT JOIN ?:product_feature_variant_descriptions AS descriptions'
        . ' ON descriptions.variant_id = variants.variant_id AND descriptions.lang_code = ?s'
        . ' WHERE variants.feature_id IN (?n)'
        . ' ORDER BY variants.feature_id, variants.position, descriptions.variant',
        $lang_code,
        $feature_ids
    );

    $variants = [];
    foreach ($rows as $row) {
        $variants[(int) $row['feature_id']][(int) $row['variant_id']] = [
            'variant_id' => (int) $row['variant_id'],
            'variant'    => (string) $row['variant'],
        ];
    }

    return $variants;
}

/**
 * Prepares one condition for rendering in the admin dynamic row.
 *
 * @param array $condition_row
 * @param array $features
 * @param array $variants
 *
 * @return array
 */
function fn_dv_product_feature_notices_prepare_condition_for_admin(
    array $condition_row,
    array $features,
    array $variants
) {
    $feature_id = (int) $condition_row['feature_id'];
    $values = fn_dv_product_feature_notices_decode_values($condition_row['value']);
    $condition_row['values'] = $values;
    $condition_row['feature_missing'] = !isset($features[$feature_id]);
    $condition_row['feature_name'] = isset($features[$feature_id])
        ? $features[$feature_id]['name']
        : '#' . $feature_id;
    $condition_row['feature_type'] = isset($features[$feature_id])
        ? $features[$feature_id]['feature_type']
        : '';
    $condition_row['value_text'] = isset($values[0]) ? $values[0] : '';
    $condition_row['value_list'] = implode(PHP_EOL, $values);
    $condition_row['value_variant'] = isset($values[0]) ? $values[0] : '';
    $condition_row['value_variants'] = $values;
    $condition_row['variant_missing'] = false;

    if (!$condition_row['feature_missing']
        && fn_dv_product_feature_notices_is_selectable_type($condition_row['feature_type'])
        && $values
    ) {
        $available_ids = isset($variants[$feature_id])
            ? array_map('strval', array_keys($variants[$feature_id]))
            : [];
        $condition_row['variant_missing'] = (bool) array_diff(array_map('strval', $values), $available_ids);
    }

    return $condition_row;
}

/**
 * Gets active rule definitions from the CS-Cart registry cache.
 *
 * @param int    $company_id
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_active_rules($company_id, $lang_code = CART_LANGUAGE)
{
    $company_id = (int) $company_id;
    if (!$company_id) {
        return [];
    }

    $cache_key = 'dv_pfn_active_' . $company_id . '_' . $lang_code;
    Registry::registerCache(
        ['dv_product_feature_notices', $cache_key],
        [
            'dv_product_feature_notice_rules',
            'dv_product_feature_notice_descriptions',
            'dv_product_feature_notice_conditions',
        ],
        Registry::cacheLevel('static'),
        true
    );

    if (Registry::isExist($cache_key)) {
        return (array) Registry::get($cache_key);
    }

    $rules = db_get_hash_array(
        'SELECT rules.*, descriptions.title, descriptions.content'
        . ' FROM ?:dv_product_feature_notice_rules AS rules'
        . ' INNER JOIN ?:dv_product_feature_notice_descriptions AS descriptions'
        . ' ON descriptions.rule_id = rules.rule_id AND descriptions.lang_code = ?s'
        . ' WHERE rules.company_id = ?i AND rules.status = ?s'
        . ' ORDER BY rules.position, rules.rule_id',
        'rule_id',
        $lang_code,
        $company_id,
        ObjectStatuses::ACTIVE
    );

    if ($rules) {
        $condition_rows = db_get_array(
            'SELECT * FROM ?:dv_product_feature_notice_conditions'
            . ' WHERE rule_id IN (?n) ORDER BY position, condition_id',
            array_keys($rules)
        );

        foreach ($condition_rows as $condition_row) {
            $condition_row['values'] = fn_dv_product_feature_notices_decode_values($condition_row['value']);
            $rules[(int) $condition_row['rule_id']]['conditions'][] = $condition_row;
        }
    }

    foreach ($rules as &$rule) {
        if (!isset($rule['conditions'])) {
            $rule['conditions'] = [];
        }
    }
    unset($rule);

    $rules = array_values($rules);
    Registry::set($cache_key, $rules);

    return $rules;
}

/**
 * Invalidates cached rule definitions after any mutation.
 *
 * @param int $company_id
 *
 * @return void
 */
function fn_dv_product_feature_notices_clear_rules_cache($company_id = 0)
{
    Registry::setChangedTables('dv_product_feature_notice_rules');
    Registry::setChangedTables('dv_product_feature_notice_descriptions');
    Registry::setChangedTables('dv_product_feature_notice_conditions');

    if (!$company_id) {
        return;
    }

    foreach (Languages::getAll() as $lang_code => $language) {
        Registry::del('dv_pfn_active_' . (int) $company_id . '_' . $lang_code);
    }
}

/**
 * Loads only rule-relevant final feature values for a product or variation.
 * Parent values are inherited when a variation has no assigned value of its own.
 *
 * @param array  $product
 * @param array  $feature_ids
 * @param int    $company_id
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_get_product_feature_values(
    array $product,
    array $feature_ids,
    $company_id,
    $lang_code = CART_LANGUAGE
) {
    $product_id = isset($product['product_id']) ? (int) $product['product_id'] : 0;
    $feature_ids = array_values(array_unique(array_filter(array_map('intval', $feature_ids))));
    if (!$product_id || !$feature_ids) {
        return [];
    }

    $category_ids = [];
    if (!empty($product['category_ids'])) {
        foreach ((array) $product['category_ids'] as $key => $value) {
            $category_id = is_array($value) ? (int) $key : (int) $value;
            if ($category_id) {
                $category_ids[] = $category_id;
            }
        }
        $category_ids = array_values(array_unique($category_ids));
    } elseif (!empty($product['main_category'])) {
        $category_ids = [(int) $product['main_category']];
    }

    $parent_product_id = !empty($product['parent_product_id'])
        ? (int) $product['parent_product_id']
        : 0;
    $parent_values = $parent_product_id
        ? fn_dv_product_feature_notices_load_product_feature_values(
            $parent_product_id,
            $feature_ids,
            $category_ids,
            $company_id,
            $lang_code
        )
        : [];
    $product_values = fn_dv_product_feature_notices_load_product_feature_values(
        $product_id,
        $feature_ids,
        $category_ids,
        $company_id,
        $lang_code
    );

    return fn_dv_product_feature_notices_merge_inherited_values($parent_values, $product_values);
}

/**
 * Loads feature values for one product through the installed CS-Cart feature API.
 *
 * @param int    $product_id
 * @param array  $feature_ids
 * @param array  $category_ids
 * @param int    $company_id
 * @param string $lang_code
 *
 * @return array
 */
function fn_dv_product_feature_notices_load_product_feature_values(
    $product_id,
    array $feature_ids,
    array $category_ids,
    $company_id,
    $lang_code
) {
    $params = [
        'product_id'                => (int) $product_id,
        'feature_id'                => $feature_ids,
        'category_ids'              => $category_ids,
        'company_id'                => [0, (int) $company_id],
        'statuses'                  => [ObjectStatuses::ACTIVE],
        'plain'                     => true,
        'exclude_group'             => true,
        'variants'                  => true,
        'variant_images'            => false,
        'variants_selected_only'    => true,
        'skip_variants_threshould'  => true,
    ];

    list($features) = fn_get_product_features($params, 0, $lang_code);
    $values = [];

    foreach ($features as $feature_id => $feature) {
        $feature_id = (int) $feature_id;
        if (!in_array($feature_id, $feature_ids, true)
            || $feature['feature_type'] === ProductFeatures::GROUP
        ) {
            continue;
        }

        $values[$feature_id] = fn_dv_product_feature_notices_normalize_feature($feature);
    }

    return $values;
}

/**
 * Converts a CS-Cart feature record to a stable matcher value.
 *
 * @param array $feature
 *
 * @return array
 */
function fn_dv_product_feature_notices_normalize_feature(array $feature)
{
    $variant_ids = [];
    if (!empty($feature['variants']) && is_array($feature['variants'])) {
        foreach ($feature['variants'] as $variant_key => $variant) {
            $variant_id = !empty($variant['variant_id']) ? (int) $variant['variant_id'] : (int) $variant_key;
            if ($variant_id) {
                $variant_ids[] = $variant_id;
            }
        }
    }
    if (!empty($feature['variant_id'])) {
        $variant_ids[] = (int) $feature['variant_id'];
    }
    $variant_ids = array_values(array_unique(array_filter($variant_ids)));

    $feature_type = isset($feature['feature_type']) ? (string) $feature['feature_type'] : '';
    $scalar = null;
    if ($feature_type === ProductFeatures::NUMBER_FIELD || $feature_type === ProductFeatures::DATE) {
        $scalar = array_key_exists('value_int', $feature) ? $feature['value_int'] : null;
    } elseif (!fn_dv_product_feature_notices_is_selectable_type($feature_type)) {
        $scalar = array_key_exists('value', $feature) ? $feature['value'] : null;
    }

    $assigned = $variant_ids
        || (array_key_exists('value', $feature) && $feature['value'] !== null)
        || (array_key_exists('value_int', $feature) && $feature['value_int'] !== null);

    return [
        'exists'      => true,
        'feature_id'  => isset($feature['feature_id']) ? (int) $feature['feature_id'] : 0,
        'type'        => $feature_type,
        'scalar'      => $scalar,
        'variant_ids' => $variant_ids,
        'assigned'    => (bool) $assigned,
    ];
}

/**
 * Merges parent and variation values without mutating catalog data.
 *
 * @param array $parent_values
 * @param array $variation_values
 *
 * @return array
 */
function fn_dv_product_feature_notices_merge_inherited_values(array $parent_values, array $variation_values)
{
    $result = $parent_values;
    foreach ($variation_values as $feature_id => $value) {
        if (!isset($result[$feature_id]) || !empty($value['assigned'])) {
            $result[$feature_id] = $value;
        }
    }

    return $result;
}

/**
 * Returns matched notices sorted by position and rule ID.
 *
 * @param array $rules
 * @param array $feature_values
 * @param int   $company_id
 *
 * @return array
 */
function fn_dv_product_feature_notices_match_rules(array $rules, array $feature_values, $company_id)
{
    $matched = [];
    foreach ($rules as $rule) {
        if (fn_dv_product_feature_notices_rule_matches($rule, $feature_values, $company_id)) {
            $matched[] = [
                'rule_id'  => (int) $rule['rule_id'],
                'position' => (int) $rule['position'],
                'title'    => isset($rule['title']) ? (string) $rule['title'] : '',
                'content'  => isset($rule['content']) ? (string) $rule['content'] : '',
            ];
        }
    }

    usort($matched, static function (array $left, array $right) {
        if ($left['position'] === $right['position']) {
            return $left['rule_id'] <=> $right['rule_id'];
        }
        return $left['position'] <=> $right['position'];
    });

    return $matched;
}

/**
 * Evaluates a complete rule.
 *
 * @param array $rule
 * @param array $feature_values
 * @param int   $company_id
 *
 * @return bool
 */
function fn_dv_product_feature_notices_rule_matches(array $rule, array $feature_values, $company_id)
{
    if (($rule['status'] ?? '') !== ObjectStatuses::ACTIVE
        || (int) ($rule['company_id'] ?? 0) !== (int) $company_id
        || empty($rule['conditions'])
        || fn_dv_product_feature_notices_is_content_empty($rule['content'] ?? '')
    ) {
        return false;
    }

    $is_any = ($rule['match_mode'] ?? 'all') === 'any';
    foreach ($rule['conditions'] as $condition_row) {
        $matches = fn_dv_product_feature_notices_condition_matches($condition_row, $feature_values);
        if ($is_any && $matches) {
            return true;
        }
        if (!$is_any && !$matches) {
            return false;
        }
    }

    return !$is_any;
}

/**
 * Evaluates one condition. Missing/deleted features always fail closed.
 *
 * @param array $condition_row
 * @param array $feature_values
 *
 * @return bool
 */
function fn_dv_product_feature_notices_condition_matches(array $condition_row, array $feature_values)
{
    $feature_id = (int) ($condition_row['feature_id'] ?? 0);
    if (!$feature_id || empty($feature_values[$feature_id]['exists'])) {
        return false;
    }

    $feature_value = $feature_values[$feature_id];
    $operator = (string) ($condition_row['operator'] ?? '');
    $values = isset($condition_row['values'])
        ? (array) $condition_row['values']
        : fn_dv_product_feature_notices_decode_values($condition_row['value'] ?? '');
    $is_filled = fn_dv_product_feature_notices_is_feature_filled($feature_value);

    if ($operator === 'is_filled') {
        return $is_filled;
    }
    if ($operator === 'is_empty') {
        return !$is_filled;
    }
    if (!in_array($operator, ['equals', 'any_of'], true) || !$values) {
        return false;
    }

    if (fn_dv_product_feature_notices_is_selectable_type($feature_value['type'])) {
        $actual = array_map('strval', (array) $feature_value['variant_ids']);
        $expected = array_map('strval', $values);
        return (bool) array_intersect($actual, $expected);
    }

    if ($feature_value['type'] === ProductFeatures::NUMBER_FIELD) {
        $actual_number = fn_dv_product_feature_notices_normalize_number($feature_value['scalar']);
        if ($actual_number === null) {
            return false;
        }
        foreach ($values as $value) {
            $expected_number = fn_dv_product_feature_notices_normalize_number($value);
            if ($expected_number !== null && abs($actual_number - $expected_number) < 0.0000001) {
                return true;
            }
        }
        return false;
    }

    $actual = fn_dv_product_feature_notices_normalize_string($feature_value['scalar']);
    foreach ($values as $value) {
        if ($actual === fn_dv_product_feature_notices_normalize_string($value)) {
            return true;
        }
    }

    return false;
}

/**
 * Tests whether an existing feature has a meaningful value. Numeric zero is filled.
 *
 * @param array $feature_value
 *
 * @return bool
 */
function fn_dv_product_feature_notices_is_feature_filled(array $feature_value)
{
    if (fn_dv_product_feature_notices_is_selectable_type($feature_value['type'] ?? '')) {
        return !empty($feature_value['variant_ids']);
    }

    if (($feature_value['type'] ?? '') === ProductFeatures::SINGLE_CHECKBOX) {
        return strtoupper(trim((string) ($feature_value['scalar'] ?? ''))) === 'Y';
    }

    $scalar = array_key_exists('scalar', $feature_value) ? $feature_value['scalar'] : null;
    if (($feature_value['type'] ?? '') === ProductFeatures::NUMBER_FIELD) {
        return fn_dv_product_feature_notices_normalize_number($scalar) !== null;
    }

    return $scalar !== null && trim((string) $scalar) !== '';
}

/**
 * @return array
 */
function fn_dv_product_feature_notices_get_operators()
{
    return [
        'is_filled' => 'dv_product_feature_notices.operator.is_filled',
        'is_empty'  => 'dv_product_feature_notices.operator.is_empty',
        'equals'    => 'dv_product_feature_notices.operator.equals',
        'any_of'    => 'dv_product_feature_notices.operator.any_of',
    ];
}

/**
 * @param string $feature_type
 *
 * @return bool
 */
function fn_dv_product_feature_notices_is_selectable_type($feature_type)
{
    return in_array($feature_type, ProductFeatures::getSelectableList(), true);
}

/**
 * @param mixed $value
 *
 * @return float|null
 */
function fn_dv_product_feature_notices_normalize_number($value)
{
    if ($value === null || is_array($value)) {
        return null;
    }

    $value = str_replace(["\xc2\xa0", ' '], '', trim((string) $value));
    $value = str_replace(',', '.', $value);
    if ($value === '' || !is_numeric($value)) {
        return null;
    }

    return (float) $value;
}

/**
 * @param mixed $value
 *
 * @return string
 */
function fn_dv_product_feature_notices_normalize_string($value)
{
    $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

/**
 * @param mixed $value
 *
 * @return array
 */
function fn_dv_product_feature_notices_split_values($value)
{
    if (is_array($value)) {
        return $value;
    }

    return preg_split('/(?:\r\n|\r|\n|\|)+/u', (string) $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
}

/**
 * @param array $values
 *
 * @return string
 */
function fn_dv_product_feature_notices_encode_values(array $values)
{
    return (string) json_encode(array_values($values), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/**
 * @param mixed $value
 *
 * @return array
 */
function fn_dv_product_feature_notices_decode_values($value)
{
    if (is_array($value)) {
        return array_values($value);
    }

    $decoded = json_decode((string) $value, true);
    if (!is_array($decoded)) {
        return [];
    }

    return array_values(array_filter(array_map('strval', $decoded), static function ($item) {
        return $item !== '';
    }));
}

/**
 * @param mixed $content
 *
 * @return bool
 */
function fn_dv_product_feature_notices_is_content_empty($content)
{
    $text = html_entity_decode(strip_tags((string) $content), ENT_QUOTES, 'UTF-8');
    $text = str_replace("\xc2\xa0", ' ', $text);
    return trim($text) === '';
}

/**
 * @param int $company_id
 *
 * @return bool
 */
function fn_dv_product_feature_notices_is_company_available($company_id)
{
    $company_id = (int) $company_id;
    if (!$company_id) {
        return false;
    }

    $runtime_company_id = (int) Registry::get('runtime.company_id');
    if ($runtime_company_id && $runtime_company_id !== $company_id) {
        return false;
    }

    return (bool) db_get_field(
        'SELECT company_id FROM ?:companies WHERE company_id = ?i AND status = ?s',
        $company_id,
        ObjectStatuses::ACTIVE
    );
}
