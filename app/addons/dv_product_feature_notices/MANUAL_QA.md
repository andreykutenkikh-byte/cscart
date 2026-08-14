# Manual QA

Run only after installing the add-on on development or staging.

1. Open **Products -> Conditional notices** in the all-storefront context and confirm the storefront is required.
2. Create a disabled rule owned by `dvkeramik.ru`, using an active feature such as `Размер`, operator `is_filled`, and localized test text.
3. Activate the rule and open the target product:
   `https://dvkeramik.ru/keramicheskaya-plitka/rossiya/kerama-marazzi/keramogranit/keramogranit/k-sg23017n-brenta-bezh-svetlyy-2023-1/`
4. Confirm the notice is below the main image and thumbnails, inside the image column.
5. Open a product without the selected feature and confirm there is no empty wrapper.
6. Open the equivalent product route on an ORRO storefront and confirm the DV-owned rule is absent.
7. Test a variation product and switch variations. Confirm both gallery and notice refresh without a stale notice.
8. Confirm `all` and `any` modes, numeric zero, comma/dot number equality, variant equality, and multiselect `any_of`.
9. Disable or remove a referenced feature on staging. Confirm the rule does not render and the admin form shows a warning without a PHP/Smarty error.
10. Check 360, 375, 390, and 430 px widths: no horizontal scroll, overlap, gallery/swipe regression, or unwrapped long links.
11. Confirm a normal administrator without the view/manage privileges cannot open or mutate rules.
12. Check PHP and Smarty logs after the scenarios.

Do not create a temporary rule or install this add-on on production without separate approval.
