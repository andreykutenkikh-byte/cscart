{if $runtime.controller == "products" && $runtime.mode == "search"
    && $block.type == "main" && $cp_search_result_title
}
    <span class="ty-mainbox-title__left">{$cp_search_result_title}</span>
{/if}
