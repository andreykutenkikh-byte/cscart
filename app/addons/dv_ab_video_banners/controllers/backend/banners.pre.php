<?php

defined('BOOTSTRAP') or die('Access denied');

use Tygh\Enum\YesNo;

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && $mode === 'update'
    && isset($_REQUEST['banner_data']['abt__yt_data_type'])
    && $_REQUEST['banner_data']['abt__yt_data_type'] === 'dv_video'
) {
    $fallback_data_type = isset($_REQUEST['dv_ab_video']['fallback_data_type'])
        ? $_REQUEST['dv_ab_video']['fallback_data_type']
        : 'url';
    $fallback_data_type = fn_dv_ab_video_banners_normalize_fallback_data_type($fallback_data_type);

    $_REQUEST['banner_data']['abt__yt_data_type'] = $fallback_data_type;
    $_POST['banner_data']['abt__yt_data_type'] = $fallback_data_type;
    $_REQUEST['dv_ab_video']['enabled'] = YesNo::YES;
    $_POST['dv_ab_video']['enabled'] = YesNo::YES;
}
