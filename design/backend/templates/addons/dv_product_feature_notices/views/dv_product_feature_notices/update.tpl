{$rule_id = $rule.rule_id|default:0}
{$allow_save = $rule|fn_allow_save_object:"dv_product_feature_notice_rules"}
{$hide_inputs = ""|fn_check_form_permissions}

{capture name="mainbox"}
<form action="{""|fn_url}"
      method="post"
      class="form-horizontal form-edit{if !$allow_save || $hide_inputs} cm-hide-inputs{/if}"
      name="dv_pfn_rule_form"
      id="dv_pfn_rule_form"
>
    <input type="hidden" name="security_hash" value="{$security_hash}" />
    <input type="hidden" name="rule_id" value="{$rule_id}" />
    <input type="hidden" id="dv_pfn_select_text" value="{__("select")}" />

    <div class="control-group">
        <label class="control-label cm-required" for="elm_dv_pfn_internal_name">
            {__("dv_product_feature_notices.internal_name")}
        </label>
        <div class="controls">
            <input type="text"
                   name="rule_data[internal_name]"
                   id="elm_dv_pfn_internal_name"
                   value="{$rule.internal_name}"
                   class="input-large"
            />
            <p class="muted description">{__("dv_product_feature_notices.internal_name_help")}</p>
        </div>
    </div>

    {if "ULTIMATE"|fn_allowed_for}
        {$force_company_selection = $is_new_rule && !$runtime.company_id}
        {$disable_company_picker = !$is_new_rule}
        {include file="views/companies/components/company_field.tpl"
            name="rule_data[company_id]"
            id="dv_pfn_company_id"
            selected=$rule.company_id
            required=true
            company_field_name=__("storefront")
            force_zero_company_id=$force_company_selection
            zero_company_id_name_lang_var="dv_product_feature_notices.select_storefront"
            disable_company_picker=$disable_company_picker
            tooltip=__("dv_product_feature_notices.storefront_help")
        }
    {/if}

    <div class="control-group">
        <label class="control-label" for="elm_dv_pfn_position">{__("position")}</label>
        <div class="controls">
            <input type="text"
                   name="rule_data[position]"
                   id="elm_dv_pfn_position"
                   value="{$rule.position|default:0}"
                   class="input-small"
            />
        </div>
    </div>

    <div class="control-group">
        <label class="control-label" for="elm_dv_pfn_match_mode">
            {__("dv_product_feature_notices.match_mode")}
        </label>
        <div class="controls">
            <select name="rule_data[match_mode]" id="elm_dv_pfn_match_mode">
                <option value="all"{if $rule.match_mode !== "any"} selected{/if}>
                    {__("dv_product_feature_notices.match_all")}
                </option>
                <option value="any"{if $rule.match_mode === "any"} selected{/if}>
                    {__("dv_product_feature_notices.match_any")}
                </option>
            </select>
        </div>
    </div>

    <div class="control-group">
        <label class="control-label" for="elm_dv_pfn_title">
            {__("dv_product_feature_notices.notice_title")}
        </label>
        <div class="controls">
            <input type="text"
                   name="rule_data[title]"
                   id="elm_dv_pfn_title"
                   value="{$rule.title}"
                   class="input-large"
            />
        </div>
    </div>

    <div class="control-group">
        <label class="control-label cm-required" for="elm_dv_pfn_content">
            {__("dv_product_feature_notices.notice_content")}
        </label>
        <div class="controls">
            <textarea name="rule_data[content]"
                      id="elm_dv_pfn_content"
                      cols="55"
                      rows="8"
                      class="cm-wysiwyg input-large"
            >{$rule.content}</textarea>
        </div>
    </div>

    {include file="common/subheader.tpl" title=__("dv_product_feature_notices.conditions") target="#dv_pfn_conditions_section"}
    <div id="dv_pfn_conditions_section" class="in collapse">
        <p class="muted">{__("dv_product_feature_notices.conditions_help")}</p>
        {include file="addons/dv_product_feature_notices/views/dv_product_feature_notices/components/conditions.tpl"}
    </div>

    {include file="common/select_status.tpl"
        input_name="rule_data[status]"
        id="elm_dv_pfn_status"
        obj_id=$rule_id
        obj=$rule
    }

    {script src="js/addons/dv_product_feature_notices/admin.js"}
</form>
{/capture}

{capture name="buttons"}
    {if $allow_save && !$hide_inputs}
        {include file="buttons/save_cancel.tpl"
            but_name="dispatch[dv_product_feature_notices.update]"
            but_role="submit-link"
            but_target_form="dv_pfn_rule_form"
            save=$rule_id
        }
    {/if}
{/capture}

{include file="common/mainbox.tpl"
    title=($rule_id) ? $rule.internal_name : __("dv_product_feature_notices.new_rule")
    content=$smarty.capture.mainbox
    buttons=$smarty.capture.buttons
    select_languages=true
}
