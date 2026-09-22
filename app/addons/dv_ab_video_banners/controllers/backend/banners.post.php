<?php

defined('BOOTSTRAP') or die('Access denied');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'update') {
    $updated_banner_id = !empty($banner_id)
        ? (int) $banner_id
        : (isset($_REQUEST['banner_id']) ? (int) $_REQUEST['banner_id'] : 0);

    if ($updated_banner_id && isset($_REQUEST['dv_ab_video']) && is_array($_REQUEST['dv_ab_video'])) {
        fn_dv_ab_video_banners_update($updated_banner_id, $_REQUEST['dv_ab_video']);
    }
}
