(function (_, $) {
    'use strict';

    var requested = {};
    var configs = {};
    var observer = null;
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function getBannerId(element) {
        var match = element.className.match(/(?:^|\s)dv-ab-video-banner-(\d+)(?:\s|$)/);
        return match ? parseInt(match[1], 10) : 0;
    }

    function getObserver() {
        if (observer || !('IntersectionObserver' in window)) {
            return observer;
        }

        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var video = entry.target;

                if (entry.isIntersecting && video.dataset.autoplay === 'Y' && !reducedMotion) {
                    var playPromise = video.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function () {
                            video.controls = true;
                        });
                    }
                } else if (!entry.isIntersecting) {
                    video.pause();
                }
            });
        }, {
            rootMargin: '160px 0px',
            threshold: 0.15
        });

        return observer;
    }

    function renderVideo($banner, config) {
        if (!config || !config.url || $banner.data('caDvAbVideoReady')) {
            return;
        }

        var video = document.createElement('video');
        var source = document.createElement('source');
        var viewportObserver = getObserver();

        video.className = 'dv-ab-video-banner__media';
        video.muted = true;
        video.defaultMuted = true;
        video.playsInline = true;
        video.preload = 'metadata';
        video.loop = config.loop === 'Y';
        video.controls = config.controls === 'Y' || config.autoplay !== 'Y' || reducedMotion;
        video.dataset.autoplay = config.autoplay;

        source.src = config.url;
        source.type = config.mime_type;
        video.appendChild(source);

        video.addEventListener('loadeddata', function () {
            $banner.addClass('dv-ab-video-banner--ready');
        }, { once: true });

        video.addEventListener('error', function () {
            if (viewportObserver) {
                viewportObserver.unobserve(video);
            }
            $banner.removeClass('dv-ab-video-banner--ready').removeData('caDvAbVideoReady');
            video.remove();
        }, { once: true });

        video.addEventListener('click', function (event) {
            if (video.controls) {
                event.preventDefault();
                event.stopPropagation();
            }
        });

        $banner.data('caDvAbVideoReady', true).prepend(video);

        if (viewportObserver) {
            viewportObserver.observe(video);
        } else if (config.autoplay === 'Y' && !reducedMotion) {
            var playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {
                    video.controls = true;
                });
            }
        }
    }

    function renderById(bannerId) {
        $('.dv-ab-video-banner-' + bannerId).each(function () {
            renderVideo($(this), configs[bannerId]);
        });
    }

    function initialize(context) {
        var ids = [];
        var $banners = $('.dv-ab-video-banner', context).add($(context).filter('.dv-ab-video-banner'));

        $banners.each(function () {
            var bannerId = getBannerId(this);
            if (!bannerId) {
                return;
            }

            if (configs[bannerId]) {
                renderVideo($(this), configs[bannerId]);
            } else if (!requested[bannerId]) {
                requested[bannerId] = true;
                ids.push(bannerId);
            }
        });

        if (!ids.length) {
            return;
        }

        $.ceAjax('request', fn_url('dv_ab_video_banners.get'), {
            method: 'get',
            hidden: true,
            data: {
                banner_ids: ids
            },
            callback: function (data) {
                var response = data.dv_ab_video_banners || {};

                Object.keys(response).forEach(function (bannerId) {
                    configs[bannerId] = response[bannerId];
                    renderById(bannerId);
                });
            }
        });
    }

    $.ceEvent('on', 'ce.commoninit', initialize);
    $(function () {
        initialize($(document));
    });
}(Tygh, Tygh.$));
