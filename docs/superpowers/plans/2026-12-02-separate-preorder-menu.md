# Separate Pre-order Menu Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Separate the public ready-stock collection from pre-order products while keeping pre-order details and checkout operational.

**Architecture:** Filter the home page to active ready-stock products and add an active-preorder listing at `/preorder`. Extract the existing product-card markup into a shared Blade partial so the two listings keep the same image fallback, badges, and product detail links.

**Tech Stack:** Laravel 13, Blade, PHPUnit, Tailwind CSS v4.

**Spec:** `docs/superpowers/specs/2026-12-02-separate-preorder-menu-design.md`

## Global Constraints

- Only active products appear in either public listing.
- Ready-stock products appear only in Koleksi; pre-order products appear only in Pre-order.
- Direct detail links for active pre-order products and existing custom checkout remain available.
- Keep the current card layout, image fallback, labels, and responsive styles.

## Review Focus

- Inactive pre-order products must not appear on the new page; cover this alongside active and ready-stock filtering in the preorder listing feature test.
- Logged-out visitors must be able to follow the Pre-order navigation link; assert the link on the public homepage.
- A pre-order product card must still link to the existing detail route; assert its product URL in the preorder listing response.
- When there are no active products of a type, the existing/appropriate empty state must render without an error; add a focused empty-list test if the new page needs a distinct state.
- Existing pre-order checkout behavior must remain intact; run the existing checkout preorder feature tests.

---

### Task 1: Separate ready-stock and preorder listings

**Files:**
- Modify: `app/Http/Controllers/ProductController.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/products/index.blade.php`
- Create: `resources/views/products/preorders.blade.php`
- Create: `resources/views/products/_card.blade.php`
- Test: `tests/Feature/ProductCatalogTest.php`

**Interfaces:**
- Produces: `GET /preorder`, named `products.preorders`, handled by `ProductController::preorders(): View`.
- Shared card partial consumes the existing `$product` model and links to `products.show`.

- [x] **Step 1: Update `test_home_page_lists_active_products_with_explicit_availability_labels`** to assert the ready-stock product and Pre-order nav link are visible, while the active preorder product is absent; verified the intended failure before implementation.
- [x] **Step 2: Add `test_preorder_page_lists_only_active_preorder_products_and_links_to_existing_details`** with active preorder, inactive preorder, and active ready-stock records; assert HTTP 200, only the active preorder name, and its `/products/{slug}` detail link.
- [x] **Step 3: Add `test_preorder_page_shows_empty_state_when_no_active_preorders_exist`**; assert HTTP 200 and the text `Belum ada produk pre-order.`.
- [x] **Step 4: Run `php artisan test --filter=ProductCatalogTest`**; verified expected failures before implementation.
- [x] **Step 5: Filter `ProductController::index()` to active `ready_stock` products and add `preorders(): View`** querying active `preorder` products ordered by name.
- [x] **Step 6: Register `GET /preorder` as `products.preorders` and add a public Pre-order link to the shared navigation.**
- [x] **Step 7: Extract the current product-card markup into `products/_card.blade.php`; reuse it in both the home collection and a new preorder listing view with the specified empty-state copy.**
- [x] **Step 8: Run `php artisan test --filter=ProductCatalogTest` and `php artisan test --filter=CheckoutPreorderTest`**; both focused suites pass (7 and 9 tests respectively). The assertion for the navigation link uses Laravel's generated route URL.
- [x] **Step 9: Run `php artisan test`, `vendor/bin/pint --test`, and `npm run build` only if a bundled asset changed**; full suite passes (73 tests, 346 assertions), Pint passes, and no bundled assets changed.

## Self-review

- The feature is one cohesive public-catalog behavior change; route, query, navigation, and shared card markup are verified together.
- Existing `ProductController::show()` continues accepting active preorder products, so detail and checkout paths do not need changes.
- No schema, migrations, or new JavaScript are needed.
