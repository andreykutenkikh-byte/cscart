<?php

defined('BOOTSTRAP') or die('Access denied');

use Tygh\Enum\YesNo;
use Tygh\Registry;
use Tygh\Storage;
use Tygh\Tools\SecurityHelper;

const DV_AB_VIDEO_BANNERS_STORAGE_PREFIX = 'dv_ab_video_banners/';
const DV_AB_VIDEO_BANNERS_DEFAULT_MAX_SIZE_MB = 50;

/**
 * Adds uploaded-video metadata to the standard banner data array.
 */
function fn_dv_ab_video_banners_get_banner_data_post($banner_id, $lang_code, array &$banner)
{
    if (empty($banner) || !in_array($banner['type'], ['abyt', 'abyt_advanced'], true)) {
        return;
    }

    $video = fn_dv_ab_video_banners_get($banner_id);
    if (!$video) {
        return;
    }

    $video['url'] = fn_dv_ab_video_banners_get_url($video['file_path']);
    $banner['dv_ab_video'] = $video;
}

/**
 * Removes a managed video when its parent banner is deleted.
 */
function fn_dv_ab_video_banners_delete_banners($banner_id)
{
    fn_dv_ab_video_banners_delete($banner_id);
}

/**
 * Removes all managed media before the add-on table is dropped.
 */
function fn_dv_ab_video_banners_uninstall()
{
    $paths = db_get_fields('SELECT file_path FROM ?:dv_ab_video_banners WHERE file_path <> ?s', '');

    foreach ($paths as $path) {
        fn_dv_ab_video_banners_delete_file($path);
    }
}

/**
 * Returns one video record, including disabled records for the admin form.
 */
function fn_dv_ab_video_banners_get($banner_id)
{
    return db_get_row(
        'SELECT * FROM ?:dv_ab_video_banners WHERE banner_id = ?i',
        (int) $banner_id
    );
}

/**
 * Returns public video settings for active banners owned by the current storefront.
 */
function fn_dv_ab_video_banners_get_public(array $banner_ids, $company_id)
{
    $banner_ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $banner_ids)))), 0, 50);
    $company_id = (int) $company_id;

    if (!$banner_ids || !$company_id) {
        return [];
    }

    $rows = db_get_hash_array(
        'SELECT video.*'
        . ' FROM ?:dv_ab_video_banners AS video'
        . ' INNER JOIN ?:banners AS banner ON banner.banner_id = video.banner_id'
        . ' WHERE video.banner_id IN (?n)'
        . ' AND video.company_id = ?i'
        . ' AND video.status = ?s'
        . ' AND banner.status = ?s'
        . ' AND banner.company_id = video.company_id'
        . ' AND banner.type IN (?a)',
        'banner_id',
        $banner_ids,
        $company_id,
        YesNo::YES,
        'A',
        ['abyt', 'abyt_advanced']
    );

    foreach ($rows as $banner_id => &$row) {
        $row = [
            'banner_id' => (int) $banner_id,
            'url'       => fn_dv_ab_video_banners_get_url($row['file_path']),
            'mime_type' => $row['mime_type'],
            'autoplay'  => $row['autoplay'],
            'loop'      => $row['loop'],
            'controls'  => $row['controls'],
            'desktop_columns' => fn_dv_ab_video_banners_normalize_desktop_columns(
                Registry::get('addons.dv_ab_video_banners.desktop_columns')
            ),
        ];
    }
    unset($row);

    return $rows;
}

/**
 * Saves video settings after the standard banner update has completed.
 */
function fn_dv_ab_video_banners_update($banner_id, array $data)
{
    $banner_id = (int) $banner_id;
    $banner = db_get_row(
        'SELECT banner_id, company_id, type FROM ?:banners WHERE banner_id = ?i',
        $banner_id
    );

    if (
        !$banner
        || !in_array($banner['type'], ['abyt', 'abyt_advanced'], true)
        || !fn_check_company_id('banners', 'banner_id', $banner_id)
    ) {
        return false;
    }

    $current = fn_dv_ab_video_banners_get($banner_id);
    $remove = isset($data['remove']) && $data['remove'] === YesNo::YES;
    $enabled = isset($data['enabled']) && $data['enabled'] === YesNo::YES;
    $fallback_data_type = fn_dv_ab_video_banners_normalize_fallback_data_type(
        isset($data['fallback_data_type']) ? $data['fallback_data_type'] : 'url'
    );

    if ($remove) {
        fn_dv_ab_video_banners_delete($banner_id);
        fn_set_notification('N', __('notice'), __('dv_ab_video_banners.removed'));
        return true;
    }

    $upload_types = isset($_REQUEST['type_dv_ab_video_file']) ? $_REQUEST['type_dv_ab_video_file'] : [];
    if (!fn_dv_ab_video_banners_has_only_local_upload_types($upload_types)) {
        fn_set_notification('E', __('error'), __('dv_ab_video_banners.local_upload_only'));
        return false;
    }

    $uploaded_files = fn_filter_uploaded_data('dv_ab_video_file', [], false);
    $uploaded_file = $uploaded_files ? reset($uploaded_files) : [];
    $new_file = [];

    if ($uploaded_file) {
        $error_code = '';
        $validated = fn_dv_ab_video_banners_validate_upload(
            $uploaded_file,
            fn_dv_ab_video_banners_get_max_file_size_bytes(),
            $error_code
        );

        if (!$validated) {
            fn_set_notification('E', __('error'), __('dv_ab_video_banners.' . $error_code));
            return false;
        }

        $new_file = fn_dv_ab_video_banners_store_file($banner_id, (int) $banner['company_id'], $uploaded_file, $validated);
        if (!$new_file) {
            fn_set_notification('E', __('error'), __('dv_ab_video_banners.storage_error'));
            return false;
        }
    }

    $file_path = $new_file ? $new_file['file_path'] : (isset($current['file_path']) ? $current['file_path'] : '');
    if ($enabled && !$file_path) {
        fn_set_notification('E', __('error'), __('dv_ab_video_banners.upload_required'));
        return false;
    }

    $record = [
        'banner_id'          => $banner_id,
        'company_id'         => (int) $banner['company_id'],
        'status'             => $enabled && $file_path ? YesNo::YES : YesNo::NO,
        'file_path'          => $file_path,
        'original_name'      => $new_file ? $new_file['original_name'] : (isset($current['original_name']) ? $current['original_name'] : ''),
        'mime_type'          => $new_file ? $new_file['mime_type'] : (isset($current['mime_type']) ? $current['mime_type'] : ''),
        'file_size'          => $new_file ? $new_file['file_size'] : (isset($current['file_size']) ? (int) $current['file_size'] : 0),
        'autoplay'           => isset($data['autoplay']) && $data['autoplay'] === YesNo::YES ? YesNo::YES : YesNo::NO,
        'loop'               => isset($data['loop']) && $data['loop'] === YesNo::YES ? YesNo::YES : YesNo::NO,
        'controls'           => isset($data['controls']) && $data['controls'] === YesNo::YES ? YesNo::YES : YesNo::NO,
        'fallback_data_type' => $fallback_data_type,
        'updated_at'         => TIME,
    ];

    db_query('REPLACE INTO ?:dv_ab_video_banners ?e', $record);

    if ($new_file && !empty($current['file_path']) && $current['file_path'] !== $new_file['file_path']) {
        fn_dv_ab_video_banners_delete_file($current['file_path']);
    }

    if ($record['status'] === YesNo::YES) {
        fn_set_notification('N', __('notice'), __('dv_ab_video_banners.saved'));
    }

    return true;
}

/**
 * Validates extension, MIME, file size, and a lightweight container signature.
 */
function fn_dv_ab_video_banners_validate_upload(array $file, $max_size, &$error_code)
{
    $error_code = '';
    $name = isset($file['name']) ? (string) $file['name'] : '';
    $path = isset($file['path']) ? (string) $file['path'] : '';
    $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

    if (!in_array($extension, ['mp4', 'webm'], true)) {
        $error_code = 'invalid_extension';
        return false;
    }

    if (!$path || !is_file($path)) {
        $error_code = 'invalid_mime';
        return false;
    }

    $size = (int) filesize($path);
    if ($size <= 0 || $size > (int) $max_size) {
        $error_code = 'file_too_large';
        return false;
    }

    $mime_type = fn_dv_ab_video_banners_detect_mime_type($path);
    $signature = (string) file_get_contents($path, false, null, 0, 64);
    $metadata_error = fn_dv_ab_video_banners_validate_metadata($extension, $mime_type, $size, $signature, $max_size);

    if ($metadata_error !== '') {
        $error_code = $metadata_error;
        return false;
    }

    return [
        'extension' => $extension,
        'mime_type' => $mime_type,
        'file_size' => $size,
    ];
}

/**
 * Pure metadata validation kept separate for isolated checks.
 */
function fn_dv_ab_video_banners_validate_metadata($extension, $mime_type, $size, $signature, $max_size)
{
    $extension = strtolower((string) $extension);
    $mime_type = strtolower(trim(explode(';', (string) $mime_type)[0]));
    $size = (int) $size;
    $max_size = (int) $max_size;

    $allowed_mimes = [
        'mp4'  => ['video/mp4', 'application/mp4'],
        'webm' => ['video/webm'],
    ];

    if (!isset($allowed_mimes[$extension])) {
        return 'invalid_extension';
    }
    if ($size <= 0 || $size > $max_size) {
        return 'file_too_large';
    }
    if (!in_array($mime_type, $allowed_mimes[$extension], true)) {
        return 'invalid_mime';
    }

    if ($extension === 'mp4' && strpos(substr((string) $signature, 0, 32), 'ftyp') === false) {
        return 'invalid_signature';
    }
    if ($extension === 'webm' && substr((string) $signature, 0, 4) !== "\x1A\x45\xDF\xA3") {
        return 'invalid_signature';
    }

    return '';
}

function fn_dv_ab_video_banners_detect_mime_type($path)
{
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime_type = finfo_file($finfo, $path);
            finfo_close($finfo);
            if ($mime_type) {
                return strtolower((string) $mime_type);
            }
        }
    }

    if (function_exists('mime_content_type')) {
        return strtolower((string) mime_content_type($path));
    }

    if (function_exists('fn_get_mime_content_type')) {
        $mime_type = strtolower((string) fn_get_mime_content_type($path));
        if ($mime_type) {
            return $mime_type;
        }
    }

    $signature = (string) file_get_contents($path, false, null, 0, 32);
    if (strpos($signature, 'ftyp') !== false) {
        return 'video/mp4';
    }
    if (substr($signature, 0, 4) === "\x1A\x45\xDF\xA3") {
        return 'video/webm';
    }

    return '';
}

function fn_dv_ab_video_banners_store_file($banner_id, $company_id, array $file, array $validated)
{
    $hash = substr(hash_file('sha256', $file['path']), 0, 16);
    $filename = 'banner_' . (int) $banner_id . '_' . $hash . '.' . $validated['extension'];
    $target = DV_AB_VIDEO_BANNERS_STORAGE_PREFIX . (int) $company_id . '/' . $filename;

    try {
        $storage_result = Storage::instance('images')->put($target, [
            'file'      => $file['path'],
            'overwrite' => true,
        ]);
    } catch (Throwable $exception) {
        return [];
    }

    if (!is_array($storage_result) || count($storage_result) < 2) {
        return [];
    }

    list($stored_size, $stored_path) = $storage_result;
    if (!$stored_path || !fn_dv_ab_video_banners_is_managed_path($stored_path)) {
        fn_dv_ab_video_banners_delete_file($target);
        return [];
    }

    $original_name = SecurityHelper::sanitizeFileName(basename((string) $file['name']));

    return [
        'file_path'     => $stored_path,
        'original_name' => $original_name,
        'mime_type'     => $validated['mime_type'],
        'file_size'     => (int) $stored_size,
    ];
}

function fn_dv_ab_video_banners_delete($banner_id)
{
    $record = fn_dv_ab_video_banners_get($banner_id);
    if (!$record) {
        return;
    }

    fn_dv_ab_video_banners_delete_file($record['file_path']);
    db_query('DELETE FROM ?:dv_ab_video_banners WHERE banner_id = ?i', (int) $banner_id);
}

function fn_dv_ab_video_banners_delete_file($path)
{
    if (!fn_dv_ab_video_banners_is_managed_path($path)) {
        return false;
    }

    return Storage::instance('images')->delete($path);
}

function fn_dv_ab_video_banners_is_managed_path($path)
{
    $path = str_replace('\\', '/', ltrim((string) $path, '/'));

    return strpos($path, DV_AB_VIDEO_BANNERS_STORAGE_PREFIX) === 0
        && strpos($path, '../') === false;
}

function fn_dv_ab_video_banners_get_url($path)
{
    if (!fn_dv_ab_video_banners_is_managed_path($path)) {
        return '';
    }

    return Storage::instance('images')->getUrl($path);
}

function fn_dv_ab_video_banners_get_max_file_size_bytes()
{
    $configured = (int) Registry::get('addons.dv_ab_video_banners.max_file_size_mb');
    if ($configured <= 0) {
        $configured = DV_AB_VIDEO_BANNERS_DEFAULT_MAX_SIZE_MB;
    }

    return min($configured, 1024) * 1024 * 1024;
}

function fn_dv_ab_video_banners_normalize_fallback_data_type($data_type)
{
    return in_array($data_type, ['url', 'blog', 'promotion'], true) ? $data_type : 'url';
}

function fn_dv_ab_video_banners_normalize_desktop_columns($columns)
{
    return in_array($columns, [1, 2, 3, 4, '1', '2', '3', '4'], true) ? (int) $columns : 0;
}

function fn_dv_ab_video_banners_has_only_local_upload_types($upload_types)
{
    foreach ((array) $upload_types as $upload_type) {
        if (is_array($upload_type)) {
            if (!fn_dv_ab_video_banners_has_only_local_upload_types($upload_type)) {
                return false;
            }
            continue;
        }

        if ($upload_type !== '' && $upload_type !== 'local') {
            return false;
        }
    }

    return true;
}
