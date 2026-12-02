# Product Deletion and Image Display Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add confirmed permanent product deletion for admins while keeping historical order snapshots, and make uploaded product photos load from the Laravel public disk.

**Architecture:** Follow the current admin product controller, route, and Blade patterns. Delete the product and its public-disk image, relying on the existing nullable `order_items.product_id` foreign key to preserve order snapshots. Use Laravel's standard `public/storage` symlink for product image URLs and document the setup command.

**Tech Stack:** Laravel 13, Blade, Laravel filesystem, PHPUnit, vanilla browser confirmation.

**Spec:** `docs/superpowers/specs/2026-12-02-product-delete-and-image-display-design.md`

## Global Constraints

- Only admins can manage or delete products.
- Keep order history readable by preserving `order_items.product_name` and `unit_price`.
- Keep the existing activate/deactivate action.
- Product images remain on the configured `public` filesystem disk.

## Review Focus

- A customer or guest sending DELETE to the product endpoint must not delete the product; add a feature test asserting forbidden/redirect and the product remains.
- Deleting a product referenced by an order must preserve its snapshot and null only the product reference; add a feature test with an existing order item.
- Deleting a product with no image must succeed without filesystem errors; add a feature test.
- Deleting a product with an image must remove the corresponding public-disk file; assert with `Storage::fake('public')`.
- Public product image URLs must resolve through the standard storage path; verify the generated link and the actual `public/storage` symlink.

---

### Task 1: Add admin product deletion

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/Admin/ProductController.php`
- Modify: `resources/views/admin/products/index.blade.php`
- Test: `tests/Feature/AdminProductTest.php`

**Interfaces:**
- Consumes: Existing `Product` model, admin route middleware, and nullable `order_items.product_id` foreign key.
- Produces: `admin.products.destroy` DELETE route and `ProductController::destroy(Product $product): RedirectResponse`.

- [x] **Step 1: Write a failing test** that an admin can delete a product, removes its stored image, and preserves an existing order item's `product_name` and `unit_price` while `product_id` becomes `null`.
- [x] **Step 2: Run the focused test** with `php artisan test --filter=test_admin_can_delete_product_and_preserve_order_snapshot`; expected: FAIL because the destroy route does not exist.
- [x] **Step 3: Write failing tests** that guests/customers cannot delete products and that deleting a product with no image succeeds.
- [x] **Step 4: Run those focused tests**; expected: FAIL because the route does not exist.
- [x] **Step 5: Add the admin DELETE route and `destroy(Product $product): RedirectResponse`**; delete the image from the `public` disk when present, delete the product, and redirect with a clear status message. Add a delete form with `@method('DELETE')` and a browser confirmation in the admin product list.
- [x] **Step 6: Run `php artisan test --filter=AdminProductTest`**; expected: all admin product tests pass, including the updated route expectation.

### Task 2: Restore public product image delivery

**Files:**
- Modify: `README.md`
- Runtime setup: `public/storage` symlink created by Laravel's `storage:link`.
- Test: `tests/Feature/ProductCatalogTest.php` (only if an existing assertion does not already cover uploaded-image URL rendering).

**Interfaces:**
- Consumes: Existing product `image_path` values stored relative to Laravel's `public` disk and `/storage/{image_path}` URLs.
- Produces: A working standard `public/storage` link and setup documentation for recreating it.

- [x] **Step 1: Run `php artisan storage:link`** from the project root; expected: `public/storage` links to `storage/app/public`.
- [x] **Step 2: Add `php artisan storage:link` to the README setup instructions** after dependency setup and before uploading product photos.
- [x] **Step 3: Verify the symlink target** and run `php artisan test --filter=ProductCatalogTest`; expected: link targets `storage/app/public` and catalog tests pass.

### Final verification

- [x] Run `php artisan test`.
- [x] Run `vendor/bin/pint --test`.
- [x] Run `npm run build` if Blade/JavaScript changes affect the frontend bundle (not applicable: Blade-only view changes do not affect the Vite bundle).
- [x] Confirm the admin DELETE route is behind the existing admin middleware.
- [x] Confirm no test or command uses `migrate:fresh` against the user's database.

## Self-review

- Deletion and image delivery are two related product-management outcomes, with separate independently testable tasks.
- No migration is needed: the existing order-item foreign key uses `nullOnDelete`, and the image path already uses the public disk.
- The product templates already emit `/storage/{image_path}`, so the observed failure is the missing storage symlink; do not add a redundant image URL test that passes before the fix.
- The database deletion and filesystem deletion are not one atomic transaction; delete the stored image only after the product row deletion succeeds, and surface filesystem failures rather than silently reporting success.
