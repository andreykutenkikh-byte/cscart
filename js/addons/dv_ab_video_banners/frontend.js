(function (_, $) {
    'use strict';

    var requested = {};
    var configs = {};
    var observer = null;
    var widthObserver = null;
    var widthFrame = null;
    var desktop = window.matchMedia('(min-width: 768px)');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function updateWidths() {
        widthFrame = null;
        $('.grid-list > .dv-ab-video-tile').each(function () {
            var tile = this;
            var $tile = $(tile);
            var $grid = $tile.parent();
            var $product = $grid.children('.col-tile').not('.bnw-x1, .bnw-x2, .dv-ab-video-tile').first();
            var columns = $tile.data('caDvAbVideoColumns');

            if (!desktop.matches || !columns || !$product.length) {
                $tile.removeClass('dv-ab-video-tile--sized');
                tile.style.removeProperty('--dv-ab-video-tile-width');
                return;
            }

            var gridWidth = $grid.width();
            var productWidth = $product.outerWidth();
            if (!gridWidth || !productWidth) {
                $tile.removeClass('dv-ab-video-tile--sized');
                tile.style.removeProperty('--dv-ab-video-tile-width');
                return;
            }

            // Follow the theme's actual card size, including its responsive breakpoints.
            var width = Math.min(productWidth * columns, gridWidth);
            if (window.getComputedStyle(tile).boxSizing !== 'border-box') {
                width -= $tile.outerWidth() - $tile.width();
            }
            tile.style.setProperty('--dv-ab-video-tile-width', width + 'px');
            $tile.addClass('dv-ab-video-tile--sized');
        });
    }

    function scheduleWidths() {
        if (widthFrame === null) {
            widthFrame = window.requestAnimationFrame(updateWidths);
        }
    }

    function configureWidth($banner, config) {
        var columns = Number(config.desktop_columns);
        var $tile = $banner.closest('.col-tile');
        var $grid = $tile.parent('.grid-list');
        if ([1, 2, 3, 4].indexOf(columns) === -1 || !$grid.length) {
            return;
        }

        $tile.addClass('dv-ab-video-tile').data('caDvAbVideoColumns', columns);
        if ('ResizeObserver' in window) {
            if (!widthObserver) {
                widthObserver = new ResizeObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!document.documentElement.contains(entry.target)) {
                            widthObserver.unobserve(entry.target);
                        }
                    });
                    scheduleWidths();
                });
            }
            widthObserver.observe($grid[0]);
            var product = $grid.children('.col-tile').not('.bnw-x1, .bnw-x2, .dv-ab-video-tile')[0];
            if (product) {
                widthObserver.observe(product);
            }
        }
        scheduleWidths();
    }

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

        configureWidth($banner, config);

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
    $(window).on('resize.dvAbVideoBanners', scheduleWidths);
    $(function () {
        initialize($(document));
    });
}(Tygh, Tygh.$));
