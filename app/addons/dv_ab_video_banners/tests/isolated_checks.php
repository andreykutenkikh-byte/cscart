<?php

define('BOOTSTRAP', true);

require dirname(__DIR__) . '/func.php';

function dv_ab_video_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$limit = 50 * 1024 * 1024;

dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('mp4', 'video/mp4', 1024, "\x00\x00\x00\x18ftypisom", $limit) === '',
    'Valid MP4 metadata must pass'
);
dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('webm', 'video/webm', 1024, "\x1A\x45\xDF\xA3webm", $limit) === '',
    'Valid WebM metadata must pass'
);
dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('php', 'video/mp4', 1024, "\x00\x00\x00\x18ftypisom", $limit) === 'invalid_extension',
    'Unexpected extensions must fail closed'
);
dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('mp4', 'text/plain', 1024, "\x00\x00\x00\x18ftypisom", $limit) === 'invalid_mime',
    'Invalid MIME types must be rejected'
);
dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('mp4', 'video/mp4', 1024, 'not-a-video', $limit) === 'invalid_signature',
    'Invalid MP4 signatures must be rejected'
);
dv_ab_video_assert(
    fn_dv_ab_video_banners_validate_metadata('webm', 'video/webm', $limit + 1, "\x1A\x45\xDF\xA3webm", $limit) === 'file_too_large',
    'Oversized files must be rejected'
);
dv_ab_video_assert(fn_dv_ab_video_banners_is_managed_path('dv_ab_video_banners/15/banner_573_deadbeef.mp4'), 'Managed paths must pass');
dv_ab_video_assert(!fn_dv_ab_video_banners_is_managed_path('../dv_ab_video_banners/video.mp4'), 'Traversal paths must fail');
dv_ab_video_assert(!fn_dv_ab_video_banners_is_managed_path('product/15/image.jpg'), 'Unowned image paths must fail');
dv_ab_video_assert(fn_dv_ab_video_banners_normalize_fallback_data_type('blog') === 'blog', 'Supported fallback must remain unchanged');
dv_ab_video_assert(fn_dv_ab_video_banners_normalize_fallback_data_type('dv_video') === 'url', 'Custom type must never reach the vendor enum');
dv_ab_video_assert(fn_dv_ab_video_banners_has_only_local_upload_types(['local']), 'Local uploads must be accepted');
dv_ab_video_assert(fn_dv_ab_video_banners_has_only_local_upload_types(['']), 'An empty uploader must be accepted');
dv_ab_video_assert(!fn_dv_ab_video_banners_has_only_local_upload_types(['url']), 'URL uploads must fail before fetching');
dv_ab_video_assert(!fn_dv_ab_video_banners_has_only_local_upload_types([['server']]), 'Server-path uploads must fail closed');

foreach ([1, 2, 3, 4, '1', '2', '3', '4'] as $columns) {
    dv_ab_video_assert(fn_dv_ab_video_banners_normalize_desktop_columns($columns) === (int) $columns, 'Supported desktop widths must be accepted');
}
foreach ([null, '', 0, '0', 5, -1, '3px', '2.5', true, [], new stdClass()] as $columns) {
    dv_ab_video_assert(fn_dv_ab_video_banners_normalize_desktop_columns($columns) === 0, 'Invalid widths must preserve category settings');
}

echo "All DV AB video banner isolated checks passed.\n";
