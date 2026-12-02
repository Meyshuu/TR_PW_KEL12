# Direct Pre-order Form Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the public Pre-order menu open a direct custom-order form with per-unit references, then have the admin confirm price through WhatsApp.

**Architecture:** Keep `GET /preorder` but replace its catalog with a public form and add `POST /preorder` for custom requests. Persist each request as an order with a generic **Produk Custom** item, unit customizations, and null unquoted amounts; keep existing product/cart checkout unchanged.

**Tech Stack:** Laravel 13, Blade, Eloquent, PHPUnit, existing Vite/Tailwind setup.

**Spec:** `docs/superpowers/specs/2026-12-02-direct-preorder-form-design.md`

## Global Constraints

- The Pre-order page has no product catalog or product selector.
- Each requested unit requires a description and a JPEG, PNG, or WebP reference photo (maximum 5 MB).
- An unquoted amount is `null`, never zero.
- The admin contacts the customer through WhatsApp; no in-panel quote entry or payment flow is added.
- Ready-stock catalog and existing product-specific/cart checkout behavior remain available.

## Review Focus

- A direct visit to `/preorder` works without a cart or active preorder products; the form still appears.
- Missing, malformed, or non-sequential unit data is rejected without creating an order or leaving uploaded files behind.
- Upload count and file type/size limits are enforced for the complete custom request.
- Existing product-specific preorder and ready-stock checkout continue to work after sharing validation logic.
- Unquoted prices are shown as pending, not rendered as `Rp 0,00`, across admin, confirmation, and customer order pages.

---

### Task 1: Allow unquoted custom order amounts

**Files:**
- Create: `database/migrations/2026_12_02_015742_allow_unquoted_order_amounts.php`
- Test: `tests/Feature/PreorderRequestTest.php`

**Interfaces:**
- Produces: `orders.subtotal` and `order_items.unit_price` accept `null`; existing numeric values remain unchanged.

- [x] **Step 1: Write a failing test** that creates an order with `subtotal => null` and an order item with `unit_price => null`, then asserts both values persist as null.
- [x] **Step 2: Run the focused test** with `php artisan test --filter=PreorderRequestTest`; verify it fails because the existing schema requires numeric amounts.
- [x] **Step 3: Add a migration** making only `orders.subtotal` and `order_items.unit_price` nullable. Preserve existing rows and leave product prices unchanged.
- [x] **Step 4: Run the focused test** with `php artisan test --filter=PreorderRequestTest`; verify the null amounts persist.

### Task 2: Add the direct custom pre-order request form and submission

**Files:**
- Create: `app/Http/Controllers/PreorderRequestController.php`
- Create: `app/Services/PreorderUnitValidator.php`
- Create: `app/Services/OrderNumberGenerator.php`
- Modify: `app/Http/Controllers/CheckoutController.php`
- Modify: `routes/web.php`
- Create: `resources/views/preorders/_unit-fields.blade.php`
- Modify: `resources/views/checkout/create.blade.php`
- Modify: `resources/views/products/preorders.blade.php`
- Test: `tests/Feature/PreorderRequestTest.php`
- Regression test: `tests/Feature/CheckoutPreorderTest.php`

**Interfaces:**
- Keeps: `GET /preorder`, named `products.preorders`, now handled by `PreorderRequestController::create(): View`.
- Produces: `POST /preorder`, named `preorders.store`, handled by `PreorderRequestController::store(Request): RedirectResponse`.
- Produces: `PreorderUnitValidator::validate(Request $request, array $groupKeys): array`, returning validated units grouped by their submitted key. Existing checkout passes product IDs; the direct form passes `['custom']`.
- Produces: `OrderNumberGenerator::generate(): string`, used by both order-creation flows to keep unique-number generation consistent.

- [x] **Step 1: Add a failing GET test** asserting `/preorder` returns the direct form, includes the first unit's photo/description fields and contact fields, and does not render seeded product cards or require cart contents.
- [x] **Step 2: Add a failing POST test** submitting two custom units with descriptions/photos and valid contact data without a session cart. Assert it redirects to confirmation and persists one order with null subtotal, one `Produk Custom` item with null `product_id`/`unit_price`, quantity `2`, `preorder` availability, and two unit customizations. Also verify authenticated requests retain user ownership and leave an existing cart unchanged.
- [x] **Step 3: Add failing validation tests** for missing descriptions/photos, invalid image types/sizes, non-sequential units, and a request exceeding `max_file_uploads`; assert no order or files remain after rejection. Existing checkout tests cover oversized image rejection through the shared validator.
- [x] **Step 4: Run `php artisan test --filter=PreorderRequestTest`** and confirm the new cases fail for the missing direct-form behavior.
- [x] **Step 5: Extract shared order helpers**. Move unit validation to `PreorderUnitValidator::validate()` while preserving existing rules: nonblank description up to 2,000 characters, image MIME `jpg,jpeg,png,webp`, maximum 5,120 KB per image, sequential unit numbering, exact expected group keys, and total units not above `max_file_uploads`. Move the existing unique order-number loop to `OrderNumberGenerator::generate()` and update `CheckoutController` to use both services.
- [x] **Step 6: Implement the direct form and submission**. Extract the repeated per-unit controls into `preorders/_unit-fields.blade.php` and use it in both checkout and the direct form. Keep the existing `data-unit-*` hooks and `resources/js/checkout-preorder.js` behavior, with group key `custom` for this request. Validate contact fields using the checkout constraints; store photos on the `local` disk under `order-references`; remove stored files if order persistence fails. Associate the order with the signed-in user when present, but do not require authentication or read/clear the cart.
- [x] **Step 7: Re-run `php artisan test --filter=PreorderRequestTest` and `php artisan test --filter=CheckoutPreorderTest`**; verify new request cases and existing cart-based preorder behavior pass.

### Task 3: Display pending price and WhatsApp confirmation

**Files:**
- Modify: `resources/views/orders/confirmation.blade.php`
- Modify: `resources/views/admin/orders/show.blade.php`
- Modify: `resources/views/account/orders/index.blade.php`
- Modify: `resources/views/account/orders/show.blade.php`
- Test: `tests/Feature/PreorderRequestTest.php`
- Test: `tests/Feature/AdminOrderTest.php`
- Test: `tests/Feature/CustomerOrderTest.php`

**Interfaces:**
- Consumes: unquoted orders/items have null amount values; existing priced orders retain numeric values.
- Produces: all order views render a pending-price message instead of formatting null amounts as zero.

- [x] **Step 1: Add failing view tests** for an unquoted custom request in confirmation, admin detail, and authenticated customer list/detail pages. Assert the pending-price/WhatsApp message is visible and `Rp 0,00` is absent.
- [x] **Step 2: Run the focused feature tests** and verify the new assertions fail against the existing numeric-only displays.
- [x] **Step 3: Update the views** to branch on null amounts. Confirmation explains that the admin will confirm the price through WhatsApp; admin/customer views show the price is pending. Preserve normal subtotal and unit-price formatting for existing priced orders.
- [x] **Step 4: Run `php artisan test --filter=PreorderRequestTest`, `php artisan test --filter=AdminOrderTest`, and `php artisan test --filter=CustomerOrderTest`**; verify all pending and priced-order cases pass.

### Task 4: Final verification

- [x] **Step 1: Run `php artisan test`**; verify the complete suite passes (83 tests, 401 assertions).
- [x] **Step 2: Run `vendor/bin/pint --test`**; verify formatting passes.
- [x] **Step 3: Run `npm run build` only if a bundled asset changed**; no bundled assets changed, so the build was not needed.

## Self-review

- Spec goals map to Task 2 (direct form/request creation) and Task 3 (pending-price presentation).
- Existing custom unit validation and checkout behavior are protected by Task 2 regression tests.
- Null amounts are represented explicitly by Task 1, avoiding a misleading zero-price sentinel.
- No quote-entry, payment, catalog-selector, or authentication work is included.
- This workspace is not a Git repository; implementation will be performed natively in the current folder and no commits are planned.
