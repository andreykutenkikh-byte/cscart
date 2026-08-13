<section class="orro-header-contacts" aria-label="{__("orro_header_contacts.aria_label")}">
    <div class="orro-header-contacts__office">
        <span class="orro-header-contacts__city">{__("orro_header_contacts.moscow")}</span>
        <a
            class="orro-header-contacts__phone"
            href="tel:+79296454413"
            aria-label="{__("orro_header_contacts.call_moscow")}"
            onclick="if (typeof ym === 'function') { ym(52031575, 'reachGoal', 'click_phone'); }"
        >8 (929) 645-44-13</a>
    </div>

    <div class="orro-header-contacts__office">
        <span class="orro-header-contacts__city">{__("orro_header_contacts.novosibirsk")}</span>
        <a
            class="orro-header-contacts__phone"
            href="tel:+79137621194"
            aria-label="{__("orro_header_contacts.call_novosibirsk")}"
            onclick="if (typeof ym === 'function') { ym(52031575, 'reachGoal', 'click_phone'); }"
        >8 (913) 762-11-94</a>
    </div>

    <div class="orro-header-contacts__office">
        <span class="orro-header-contacts__city">{__("orro_header_contacts.khabarovsk")}</span>
        <a
            class="orro-header-contacts__phone"
            href="tel:+79141803618"
            aria-label="{__("orro_header_contacts.call_khabarovsk")}"
            onclick="if (typeof ym === 'function') { ym(52031575, 'reachGoal', 'click_phone'); }"
        >8 (914) 180-36-18</a>
    </div>

    {if $addons.call_requests.status == "A"}
        <div class="orro-header-contacts__callback">
            {$obj_prefix = "block"}
            {$obj_id = $block.snapping_id|default:0}
            {include file="common/popupbox.tpl"
                href="call_requests.request?obj_prefix={$obj_prefix}&obj_id={$obj_id}"
                link_text=__("orro_header_contacts.callback_short")
                text=__("call_requests.request_call")
                id="call_request_{$obj_prefix}{$obj_id}"
                link_meta="orro-header-contacts__callback-link"
                edit_onclick="if (window.yaCounter52031575) { window.yaCounter52031575.reachGoal('shapkaobratniizvonok'); }"
                content=""
            }
        </div>
    {/if}
</section>
