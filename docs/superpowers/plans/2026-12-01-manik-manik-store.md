# Manik-Manik Store Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a responsive Indonesian bead shop with ready-stock and pre-order products, a session cart, and manual-confirmation checkout persisted in MySQL.

**Architecture:** Laravel Blade serves the storefront and forms. Products and orders use Eloquent/MySQL; the cart stays in the browser session. Order confirmation exposes only a random order number, subtotal, and pending status.

**Tech Stack:** PHP 8.4, Composer, Node.js 24/npm 11, Laravel version compatible with the installed PHP, Blade, MySQL, Laravel's scaffolded test runner.

**Spec:** [docs/superpowers/specs/2026-12-01-manik-manik-store-design.md](../specs/2026-12-01-manik-manik-store-design.md)

## Global Constraints

- Follow Laravel, Blade, and MySQL; determine the Laravel version from the available PHP/Composer.
- Use migrations and seeders for schema and sample catalog. Keep local DB credentials in `.env`, never source code.
- Use Laravel forms with CSRF, server-side validation, and accessible, mobile-friendly views.
- Store name, WhatsApp number, photos, prices, and sample products are replaceable placeholders.
- No payment gateway, customer accounts, admin panel, shipping automation, or order tracking.
- Shipping is excluded from subtotal and confirmed by the seller after an order.
- Pending orders do not reserve or automatically decrement ready stock; the seller handles confirmation and stock manually.
- The workspace is not currently a Git repository; omit commit steps.

## Review Focus

- **A product is inactive or deleted while a customer browses:** product detail/add-to-cart must reject it; test in Task 2 and Task 3.
- **A ready-stock order exceeds current stock at checkout:** create no order and retain the cart; test in Task 4.
- **A client tampers with submitted product price or subtotal:** calculate from database prices; test in Task 4.
- **A cart contains a deleted, inactive, or invalid-quantity item:** show an actionable validation error without creating an order; test in Task 3 and Task 4.
- **The cart is empty or a checkout POST is replayed:** reject an empty checkout; after success, the cleared cart prevents a replay from creating another order; test in Task 4.

---

### Task 1: Scaffold Laravel and product data

**Files:**
- Create: Laravel application skeleton in the workspace root
- Create: `app/Models/Product.php`
- Create: `database/migrations/*_create_products_table.php`
- Create: `database/seeders/ProductSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Modify: `.env.example`
- Test: `tests/Feature/ProductDataTest.php`

**Interfaces:**
- Produces `Product` with `name`, unique `slug`, `description`, `price`, nullable `image_path`, `availability` (`ready_stock` or `preorder`), nullable `stock_quantity`, nullable `preorder_note`, and `is_active`.
- Ready-stock products have non-negative `stock_quantity`; pre-orders may have `stock_quantity = null`.

- [ ] **Step 1: Create a Laravel project scaffold in a temporary `.laravel-scaffold` directory, merge its skeleton files into the workspace root without overwriting `docs`, and configure `.env.example` for MySQL database `manik_manik`.**

  Use the available PHP 8.4 and Composer. Keep database credentials only in the ignored local `.env`; do not commit secrets. The existing workspace contains the approved design document under `docs`, so preserve it while merging the scaffold. Install frontend dependencies with `npm install`.

- [ ] **Step 2: Write failing product-data tests.**

  `ProductDataTest` asserts migrations create all defined product fields and the seeder creates both `ready_stock` and `preorder` examples with replaceable placeholder content.

- [ ] **Step 3: Run `php artisan test --filter=ProductDataTest` and confirm the tests fail before implementation.**

- [ ] **Step 4: Add the product migration, `Product` model, product seeder, and `DatabaseSeeder` registration.**

  Use decimal prices, a unique slug, a boolean active flag, nullable stock for pre-orders, and the availability values in the interface above. Seed a small catalog with both availability types.

- [ ] **Step 5: Run `php artisan test --filter=ProductDataTest`, `npm run build`, and `php artisan migrate --seed` against the dedicated local MySQL database; confirm they pass.**

  Create the `manik_manik` database in phpMyAdmin first. Configure automated tests to use in-memory SQLite so feature tests do not require MySQL. Do not use a destructive `migrate:fresh` command against a user database.

### Task 2: Build the responsive product storefront

**Files:**
- Create: `app/Http/Controllers/ProductController.php`
- Create: `resources/views/layouts/app.blade.php`
- Create: `resources/views/products/index.blade.php`
- Create: `resources/views/products/show.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/ProductCatalogTest.php`

**Interfaces:**
- `ProductController::index(): View` lists active products.
- `ProductController::show(Product $product): View` shows an active product; inactive products return 404.
- Routes: `GET /` (`products.index`) and `GET /products/{product:slug}` (`products.show`).

- [ ] **Step 1: Write catalog tests** asserting the home page shows active product names and explicit ready-stock/pre-order labels, product detail shows its availability information, and inactive products return 404.
- [ ] **Step 2: Run `php artisan test --filter=ProductCatalogTest` and confirm it fails.**
- [ ] **Step 3: Implement the two routes, controller methods, and Blade views.**

  Use a warm neutral palette with restrained earth/pink accents, system fonts, semantic labels, visible keyboard focus, descriptive image alt text, and a responsive product grid. Provide a styled placeholder when `image_path` is empty; do not rely on emoji icons or remote assets.

- [ ] **Step 4: Run `php artisan test --filter=ProductCatalogTest` and confirm it passes.**

### Task 3: Implement the session cart

**Files:**
- Create: `app/Http/Controllers/CartController.php`
- Create: `resources/views/cart/index.blade.php`
- Modify: `resources/views/products/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CartTest.php`

**Interfaces:**
- `CartController::index(): View` displays cart lines and subtotal.
- `CartController::store(Request $request): RedirectResponse` adds a product and quantity.
- `CartController::update(Request $request, Product $product): RedirectResponse` updates a quantity.
- `CartController::destroy(Product $product): RedirectResponse` removes a line.
- Session key `cart` maps product IDs to positive integer quantities.
- Routes: `GET /cart` (`cart.index`), `POST /cart/items` (`cart.items.store`), `PATCH /cart/items/{product}` (`cart.items.update`), and `DELETE /cart/items/{product}` (`cart.items.destroy`).

- [ ] **Step 1: Write cart tests** for add/update/remove, database-derived prices and subtotal, positive quantity validation, missing/inactive products, rejecting ready-stock quantities above current stock (including combined additions), and allowing pre-orders without a stock count.
- [ ] **Step 2: Run `php artisan test --filter=CartTest` and confirm it fails.**
- [ ] **Step 3: Implement session-backed cart actions and the accessible cart view.**

  Store only product IDs and quantities in session; reload current product details and prices from the database for display. Do not trust client-supplied prices. Enforce ready-stock quantity limits for the combined cart quantity; pre-orders have no stock limit.

- [ ] **Step 4: Run `php artisan test --filter=CartTest` and confirm it passes.**

### Task 4: Persist manual-confirmation checkout

**Files:**
- Create: `app/Models/Order.php`
- Create: `app/Models/OrderItem.php`
- Create: `app/Http/Controllers/CheckoutController.php`
- Create: `database/migrations/*_create_orders_table.php`
- Create: `database/migrations/*_create_order_items_table.php`
- Create: `resources/views/checkout/create.blade.php`
- Create: `resources/views/orders/confirmation.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CheckoutTest.php`

**Interfaces:**
- `CheckoutController::create(): View` displays checkout fields for name, WhatsApp, address, and optional note.
- `CheckoutController::store(Request $request): RedirectResponse` validates input, rechecks product activity and ready stock, calculates subtotal from current database prices, creates an order and price/name snapshots for its items, and clears the cart on success.
- `CheckoutController::confirmation(string $orderNumber): View` shows only order number, subtotal, and `menunggu konfirmasi`; it does not expose customer PII.
- `Order` stores a unique random `order_number`, customer fields, `subtotal`, and status `pending_confirmation`.
- `OrderItem` stores nullable `product_id`, product-name and unit-price snapshots, and quantity.
- Routes: `GET /checkout` (`checkout.create`), `POST /checkout` (`checkout.store`), and `GET /orders/{orderNumber}/confirmation` (`orders.confirmation`).

- [ ] **Step 1: Write checkout tests** asserting valid data creates one pending order and item snapshots; subtotal excludes shipping; submitted prices are ignored; empty cart, invalid contact fields, inactive/missing products, and insufficient ready stock create no order; successful checkout clears the cart so a replay creates no second order; confirmation omits customer PII.
- [ ] **Step 2: Run `php artisan test --filter=CheckoutTest` and confirm it fails.**
- [ ] **Step 3: Implement order migrations/models, server-validated checkout, and confirmation views.**

  Persist order and item snapshots in a database transaction. Use Laravel CSRF protection. The confirmation view explains that the seller will contact the buyer through the submitted WhatsApp number to confirm shipping and payment instructions; shipping is not included in the subtotal.

- [ ] **Step 4: Run `php artisan test --filter=CheckoutTest` and confirm it passes.**
- [ ] **Step 5: Run `php artisan test` and confirm the full suite passes.**
- [ ] **Step 6: Run the app with `php artisan serve`, verify the seeded storefront, cart, checkout, and confirmation in a browser at desktop and 375px mobile width, then stop the server.**

  Verify MySQL configuration via `.env.example` documentation and confirm the migrated tables are visible when the local app is configured to a MySQL database.
