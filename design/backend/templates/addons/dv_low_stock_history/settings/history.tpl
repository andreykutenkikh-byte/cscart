{include file="common/pagination.tpl"
    search=$dv_low_stock_history_search
    save_current_page=true
    save_current_url=true
    div_id="dv_low_stock_history_pagination"
}

<div class="table-responsive-wrapper">
    <table class="table table-middle table-responsive">
        <thead>
            <tr>
                <th width="42%">{__("dv_low_stock_history.product")}</th>
                <th width="14%">{__("dv_low_stock_history.amount")}</th>
                <th width="14%">{__("dv_low_stock_history.pieces_per_m2")}</th>
                <th width="14%">{__("dv_low_stock_history.square_meters")}</th>
                <th width="16%">{__("dv_low_stock_history.sent_at")}</th>
            </tr>
        </thead>
        <tbody>
            {foreach $dv_low_stock_history as $history_item}
                <tr>
                    <td data-th="{__("dv_low_stock_history.product")}">
                        {if $history_item.product_id}
                            <a href="{"products.update?product_id=`$history_item.product_id`"|fn_url}">
                                {$history_item.product_name|default:"—"}
                            </a>
                        {else}
                            {$history_item.product_name|default:"—"}
                        {/if}
                        {if $history_item.product_code}
                            <div class="muted">{__("sku")}: {$history_item.product_code}</div>
                        {/if}
                    </td>
                    <td data-th="{__("dv_low_stock_history.amount")}">
                        {$history_item.amount_formatted|default:"—"}
                    </td>
                    <td data-th="{__("dv_low_stock_history.pieces_per_m2")}">
                        {$history_item.pieces_per_m2_display|default:"—"}
                    </td>
                    <td data-th="{__("dv_low_stock_history.square_meters")}">
                        {if $history_item.square_meters_display !== null}
                            {$history_item.square_meters_display} {__("dv_low_stock_history.m2")}
                        {else}
                            —
                        {/if}
                    </td>
                    <td data-th="{__("dv_low_stock_history.sent_at")}" class="nowrap">
                        {$history_item.timestamp|date_format:"`$settings.Appearance.date_format`, `$settings.Appearance.time_format`"}
                    </td>
                </tr>
            {foreachelse}
                <tr class="no-items">
                    <td colspan="5"><p class="no-items">{__("dv_low_stock_history.no_items")}</p></td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</div>

{include file="common/pagination.tpl"
    search=$dv_low_stock_history_search
    div_id="dv_low_stock_history_pagination"
}

<p class="muted">
    {__("dv_low_stock_history.note", [
        "[date]" => $dv_low_stock_history_search.history_started_at|date_format:"`$settings.Appearance.date_format`, `$settings.Appearance.time_format`"
    ])}
</p>
