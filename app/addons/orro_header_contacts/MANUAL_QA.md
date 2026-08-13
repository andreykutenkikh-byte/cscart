# Manual QA

Run these checks after placing the block in the `orromosaic.ru` layout and before public rollout.

## Viewports

Check widths `1440`, `1200`, `1024`, `768`, `390`, `360`, and `320` px, plus browser zoom at `125%`.

At every width confirm:

- Moscow, Novosibirsk, and Khabarovsk labels and phone numbers are visible.
- Exactly one compact **Обратный звонок** trigger is visible.
- The callback remains transparent and does not create an extra contacts row.
- The logo, search, customer location selector, menu, account actions, and cart do not overlap contacts.
- The page has no horizontal overflow or clipped text.
- The mobile contact grid is not part of the sticky header after scrolling.
- `tel:` targets are `+79296454413`, `+79137621194`, and `+79141803618`.
- Keyboard focus is visible on every phone and the callback trigger.
- The callback popup opens, the phone mask and validation work, and one submit creates one admin Call Request.
- There are no new JavaScript errors.

## Isolation

- Confirm the new block is absent from `nsk.orromosaic.ru`, `vl.orromosaic.ru`, and `khv.orromosaic.ru` unless separately approved.
- Confirm no layout or header block belonging to any unrelated storefront was edited.
- Confirm no existing core or vendor-owned theme file was modified; this add-on adds only namespaced files under its own directories.
