(function (_, $) {
    'use strict';

    var selectors = {
        company: '#dv_pfn_company_id',
        rows: '.dv-pfn-condition-row',
        feature: '.js-dv-pfn-feature',
        operator: '.js-dv-pfn-operator'
    };

    function getCompanyId() {
        return parseInt($(selectors.company).val(), 10) || 0;
    }

    function getSelectText() {
        return $('#dv_pfn_select_text').val() || '';
    }

    function isSelectable($feature) {
        return String($feature.find('option:selected').data('selectable')) === '1';
    }

    function syncRow($row) {
        var $feature = $row.find(selectors.feature);
        var operator = $row.find(selectors.operator).val();
        var selectable = isSelectable($feature);
        var needsValue = operator === 'equals' || operator === 'any_of';

        $row.find('.js-dv-pfn-value').addClass('hidden');
        $row.find('.js-dv-pfn-value-empty').toggleClass('hidden', needsValue);

        if (!needsValue) {
            return;
        }

        if (selectable) {
            $row.find(operator === 'any_of'
                ? '.js-dv-pfn-value-variants'
                : '.js-dv-pfn-value-variant').removeClass('hidden');
        } else {
            $row.find(operator === 'any_of'
                ? '.js-dv-pfn-value-list'
                : '.js-dv-pfn-value-text').removeClass('hidden');
        }
    }

    function clearVariantControls($row) {
        var $single = $row.find('.js-dv-pfn-variant-single');
        var $multiple = $row.find('.js-dv-pfn-variant-multiple');

        $single.empty().append($('<option>', { value: '', text: getSelectText() }));
        $multiple.empty().trigger('change');
    }

    function populateVariants($row, variants) {
        var $single = $row.find('.js-dv-pfn-variant-single');
        var $multiple = $row.find('.js-dv-pfn-variant-multiple');

        clearVariantControls($row);
        $.each(variants || [], function (index, variant) {
            var value = String(variant.variant_id);
            var text = variant.variant || ('#' + value);
            $single.append($('<option>', { value: value, text: text }));
            $multiple.append($('<option>', { value: value, text: text }));
        });
        $multiple.trigger('change');
    }

    function loadVariants($row) {
        var companyId = getCompanyId();
        var featureId = parseInt($row.find(selectors.feature).val(), 10) || 0;

        clearVariantControls($row);
        if (!companyId || !featureId || !isSelectable($row.find(selectors.feature))) {
            return;
        }

        $.ceAjax('request', fn_url(
            'dv_product_feature_notices.feature_variants?company_id=' + companyId
            + '&feature_id=' + featureId
        ), {
            hidden: true,
            callback: function (data) {
                populateVariants($row, data.dv_pfn_feature_variants || []);
            }
        });
    }

    function populateFeatures(features) {
        $(selectors.feature).each(function () {
            var $select = $(this);
            $select.empty().append($('<option>', { value: '', text: getSelectText() }));
            $.each(features || [], function (index, feature) {
                $select.append($('<option>', {
                    value: String(feature.feature_id),
                    text: feature.name + ' [#' + feature.feature_id + ']'
                }).attr({
                    'data-feature-type': feature.feature_type,
                    'data-selectable': feature.selectable ? '1' : '0'
                }));
            });
            $select.prop('disabled', false).val('');
            syncRow($select.closest(selectors.rows));
        });
    }

    function loadFeatures() {
        var companyId = getCompanyId();
        if (!companyId) {
            populateFeatures([]);
            $(selectors.feature).prop('disabled', true);
            return;
        }

        $.ceAjax('request', fn_url(
            'dv_product_feature_notices.features?company_id=' + companyId
        ), {
            hidden: true,
            callback: function (data) {
                populateFeatures(data.dv_pfn_features || []);
            }
        });
    }

    $(document).on('change', selectors.feature, function () {
        var $row = $(this).closest(selectors.rows);
        $row.find('.js-dv-pfn-value input, .js-dv-pfn-value textarea').val('');
        syncRow($row);
        loadVariants($row);
    });

    $(document).on('change', selectors.operator, function () {
        syncRow($(this).closest(selectors.rows));
    });

    $(document).on('change', selectors.company, loadFeatures);

    $(document).on('click', '#on_add_dv_pfn_condition, #clone_add_dv_pfn_condition', function () {
        window.setTimeout(function () {
            $(selectors.rows).each(function () {
                syncRow($(this));
            });
        }, 0);
    });

    $.ceEvent('on', 'ce.commoninit', function (context) {
        $(selectors.rows, context).addBack(selectors.rows).each(function () {
            syncRow($(this));
        });
    });
}(Tygh, Tygh.$));
