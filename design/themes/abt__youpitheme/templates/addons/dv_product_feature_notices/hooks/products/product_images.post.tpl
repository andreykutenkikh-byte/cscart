{if $dv_product_feature_notices}
    <div class="dv-pfn-notices">
        {foreach $dv_product_feature_notices as $dv_pfn_notice}
            <section class="dv-pfn-notice" role="note">
                <span class="dv-pfn-notice__icon" aria-hidden="true">!</span>
                <div class="dv-pfn-notice__body">
                    {if $dv_pfn_notice.title}
                        <div class="dv-pfn-notice__title">{$dv_pfn_notice.title}</div>
                    {/if}
                    <div class="dv-pfn-notice__content">{$dv_pfn_notice.content nofilter}</div>
                </div>
            </section>
        {/foreach}
    </div>
{/if}
