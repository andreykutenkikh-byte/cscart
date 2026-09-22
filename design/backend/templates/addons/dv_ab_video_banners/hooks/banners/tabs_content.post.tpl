{if $banner.type|in_array:["abyt", "abyt_advanced"]}
    {$dv_ab_video=$banner.dv_ab_video}
    {$dv_ab_video_fallback=$dv_ab_video.fallback_data_type|default:$banner.abt__yt_data_type}
    {if !$dv_ab_video_fallback|in_array:["url", "blog", "promotion"]}
        {$dv_ab_video_fallback="url"}
    {/if}
    <div
        id="data_type_dv_video"
        class="hidden dv-ab-video-settings"
        data-ca-dv-ab-video-settings
        data-ca-dv-ab-video-enabled="{$dv_ab_video.status|default:"N"}"
        data-ca-dv-ab-video-label="{__("dv_ab_video_banners.content_type")|escape}"
        data-ca-dv-ab-video-fallback="{$dv_ab_video_fallback}"
    >
        <input
            type="hidden"
            name="dv_ab_video[enabled]"
            value="{$dv_ab_video.status|default:"N"}"
            data-ca-dv-ab-video-enabled-input
        />
        <input
            type="hidden"
            name="dv_ab_video[fallback_data_type]"
            value="{$dv_ab_video_fallback}"
            data-ca-dv-ab-video-fallback-input
        />

        <div class="control-group">
            <label class="control-label">{__("dv_ab_video_banners.file")}</label>
            <div class="controls">
                {include
                    file="common/fileuploader.tpl"
                    var_name="dv_ab_video_file[0]"
                    allowed_ext="mp4,webm"
                    hide_server=true
                    hide_url=true
                }
                <p class="muted description">{__("dv_ab_video_banners.file_help")}</p>
                {if $dv_ab_video.file_path}
                    <p>
                        <strong>{__("dv_ab_video_banners.current_file")}:</strong>
                        <a href="{$dv_ab_video.url|escape}" target="_blank" rel="noopener">{$dv_ab_video.original_name|escape}</a>
                        ({$dv_ab_video.file_size|formatfilesize nofilter})
                    </p>
                {/if}
            </div>
        </div>

        <div class="control-group">
            <label class="control-label">{__("dv_ab_video_banners.width_settings")}</label>
            <div class="controls">
                <a href="{"addons.update?addon=dv_ab_video_banners"|fn_url}" target="_blank" rel="noopener">{__("settings")}</a>
            </div>
        </div>

        <div class="control-group">
            <label class="control-label" for="dv_ab_video_autoplay">{__("dv_ab_video_banners.autoplay")}</label>
            <div class="controls">
                <input type="hidden" name="dv_ab_video[autoplay]" value="N" />
                <input
                    type="checkbox"
                    id="dv_ab_video_autoplay"
                    name="dv_ab_video[autoplay]"
                    value="Y"
                    {if $dv_ab_video.autoplay|default:"Y" === "Y"}checked="checked"{/if}
                />
            </div>
        </div>

        <div class="control-group">
            <label class="control-label" for="dv_ab_video_loop">{__("dv_ab_video_banners.loop")}</label>
            <div class="controls">
                <input type="hidden" name="dv_ab_video[loop]" value="N" />
                <input
                    type="checkbox"
                    id="dv_ab_video_loop"
                    name="dv_ab_video[loop]"
                    value="Y"
                    {if $dv_ab_video.loop|default:"Y" === "Y"}checked="checked"{/if}
                />
            </div>
        </div>

        <div class="control-group">
            <label class="control-label" for="dv_ab_video_controls">{__("dv_ab_video_banners.controls")}</label>
            <div class="controls">
                <input type="hidden" name="dv_ab_video[controls]" value="N" />
                <input
                    type="checkbox"
                    id="dv_ab_video_controls"
                    name="dv_ab_video[controls]"
                    value="Y"
                    {if $dv_ab_video.controls === "Y"}checked="checked"{/if}
                />
            </div>
        </div>

        {if $dv_ab_video.file_path}
            <div class="control-group">
                <label class="control-label" for="dv_ab_video_remove">{__("dv_ab_video_banners.remove")}</label>
                <div class="controls">
                    <input type="hidden" name="dv_ab_video[remove]" value="N" />
                    <input type="checkbox" id="dv_ab_video_remove" name="dv_ab_video[remove]" value="Y" />
                </div>
            </div>
        {/if}
    </div>
{/if}
