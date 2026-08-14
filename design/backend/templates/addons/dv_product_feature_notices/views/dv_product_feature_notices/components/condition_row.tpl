{$feature = $features[$condition.feature_id]|default:[]}
{$feature_type = $feature.feature_type|default:$condition.feature_type}
{$is_selectable = $feature.selectable|default:false}
{$operator = $condition.operator|default:"is_filled"}
{$variants = $feature_variants[$condition.feature_id]|default:[]}

<tr>
    <td data-th="{__("dv_product_feature_notices.feature")}">
        <input type="hidden"
               name="rule_data[conditions][{$condition_key}][condition_id]"
               value="{$condition.condition_id}"
        />
        <select name="rule_data[conditions][{$condition_key}][feature_id]"
                class="input-large js-dv-pfn-feature"
                id="dv_pfn_feature_{$condition_key}"
                {if !$features}disabled{/if}
        >
            <option value="">{__("select")}</option>
            {if $condition.feature_missing}
                <option value="{$condition.feature_id}" data-feature-type="" data-selectable="0" selected>
                    {__("dv_product_feature_notices.deleted_feature_option", ["[id]" => $condition.feature_id])}
                </option>
            {/if}
            {foreach $features as $feature_option}
                <option value="{$feature_option.feature_id}"
                        data-feature-type="{$feature_option.feature_type}"
                        data-selectable="{if $feature_option.selectable}1{else}0{/if}"
                        {if $condition.feature_id == $feature_option.feature_id}selected{/if}
                >{$feature_option.name} [#{$feature_option.feature_id}]</option>
            {/foreach}
        </select>
        {if $condition.feature_missing}
            <div class="text-error dv-pfn-condition-warning">
                {__("dv_product_feature_notices.feature_unavailable", ["[id]" => $condition.feature_id])}
            </div>
        {elseif $condition.variant_missing}
            <div class="text-error dv-pfn-condition-warning">
                {__("dv_product_feature_notices.variant_unavailable")}
            </div>
        {/if}
    </td>
    <td data-th="{__("dv_product_feature_notices.operator")}">
        <select name="rule_data[conditions][{$condition_key}][operator]"
                class="input-medium js-dv-pfn-operator"
        >
            {foreach $operators as $operator_id => $operator_lang_var}
                <option value="{$operator_id}"{if $operator === $operator_id} selected{/if}>
                    {__($operator_lang_var)}
                </option>
            {/foreach}
        </select>
    </td>
    <td data-th="{__("value")}" class="dv-pfn-condition-value">
        <div class="js-dv-pfn-value js-dv-pfn-value-text{if $is_selectable || $operator !== "equals"} hidden{/if}">
            <input type="text"
                   name="rule_data[conditions][{$condition_key}][value_text]"
                   value="{$condition.value_text}"
                   class="input-medium"
            />
        </div>
        <div class="js-dv-pfn-value js-dv-pfn-value-list{if $is_selectable || $operator !== "any_of"} hidden{/if}">
            <textarea name="rule_data[conditions][{$condition_key}][value_list]"
                      rows="3"
                      class="input-medium"
                      placeholder="{__("dv_product_feature_notices.one_value_per_line")}"
            >{$condition.value_list}</textarea>
        </div>
        <div class="js-dv-pfn-value js-dv-pfn-value-variant{if !$is_selectable || $operator !== "equals"} hidden{/if}">
            <select name="rule_data[conditions][{$condition_key}][value_variant]"
                    class="input-medium js-dv-pfn-variant-single"
            >
                <option value="">{__("select")}</option>
                {foreach $variants as $variant}
                    <option value="{$variant.variant_id}"{if $condition.value_variant == $variant.variant_id} selected{/if}>
                        {$variant.variant}
                    </option>
                {/foreach}
                {if $condition.variant_missing && $condition.value_variant}
                    <option value="{$condition.value_variant}" selected>
                        {__("dv_product_feature_notices.deleted_variant_option", ["[id]" => $condition.value_variant])}
                    </option>
                {/if}
            </select>
        </div>
        <div class="js-dv-pfn-value js-dv-pfn-value-variants{if !$is_selectable || $operator !== "any_of"} hidden{/if}">
            <select name="rule_data[conditions][{$condition_key}][value_variants][]"
                    class="input-large cm-select2 js-dv-pfn-variant-multiple"
                    multiple
            >
                {foreach $variants as $variant}
                    <option value="{$variant.variant_id}"{if $variant.variant_id|in_array:$condition.value_variants} selected{/if}>
                        {$variant.variant}
                    </option>
                {/foreach}
                {if $condition.variant_missing}
                    {foreach $condition.value_variants as $missing_variant_id}
                        {if !$variants[$missing_variant_id]}
                            <option value="{$missing_variant_id}" selected>
                                {__("dv_product_feature_notices.deleted_variant_option", ["[id]" => $missing_variant_id])}
                            </option>
                        {/if}
                    {/foreach}
                {/if}
            </select>
        </div>
        <span class="muted js-dv-pfn-value-empty{if $operator !== "is_filled" && $operator !== "is_empty"} hidden{/if}">
            {__("dv_product_feature_notices.value_not_required")}
        </span>
    </td>
    <td data-th="{__("position_short")}">
        <input type="text"
               name="rule_data[conditions][{$condition_key}][position]"
               value="{$condition.position|default:0}"
               class="input-micro"
        />
    </td>
    <td class="right nowrap">
        {if $is_add_row}
            {include file="buttons/multiple_buttons.tpl" item_id="add_dv_pfn_condition"}
        {else}
            {include file="buttons/clone_delete.tpl" microformats="cm-delete-row" no_confirm=true}
        {/if}
    </td>
</tr>
