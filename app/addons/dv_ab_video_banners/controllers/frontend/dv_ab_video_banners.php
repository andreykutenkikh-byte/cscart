<?php

defined('BOOTSTRAP') or die('Access denied');

if ($mode !== 'get' || !defined('AJAX_REQUEST')) {
    return [CONTROLLER_STATUS_NO_PAGE];
}

$banner_ids = isset($_REQUEST['banner_ids']) ? (array) $_REQUEST['banner_ids'] : [];
$company_id = (int) fn_get_runtime_company_id();
$videos = fn_dv_ab_video_banners_get_public($banner_ids, $company_id);

Tygh::$app['ajax']->assign('dv_ab_video_banners', $videos);

return [CONTROLLER_STATUS_NO_CONTENT];
