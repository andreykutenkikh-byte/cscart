(function (_, $) {
    'use strict';

    var VIDEO_TYPE = 'dv_video';
    var FALLBACK_TYPES = ['url', 'blog', 'promotion'];

    function normalizeFallback(value) {
        return FALLBACK_TYPES.indexOf(value) !== -1 ? value : 'url';
    }

    function initVideoSettings(context) {
        $('[data-ca-dv-ab-video-settings]', context).each(function () {
            var $settings = $(this);
            var $select = $('#elm_banner_abt__yt_data_type');
            var $form = $settings.closest('form');
            var $contentSettings = $('#abt__yt_banner_content_settings');
            var $enabledInput = $settings.find('[data-ca-dv-ab-video-enabled-input]');
            var $fallbackInput = $settings.find('[data-ca-dv-ab-video-fallback-input]');

            if ($settings.data('caDvAbVideoInitialized') || !$select.length || !$form.length || !$contentSettings.length) {
                return;
            }

            $settings.data('caDvAbVideoInitialized', true);
            $settings.appendTo($contentSettings);
            $settings.find('.fileuploader a[id^="url_"]').addClass('hidden');

            if (!$select.find('option[value="' + VIDEO_TYPE + '"]').length) {
                $('<option>', {
                    value: VIDEO_TYPE,
                    text: $settings.data('caDvAbVideoLabel')
                }).appendTo($select);
            }

            $select.on('change.dvAbVideoBanners', function () {
                var selectedType = $select.val();

                if (selectedType === VIDEO_TYPE) {
                    $enabledInput.val('Y');
                    $settings.removeClass('hidden');
                } else {
                    $enabledInput.val('N');
                    $fallbackInput.val(normalizeFallback(selectedType));
                }
            });

            $form.on('submit.dvAbVideoBanners', function () {
                if ($select.val() !== VIDEO_TYPE) {
                    return;
                }

                $enabledInput.val('Y');
                $select.val(normalizeFallback($fallbackInput.val()));
            });

            if ($settings.data('caDvAbVideoEnabled') === 'Y') {
                $select.val(VIDEO_TYPE).trigger('change');
            }
        });
    }

    $.ceEvent('on', 'ce.commoninit', initVideoSettings);
    $(function () {
        initVideoSettings($(document));
    });
}(Tygh, Tygh.$));
