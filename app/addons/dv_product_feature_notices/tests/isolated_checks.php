<?php

namespace Tygh\Enum {
    class ObjectStatuses
    {
        const ACTIVE = 'A';
        const DISABLED = 'D';
    }

    class ProductFeatures
    {
        const GROUP = 'G';
        const SINGLE_CHECKBOX = 'C';
        const MULTIPLE_CHECKBOX = 'M';
        const TEXT_SELECTBOX = 'S';
        const NUMBER_SELECTBOX = 'N';
        const EXTENDED = 'E';
        const TEXT_FIELD = 'T';
        const NUMBER_FIELD = 'O';
        const DATE = 'D';

        public static function getSelectableList()
        {
            return [self::TEXT_SELECTBOX, self::MULTIPLE_CHECKBOX, self::NUMBER_SELECTBOX, self::EXTENDED];
        }
    }
}

namespace Tygh\Languages {
    class Languages
    {
    }
}

namespace Tygh {
    class Registry
    {
    }
}

namespace {
    define('BOOTSTRAP', true);
    require dirname(__DIR__) . '/func.php';

    $tests = 0;

    function dv_pfn_assert($condition, $message)
    {
        global $tests;
        $tests++;
        if (!$condition) {
            fwrite(STDERR, "FAIL: {$message}\n");
            exit(1);
        }
    }

    function dv_pfn_feature($type, $scalar = null, array $variant_ids = [], $assigned = true)
    {
        return [
            'exists'      => true,
            'feature_id'  => 1,
            'type'        => $type,
            'scalar'      => $scalar,
            'variant_ids' => $variant_ids,
            'assigned'    => $assigned,
        ];
    }

    function dv_pfn_condition($feature_id, $operator, array $values = [])
    {
        return [
            'feature_id' => $feature_id,
            'operator'   => $operator,
            'values'     => $values,
        ];
    }

    function dv_pfn_rule(array $conditions, $match_mode = 'all', $status = 'A', $company_id = 15, $position = 0, $rule_id = 1)
    {
        return [
            'rule_id'    => $rule_id,
            'company_id' => $company_id,
            'status'     => $status,
            'match_mode' => $match_mode,
            'position'   => $position,
            'title'      => '',
            'content'    => '<p>Notice</p>',
            'conditions' => $conditions,
        ];
    }

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'is_filled'),
            [1 => dv_pfn_feature('T', '  text  ')]
        ),
        'is_filled must match non-empty text'
    );

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'is_filled'),
            [1 => dv_pfn_feature('O', 0)]
        ),
        'numeric zero must be treated as filled'
    );

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'is_empty'),
            [1 => dv_pfn_feature('T', '   ')]
        ),
        'is_empty must match whitespace-only text'
    );

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'equals', ['42']),
            [1 => dv_pfn_feature('S', null, [42])]
        ),
        'selectable feature equality must use variant ID'
    );

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'equals', ['2,50']),
            [1 => dv_pfn_feature('O', '2.5')]
        ),
        'numeric equality must normalize comma and dot separators'
    );

    dv_pfn_assert(
        fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(1, 'any_of', ['17', '18']),
            [1 => dv_pfn_feature('M', null, [11, 18])]
        ),
        'any_of must match at least one selected variant ID'
    );

    $feature_values = [
        1 => dv_pfn_feature('T', 'yes'),
        2 => dv_pfn_feature('O', 0),
    ];
    $all_rule = dv_pfn_rule([
        dv_pfn_condition(1, 'equals', ['yes']),
        dv_pfn_condition(2, 'is_filled'),
    ]);
    dv_pfn_assert(
        fn_dv_product_feature_notices_rule_matches($all_rule, $feature_values, 15),
        'all mode must require every condition and match when all are true'
    );

    $any_rule = dv_pfn_rule([
        dv_pfn_condition(1, 'equals', ['no']),
        dv_pfn_condition(2, 'is_filled'),
    ], 'any');
    dv_pfn_assert(
        fn_dv_product_feature_notices_rule_matches($any_rule, $feature_values, 15),
        'any mode must match when at least one condition is true'
    );

    dv_pfn_assert(
        !fn_dv_product_feature_notices_rule_matches(dv_pfn_rule([]), $feature_values, 15),
        'a rule without conditions must never match'
    );

    dv_pfn_assert(
        !fn_dv_product_feature_notices_rule_matches(
            dv_pfn_rule([dv_pfn_condition(1, 'is_filled')], 'all', 'D'),
            $feature_values,
            15
        ),
        'a disabled rule must not match'
    );

    dv_pfn_assert(
        !fn_dv_product_feature_notices_rule_matches(
            dv_pfn_rule([dv_pfn_condition(1, 'is_filled')], 'all', 'A', 19),
            $feature_values,
            15
        ),
        'a rule owned by another storefront must not match'
    );

    dv_pfn_assert(
        !fn_dv_product_feature_notices_condition_matches(
            dv_pfn_condition(999, 'is_empty'),
            $feature_values
        ),
        'a deleted or inaccessible feature must fail closed, including is_empty'
    );

    $sorted = fn_dv_product_feature_notices_match_rules([
        dv_pfn_rule([dv_pfn_condition(1, 'is_filled')], 'all', 'A', 15, 20, 5),
        dv_pfn_rule([dv_pfn_condition(1, 'is_filled')], 'all', 'A', 15, 10, 9),
        dv_pfn_rule([dv_pfn_condition(1, 'is_filled')], 'all', 'A', 15, 10, 3),
    ], $feature_values, 15);
    dv_pfn_assert(
        array_column($sorted, 'rule_id') === [3, 9, 5],
        'matched rules must be sorted by position and then rule ID'
    );

    $parent_values = [
        10 => dv_pfn_feature('T', 'inherited', [], true),
        20 => dv_pfn_feature('S', null, [100], true),
    ];
    $variation_values = [
        10 => dv_pfn_feature('T', null, [], false),
        20 => dv_pfn_feature('S', null, [200], true),
        30 => dv_pfn_feature('O', 0, [], true),
    ];
    $merged = fn_dv_product_feature_notices_merge_inherited_values($parent_values, $variation_values);
    dv_pfn_assert(
        $merged[10]['scalar'] === 'inherited'
        && $merged[20]['variant_ids'] === [200]
        && $merged[30]['scalar'] === 0,
        'variation values must inherit missing parent values and override explicitly assigned values'
    );

    $template_path = dirname(__DIR__, 4)
        . '/design/themes/abt__youpitheme/templates/addons/dv_product_feature_notices/hooks/products/product_images.post.tpl';
    $template = file_get_contents($template_path);
    dv_pfn_assert(
        strpos($template, '{if $dv_product_feature_notices}') !== false
        && strpos($template, '{if $dv_product_feature_notices}') < strpos($template, 'class="dv-pfn-notices"'),
        'frontend wrapper must be guarded by a non-empty notices check'
    );

    $addon_xml = simplexml_load_file(dirname(__DIR__) . '/addon.xml');
    dv_pfn_assert(
        $addon_xml !== false && (string) $addon_xml->id === 'dv_product_feature_notices',
        'addon.xml must be valid XML with the expected add-on ID'
    );

    echo "OK: {$tests} isolated checks passed.\n";
}
