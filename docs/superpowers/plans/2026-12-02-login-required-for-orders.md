# Login Required for Orders Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Require authentication before customers can use the cart, checkout, or submit a direct pre-order request.

**Architecture:** Keep product browsing and the pre-order information page public, but show guests login/register prompts instead of transaction controls. Apply Laravel's existing `auth` middleware to every cart route, checkout route, and the direct pre-order submission route; preserve the session cart and existing authenticated flows.

**Tech Stack:** Laravel 13, Blade, PHPUnit, existing session cart and authentication.

**Spec:** `docs/superpowers/specs/2026-12-02-login-required-for-orders-design.md`

## Global Constraints

- Guests may browse products and view pre-order information.
- Guests cannot view or change the cart, enter checkout, or submit a direct pre-order request.
- Guests must see login/register links instead of active transaction controls on product and pre-order pages.
- Existing session cart contents are preserved; protected POST actions are not automatically replayed after authentication.
- New orders remain associated with the authenticated customer; existing guest orders remain unchanged.

## Review Focus

- **Guest cart/checkout requests:** all protected methods redirect to login without changing the session cart or creating an order; cover in Task 1.
- **Guest pre-order submission:** reject before validation/storage and leave no order or uploaded files; cover in Task 1.
- **Guest transaction controls:** product and pre-order pages show login/register links without exposing transaction forms; cover in Task 2.
- **Authenticated behavior:** existing ready-stock, product-specific pre-order, and direct pre-order flows still work, including account ownership; cover in Tasks 1 and 2.
- **Public browsing:** catalog and pre-order information remain reachable as a guest; cover in Task 2.

---

### Task 1: Protect cart, checkout, and pre-order submission routes

**Files:**
- Modify: `routes/web.php`
- Test: `tests/Feature/CartTest.php`
- Test: `tests/Feature/CheckoutTest.php`
- Test: `tests/Feature/CheckoutPreorderTest.php`
- Test: `tests/Feature/PreorderRequestTest.php`

**Interfaces:**
- Consumes: Existing `auth` middleware and current route names.
- Produces: Authentication-protected cart GET/POST/PATCH/DELETE routes, checkout GET/POST routes, and `preorders.store`; public product browsing, pre-order GET, and order confirmation remain unchanged.

- [x] **Step 1: Add failing guest-access tests** for `GET /cart`, cart item POST/PATCH/DELETE, checkout GET/POST, and pre-order POST. Assert redirects to `route('login')`; assert cart state, database orders, and stored files are unchanged.
- [x] **Step 2: Run the focused tests** in `CartTest`, `CheckoutTest`, and `PreorderRequestTest`; confirm the new guest-access cases fail before route protection.
- [x] **Step 3: Protect the routes** with the existing `auth` middleware. Keep `GET /preorder`, product browsing, and order confirmation public.
- [x] **Step 4: Update existing cart and checkout tests** to authenticate customer requests, retaining explicit guest tests for the new redirects and preserving tests for customer ownership.
- [x] **Step 5: Run `php artisan test tests/Feature/CartTest.php tests/Feature/CheckoutTest.php tests/Feature/CheckoutPreorderTest.php tests/Feature/PreorderRequestTest.php`**; confirmed protected guest requests and authenticated purchase flows pass (43 tests, 224 assertions).

### Task 2: Show authentication prompts to guests

**Files:**
- Modify: `resources/views/products/show.blade.php`
- Modify: `resources/views/products/preorders.blade.php`
- Test: `tests/Feature/CartTest.php`
- Test: `tests/Feature/PreorderRequestTest.php`

**Interfaces:**
- Consumes: Public product/pre-order GET routes and the protected cart/pre-order POST routes from Task 1.
- Produces: Guest views with login/register calls to action and authenticated views with their existing transaction forms.

- [x] **Step 1: Add failing view tests** asserting guests can still browse, but product details show login/register links instead of add-to-cart controls and the pre-order page shows login/register links instead of the submission form.
- [x] **Step 2: Implement the guest/authenticated view branches** in the two Blade views. Keep current transaction forms unchanged for authenticated customers.
- [x] **Step 3: Run `php artisan test tests/Feature/CartTest.php tests/Feature/PreorderRequestTest.php`**; verified guest prompts, public browsing, and authenticated forms pass (24 tests, 117 assertions).

### Task 3: Final verification

- [x] **Step 1: Run `php artisan test`**; verified the complete suite passes (92 tests, 438 assertions).
- [x] **Step 2: Run `vendor/bin/pint --test`**; verified PHP formatting passes.
- [x] **Step 3: Confirm no JS/CSS assets changed**; skipped the frontend build because no bundled assets changed.

## Self-review

- All three transaction entry points are covered: cart, product checkout, and direct pre-order submission.
- Public browsing and pre-order information remain available to guests.
- Route-level middleware is the enforcement boundary; Blade prompts provide the matching user experience.
- The project folder is not a Git repository, so execution follows the previously approved native in-place workflow and creates no commits.
