<div class="table-responsive-wrapper">
    <table class="table table-middle table-responsive dv-pfn-conditions" id="dv_pfn_conditions">
        <thead>
            <tr>
                <th>{__("dv_product_feature_notices.feature")}</th>
                <th width="20%">{__("dv_product_feature_notices.operator")}</th>
                <th width="35%">{__("value")}</th>
                <th width="8%">{__("position_short")}</th>
                <th width="8%">&nbsp;</th>
            </tr>
        </thead>

        {foreach $rule.conditions as $condition key="condition_key"}
            <tbody class="cm-row-item dv-pfn-condition-row">
                {include file="addons/dv_product_feature_notices/views/dv_product_feature_notices/components/condition_row.tpl"
                    condition=$condition
                    condition_key=$condition_key
                    is_add_row=false
                }
            </tbody>
        {/foreach}

        {math equation="x + 1" x=$condition_key|default:-1 assign="new_condition_key"}
        <tbody id="box_add_dv_pfn_condition" class="dv-pfn-condition-row">
            {include file="addons/dv_product_feature_notices/views/dv_product_feature_notices/components/condition_row.tpl"
                condition=[]
                condition_key=$new_condition_key
                is_add_row=true
            }
        </tbody>
    </table>
</div>
