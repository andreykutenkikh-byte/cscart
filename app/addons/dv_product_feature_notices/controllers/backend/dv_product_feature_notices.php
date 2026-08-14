<?php

use Tygh\Enum\ObjectStatuses;
use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    fn_trusted_vars('rule_data.content');

    if ($mode === 'update') {
        $rule_id = isset($_REQUEST['rule_id']) ? (int) $_REQUEST['rule_id'] : 0;
        $errors = [];
        $saved_rule_id = fn_dv_product_feature_notices_update_rule(
            isset($_REQUEST['rule_data']) && is_array($_REQUEST['rule_data']) ? $_REQUEST['rule_data'] : [],
            $rule_id,
            DESCR_SL,
            $errors
        );

        if ($saved_rule_id) {
            fn_set_notification('N', __('notice'), __('dv_product_feature_notices.saved'));
            return [
                CONTROLLER_STATUS_OK,
                'dv_product_feature_notices.update?rule_id=' . $saved_rule_id,
            ];
        }

        foreach (array_unique($errors) as $error) {
            fn_set_notification('E', __('error'), $error);
        }

        $redirect = $rule_id
            ? 'dv_product_feature_notices.update?rule_id=' . $rule_id
            : 'dv_product_feature_notices.add';
        return [CONTROLLER_STATUS_OK, $redirect];
    }

    if ($mode === 'delete') {
        $rule_id = isset($_REQUEST['rule_id']) ? (int) $_REQUEST['rule_id'] : 0;
        if (fn_dv_product_feature_notices_delete_rule($rule_id)) {
            fn_set_notification('N', __('notice'), __('dv_product_feature_notices.deleted'));
        } else {
            fn_set_notification('E', __('error'), __('dv_product_feature_notices.delete_failed'));
        }

        return [CONTROLLER_STATUS_OK, 'dv_product_feature_notices.manage'];
    }

    if ($mode === 'm_delete') {
        foreach ((array) ($_REQUEST['rule_ids'] ?? []) as $rule_id) {
            fn_dv_product_feature_notices_delete_rule((int) $rule_id);
        }

        return [CONTROLLER_STATUS_OK, 'dv_product_feature_notices.manage'];
    }

    if ($mode === 'm_update') {
        foreach ((array) ($_REQUEST['rule_positions'] ?? []) as $rule_id => $position) {
            $rule_id = (int) $rule_id;
            if (!$rule_id || !fn_check_company_id('dv_product_feature_notice_rules', 'rule_id', $rule_id)) {
                continue;
            }
            db_query(
                'UPDATE ?:dv_product_feature_notice_rules'
                . ' SET position = ?i, updated_timestamp = ?i WHERE rule_id = ?i',
                max(0, (int) $position),
                TIME,
                $rule_id
            );
        }
        fn_dv_product_feature_notices_clear_rules_cache();
        fn_set_notification('N', __('notice'), __('dv_product_feature_notices.positions_saved'));

        return [CONTROLLER_STATUS_OK, 'dv_product_feature_notices.manage'];
    }

    if ($mode === 'update_status') {
        $rule_id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
        $status = isset($_REQUEST['status']) ? (string) $_REQUEST['status'] : ObjectStatuses::DISABLED;
        $error = '';

        if (!fn_dv_product_feature_notices_update_status($rule_id, $status, DESCR_SL, $error)) {
            fn_set_notification('E', __('error'), $error);
        }

        if (defined('AJAX_REQUEST')) {
            Tygh::$app['ajax']->assign(
                'force_redirection',
                fn_url('dv_product_feature_notices.manage')
            );
            Tygh::$app['ajax']->assign('non_ajax_notifications', true);
            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        return [CONTROLLER_STATUS_OK, 'dv_product_feature_notices.manage'];
    }
}

if ($mode === 'manage') {
    list($rules, $search) = fn_dv_product_feature_notices_get_rules(
        $_REQUEST,
        Registry::get('settings.Appearance.admin_elements_per_page'),
        DESCR_SL
    );
    Tygh::$app['view']->assign([
        'rules'  => $rules,
        'search' => $search,
    ]);
} elseif ($mode === 'update' || $mode === 'add') {
    $rule_id = isset($_REQUEST['rule_id']) ? (int) $_REQUEST['rule_id'] : 0;
    $rule = $rule_id
        ? fn_dv_product_feature_notices_get_rule($rule_id, DESCR_SL)
        : [
            'rule_id'      => 0,
            'company_id'   => (int) Registry::get('runtime.company_id'),
            'internal_name'=> '',
            'status'       => ObjectStatuses::DISABLED,
            'match_mode'   => 'all',
            'position'     => 0,
            'title'        => '',
            'content'      => '',
            'conditions'   => [],
        ];

    if ($rule_id && !$rule) {
        return [CONTROLLER_STATUS_NO_PAGE];
    }

    $company_id = (int) $rule['company_id'];
    $features = $company_id
        ? fn_dv_product_feature_notices_get_feature_definitions($company_id, [], DESCR_SL)
        : [];
    $condition_feature_ids = array_values(array_unique(array_filter(array_map(
        'intval',
        array_column($rule['conditions'], 'feature_id')
    ))));
    $condition_feature_ids = array_values(array_intersect(
        $condition_feature_ids,
        array_map('intval', array_keys($features))
    ));
    $feature_variants = fn_dv_product_feature_notices_get_feature_variants(
        $condition_feature_ids,
        DESCR_SL
    );

    Tygh::$app['view']->assign([
        'rule'             => $rule,
        'features'         => $features,
        'feature_variants' => $feature_variants,
        'operators'        => fn_dv_product_feature_notices_get_operators(),
        'is_new_rule'      => !$rule_id,
    ]);
} elseif ($mode === 'features') {
    $company_id = isset($_REQUEST['company_id']) ? (int) $_REQUEST['company_id'] : 0;
    $features = [];
    if (fn_dv_product_feature_notices_is_company_available($company_id)) {
        foreach (fn_dv_product_feature_notices_get_feature_definitions(
            $company_id,
            [],
            DESCR_SL
        ) as $feature) {
            $features[] = [
                'feature_id'   => (int) $feature['feature_id'],
                'name'         => $feature['name'],
                'feature_type' => $feature['feature_type'],
                'selectable'   => (bool) $feature['selectable'],
                'numeric'      => (bool) $feature['numeric'],
            ];
        }
    }

    if (defined('AJAX_REQUEST')) {
        Tygh::$app['ajax']->assign('dv_pfn_features', $features);
        return [CONTROLLER_STATUS_NO_CONTENT];
    }

    return [CONTROLLER_STATUS_NO_PAGE];
} elseif ($mode === 'feature_variants') {
    $company_id = isset($_REQUEST['company_id']) ? (int) $_REQUEST['company_id'] : 0;
    $feature_id = isset($_REQUEST['feature_id']) ? (int) $_REQUEST['feature_id'] : 0;
    $variants = [];

    if (fn_dv_product_feature_notices_is_company_available($company_id)) {
        $features = fn_dv_product_feature_notices_get_feature_definitions(
            $company_id,
            [$feature_id],
            DESCR_SL
        );
        if (isset($features[$feature_id]) && $features[$feature_id]['selectable']) {
            $variant_groups = fn_dv_product_feature_notices_get_feature_variants([$feature_id], DESCR_SL);
            $variants = array_values($variant_groups[$feature_id] ?? []);
        }
    }

    if (defined('AJAX_REQUEST')) {
        Tygh::$app['ajax']->assign('dv_pfn_feature_variants', $variants);
        return [CONTROLLER_STATUS_NO_CONTENT];
    }

    return [CONTROLLER_STATUS_NO_PAGE];
}
