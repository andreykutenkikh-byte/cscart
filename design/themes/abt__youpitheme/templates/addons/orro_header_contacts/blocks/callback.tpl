{if $addons.call_requests.status == "A"}
    <div class="orro-header-callback">
        {$obj_prefix = "block"}
        {$obj_id = $block.snapping_id|default:0}
        {include file="common/popupbox.tpl"
            href="call_requests.request?obj_prefix={$obj_prefix}&obj_id={$obj_id}"
            link_text=__("orro_header_contacts.callback_short")
            text=__("call_requests.request_call")
            id="call_request_{$obj_prefix}{$obj_id}"
            link_meta="orro-header-callback__link"
            edit_onclick="if (window.yaCounter52031575) { window.yaCounter52031575.reachGoal('shapkaobratniizvonok'); }"
            content=""
        }
    </div>
{/if}
