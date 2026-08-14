# DV Product Feature Notices

CS-Cart 4.17.2.SP3 add-on for storefront-owned product notices. Rules are evaluated only on `products.view` and are rendered below the active YoupiTheme product gallery.

## Scope

- Rule ownership uses the installation's standard `company_id`; no hostname matching is used.
- Definitions are cached per `company_id` and language.
- Only feature IDs referenced by active rules are loaded for the displayed product.
- Product and parent-product feature values are loaded through `fn_get_product_features`; a variation inherits a parent value only when it has no assigned value of its own.
- The add-on does not update products, product features, variations, images, layouts, core files, or vendor add-ons.

## Placement

The active storefront theme is `abt__youpitheme`. Its actual product template is:

`design/themes/abt__youpitheme/templates/blocks/product_templates/default_template.tpl`

The template supports `products:image_wrap`, but its post position is outside the gallery AJAX reload wrapper. This add-on therefore uses the more precise `products:product_images` hook at the end of:

`design/themes/abt__youpitheme/templates/views/products/components/product_images.tpl`

That position is below the main image and thumbnails, inside the left image column and inside `product_images_<product_id>_update` for variation-safe AJAX refreshes.

## Tables

- `?:dv_product_feature_notice_rules`
- `?:dv_product_feature_notice_descriptions`
- `?:dv_product_feature_notice_conditions`

Install and uninstall are handled by `addon.xml`. Uninstall removes only these tables and this add-on's two privileges.

## Administration

Open **Products -> Conditional notices**. In the all-storefront context, a storefront must be selected explicitly when creating a rule. Ownership is fixed after creation. An active rule requires notice text, at least one valid condition, and values for `equals`/`any_of` conditions.

Deleted, disabled, or storefront-inaccessible features fail closed and are marked with a warning in the form.

## Validation

```bash
php -l app/addons/dv_product_feature_notices/func.php
php app/addons/dv_product_feature_notices/tests/isolated_checks.php
```

No production installation or test rule is part of this change.
