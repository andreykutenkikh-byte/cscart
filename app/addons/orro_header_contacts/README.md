# ORRO Header Contacts

Small CS-Cart 4.17.2.SP3 add-on that registers two responsive Block Manager blocks for the ORRO Mosaic header: office contacts and a separate callback link.

The add-on contains no controllers, database migrations, storefront-domain checks, or third-party dependencies. It reuses the standard `call_requests.request` popup and appears only in layouts where an administrator explicitly places the block.

## Audited production baseline

- CS-Cart version: `4.17.2.SP3 RU`.
- Target: storefront `8`, company `19`, theme `abt__youpitheme`, layout `182` (`Орро Москва`).
- The current header uses three database-backed Smarty blocks: `5009`, `5010`, and `5011` (snappings `37520`, `37521`, and `37522`).
- Novosibirsk and Khabarovsk are hidden by `hidden-phone hidden-tablet`; the remaining theme phone is absolutely positioned on mobile, which causes the logo overlap and clipping.
- All three callback links use `call_requests.request`. Their object IDs and dialog titles differ, but no city or manager routing value is submitted or stored.

## Production placement

Target only storefront `orromosaic.ru` (storefront ID `8`, company ID `19`) and its active YoupiTheme layout `182`, named `Орро Москва`.

1. Back up the layout rows for location `7999` and blocks `5009`, `5010`, `5011`.
2. Install and enable `orro_header_contacts`.
3. Open the default location of layout `182` in **Design > Layouts**.
4. In the top-panel row that contains the logo and search, replace the three separate two-column phone grids with one six-column grid.
5. Assign the grid user class `orro-header-contacts-grid`.
6. Add one block of type **Контакты в шапке ORRO** to that grid.
7. Add one block of type **Обратный звонок ORRO** to the quick-links grid (`31796`) after its menu block.
8. Disable the old blocks `5009`, `5010`, and `5011`; do not delete them during the first deployment.
9. Clear the storefront cache only after approval and verify the checklist below.

The expected top row remains 16 columns: logo `3` + contacts `6` + search/account/cart group `7`.

No layout, block, or cache change is part of this Git branch. Those actions belong to a separately approved deployment.

## Callback behavior

There is one trigger and one standard Call Requests form. The callback trigger is a separate block in the upper service/quick-links row, so it is not carried into the fixed header with the phones. The trigger keeps the existing `shapkaobratniizvonok` Yandex Metrica goal. Phone clicks keep the existing `click_phone` goal. The three legacy triggers had different block IDs and dialog titles, but did not persist a city or route requests to different handlers.

The visible trigger uses the compact label **Обратный звонок**. It stays transparent and is placed beside the quick-links control on desktop and mobile. The mobile contact rows remain `44px` high; the third office spans the full second row.

## Rollback

1. Re-enable the old phone blocks `5009`, `5010`, and `5011` in their original two-column grids.
2. Disable the new ORRO contacts and callback blocks.
3. Restore the original grid widths/classes from the backup.
4. Disable `orro_header_contacts` if it is no longer used.
5. Clear only the `orromosaic.ru` storefront cache and verify its header.

No database rollback script is required because the add-on creates no tables and changes no catalog data.
