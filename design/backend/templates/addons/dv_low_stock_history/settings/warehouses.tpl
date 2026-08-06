<form action="{""|fn_url}" method="post" name="dv_low_stock_warehouses_form" class="form-edit form-horizontal">
    <input type="hidden" name="security_hash" value="{""|fn_generate_security_hash}" />

    <div class="well">
        {__("dv_low_stock_history.warehouses_note")}
    </div>

    {if $runtime.company_id}
        <div class="control-group">
            <label class="control-label">{__("dv_low_stock_history.monitored_warehouses")}:</label>
            <div class="controls">
                {foreach $dv_low_stock_warehouses as $warehouse}
                    <label class="checkbox">
                        <input
                            type="checkbox"
                            name="dv_low_stock_warehouse_ids[]"
                            value="{$warehouse.store_location_id}"
                            {if $warehouse.store_location_id|in_array:$dv_low_stock_warehouse_ids}checked="checked"{/if}
                        />
                        {$warehouse.name}
                    </label>
                {foreachelse}
                    <p class="muted">{__("dv_low_stock_history.no_active_warehouses")}</p>
                {/foreach}
            </div>
        </div>

        <div class="buttons-container">
            {include file="buttons/save.tpl"
                but_name="dispatch[dv_low_stock_history.update_warehouses]"
                but_role="submit-link"
                but_target_form="dv_low_stock_warehouses_form"
            }
        </div>
    {else}
        <p>{__("dv_low_stock_history.select_storefront")}</p>
    {/if}
</form>
