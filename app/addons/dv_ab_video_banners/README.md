# DV: Uploaded videos for AB banners

This add-on extends AlexBranding YoupiTheme banners without changing AlexBranding or CS-Cart core files.

Validated against CS-Cart `4.17.2.SP3` and AlexBranding YoupiTheme `4.17.2.a`.

## How it works

- Adds `Video` to the existing banner content-type selector in the admin panel.
- Accepts local MP4 and WebM uploads up to the configured size limit (50 MB by default).
- Stores metadata in `?:dv_ab_video_banners` and media in CS-Cart's public `images` storage.
- Uses the existing AlexBranding category banner position and width settings.
- Renders video only inside the product-list banner template. The existing banner image remains the no-JavaScript/error fallback.
- Autoplay video is always muted and uses `playsinline`. Reduced-motion users do not receive autoplay.

The AlexBranding `abt__yt_data_type` enum is never modified. While the admin UI displays `Video`, the original `url`, `blog`, or `promotion` value remains in the vendor table.

For the widest browser support, encode MP4 as H.264/AAC. The add-on validates the container but does not transcode uploaded media.

## Installation and use

1. Install and enable `dv_ab_video_banners` after `banners` and `abt__youpitheme` are active.
2. Open an AB banner (`abyt` or `abyt_advanced`).
3. In **AB: Banner > Displayed content settings**, select **Video**.
4. Upload an MP4/WebM file and save the banner.
5. In the category's AB product-list banner settings, select the banner and configure its position and width as usual.

Switching the content type away from `Video` disables video rendering but keeps the uploaded file for later reuse. Use **Delete uploaded video** to remove it permanently.

## Compatibility boundary

No files, schemas, checksums, or license metadata belonging to AlexBranding are changed. If this add-on is disabled, AlexBranding falls back to the banner's existing image/content.
