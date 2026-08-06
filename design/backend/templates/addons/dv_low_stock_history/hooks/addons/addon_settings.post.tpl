{if $smarty.request.addon === "cp_low_stock_categories"}
    <div id="content_cp_low_stock_categories_warehouses" class="settings cm-hide-save-button">
        {include file="addons/dv_low_stock_history/settings/warehouses.tpl"}
    </div>
    <div id="content_cp_low_stock_categories_history" class="settings cm-hide-save-button">
        {include file="addons/dv_low_stock_history/settings/history.tpl"}
    </div>
{/if}
