{$can_manage = fn_check_permissions("dv_product_feature_notices", "update", "admin", "POST")}

{capture name="mainbox"}
<form action="{""|fn_url}" method="post" name="dv_pfn_rules_form" id="dv_pfn_rules_form">
    <input type="hidden" name="security_hash" value="{$security_hash}" />

    {if $rules}
        <div class="table-responsive-wrapper longtap-selection">
            <table class="table table-middle table-responsive">
                <thead>
                    <tr>
                        <th width="1%" class="left mobile-hide">
                            {include file="common/check_items.tpl" is_check_disabled=!$can_manage}
                        </th>
                        <th width="8%">{__("position_short")}</th>
                        <th>{__("dv_product_feature_notices.internal_name")}</th>
                        <th>{__("storefront")}</th>
                        <th width="12%">{__("dv_product_feature_notices.conditions")}</th>
                        <th width="12%">{__("dv_product_feature_notices.match_mode")}</th>
                        <th width="8%">&nbsp;</th>
                        <th width="10%" class="right">{__("status")}</th>
                    </tr>
                </thead>
                <tbody>
                {foreach $rules as $rule}
                    <tr class="cm-row-status-{$rule.status|lower}">
                        <td class="left mobile-hide">
                            <input type="checkbox"
                                   name="rule_ids[]"
                                   value="{$rule.rule_id}"
                                   class="cm-item"
                                   {if !$can_manage}disabled{/if}
                            />
                        </td>
                        <td data-th="{__("position_short")}">
                            {if $can_manage}
                                <input type="text"
                                       name="rule_positions[{$rule.rule_id}]"
                                       value="{$rule.position}"
                                       class="input-micro input-hidden"
                                />
                            {else}
                                {$rule.position}
                            {/if}
                        </td>
                        <td data-th="{__("dv_product_feature_notices.internal_name")}">
                            <a class="row-status" href="{"dv_product_feature_notices.update?rule_id=`$rule.rule_id`"|fn_url}">
                                {$rule.internal_name}
                            </a>
                            {if $rule.title}
                                <div class="muted">{$rule.title}</div>
                            {/if}
                        </td>
                        <td data-th="{__("storefront")}">{$rule.company}</td>
                        <td data-th="{__("dv_product_feature_notices.conditions")}">{$rule.conditions_count}</td>
                        <td data-th="{__("dv_product_feature_notices.match_mode")}">
                            {if $rule.match_mode === "any"}
                                {__("dv_product_feature_notices.match_any")}
                            {else}
                                {__("dv_product_feature_notices.match_all")}
                            {/if}
                        </td>
                        <td class="nowrap">
                            <div class="hidden-tools">
                                {capture name="tools_list"}
                                    <li>{btn type="list" text=__("edit") href="dv_product_feature_notices.update?rule_id=`$rule.rule_id`"}</li>
                                    {if $can_manage}
                                        <li>{btn type="list" text=__("delete") class="cm-confirm cm-post" href="dv_product_feature_notices.delete?rule_id=`$rule.rule_id`"}</li>
                                    {/if}
                                {/capture}
                                {dropdown content=$smarty.capture.tools_list}
                            </div>
                        </td>
                        <td class="right" data-th="{__("status")}">
                            {include file="common/select_popup.tpl"
                                id=$rule.rule_id
                                status=$rule.status
                                object_id_name="rule_id"
                                table="dv_product_feature_notice_rules"
                                update_controller="dv_product_feature_notices"
                                st_return_url=$config.current_url
                                popup_additional_class="dropleft"
                            }
                        </td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
    {else}
        <p class="no-items">{__("no_data")}</p>
    {/if}

    {capture name="buttons"}
        {if $rules && $can_manage}
            <span class="mobile-hide shift-right">
                {capture name="tools_list"}
                    <li>{btn type="delete_selected" dispatch="dispatch[dv_product_feature_notices.m_delete]" form="dv_pfn_rules_form"}</li>
                {/capture}
                {dropdown content=$smarty.capture.tools_list}
            </span>
            {include file="buttons/save.tpl"
                but_name="dispatch[dv_product_feature_notices.m_update]"
                but_role="submit-link"
                but_target_form="dv_pfn_rules_form"
            }
        {/if}
    {/capture}

    {capture name="adv_buttons"}
        {if $can_manage}
            {include file="buttons/add_new_item.tpl" href="dv_product_feature_notices.add" title=__("dv_product_feature_notices.new_rule")}
        {/if}
    {/capture}

</form>
{/capture}

{include file="common/mainbox.tpl"
    title=__("dv_product_feature_notices.menu_title")
    content=$smarty.capture.mainbox
    buttons=$smarty.capture.buttons
    adv_buttons=$smarty.capture.adv_buttons
    select_languages=true
}
