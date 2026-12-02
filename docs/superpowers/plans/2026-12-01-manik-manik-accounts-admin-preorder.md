# Manik-Manik Accounts, Admin, and Pre-order Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add customer accounts, protected admin management, transactional ready-stock order status changes, and per-unit custom pre-order details while preserving guest checkout.

**Architecture:** Keep the existing Laravel Blade/session-cart application and add focused controllers, middleware, models, and migrations. Persist each custom pre-order unit as a private-photo customization record; use a transactional order-status service to apply stock changes exactly once. Admin configuration stores the store WhatsApp number, which is shown on the existing order confirmation page.

**Tech Stack:** PHP 8.3+, Laravel 13, Blade, MySQL in production, SQLite for tests, PHPUnit, Vite/Tailwind.

**Spec:** `docs/superpowers/specs/2026-12-01-manik-manik-accounts-admin-preorder-design.md`

## Global Constraints

- “Checkout tamu tetap berfungsi dan pesanan lama tanpa akun tetap valid.”
- “Jumlah unit pre-order tidak memiliki batas bisnis tetap; kapasitas request dan database tetap menjadi batas teknis.”
- “Setiap unit memiliki satu foto referensi wajib (JPEG/PNG/WebP, maksimal 5 MB) dan deskripsi desain wajib.”
- “Foto disimpan privat, hanya dapat dilihat admin dan pemilik pesanan yang terautentikasi, tidak diakses sebagai file publik.”
- “Migrasi harus non-destruktif, kompatibel dengan MySQL produksi dan SQLite pengujian, serta mempertahankan seluruh tabel dan pesanan yang ada.”
- “`confirmed` berarti admin menerima pesanan setelah konfirmasi manual; bukan bukti pembayaran otomatis.”
- Jangan menambahkan payment gateway, email verification, password reset email, atau penghapusan permanen produk.
- Jangan menerima role, harga, status, maupun jumlah unit custom yang dipercaya dari input browser; hitung dan validasi di server.
- Jangan menaruh kredensial admin di source; baca `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` dari konfigurasi environment dan hash password.

## Review Focus

- Sesi keranjang lama yang berisi quantity pre-order lebih dari satu harus dinormalisasi menjadi satu unit awal saat checkout; test di Task 4 akan memastikan jumlah custom hanya dipilih melalui kartu unit.
- Foto atau deskripsi yang hilang/salah pada salah satu unit harus menolak seluruh checkout tanpa order parsial atau file orphan; test di Task 4.
- Request transisi yang diputar ulang tidak boleh mengurangi atau mengembalikan stok dua kali; Task 5 menguji penolakan transisi ulang. Verifikasi konkurensi row-lock dilakukan pada MySQL karena pengujian SQLite tidak membuktikan perilaku lock produksi.
- Konfigurasi admin kosong atau email/password tidak valid tidak boleh membuat akun admin dengan kredensial fallback; test di Task 2.
- Pengguna lain dan guest tidak boleh mengambil foto privat atau melihat order akun pelanggan; test di Task 2 dan Task 4.

---

## File Map

| File | Responsibility |
|---|---|
| `database/migrations/2026_12_01_000004_add_role_to_users_table.php` | Add `users.role`, defaulting to `customer`. |
| `database/migrations/2026_12_01_000005_add_order_ownership_and_availability_snapshot.php` | Add nullable `orders.user_id` and the order-item availability snapshot; backfill existing rows when a product is still linked. |
| `database/migrations/2026_12_01_000006_create_order_item_customizations_table.php` | Persist one required description/photo pair per custom pre-order unit. |
| `database/migrations/2026_12_01_000007_create_store_settings_table.php` | Persist admin-managed store settings, including WhatsApp number. |
| `app/Models/User.php`, `app/Models/Order.php`, `app/Models/OrderItem.php` | Add role/order/customization relationships and the availability snapshot cast. |
| `app/Models/OrderItemCustomization.php`, `app/Models/StoreSetting.php` | Represent custom unit details and store settings. |
| `config/admin.php`, `.env.example`, `database/seeders/AdminSeeder.php`, `database/seeders/DatabaseSeeder.php` | Load admin seed credentials from environment and seed the configured admin without a default password. |
| `app/Http/Controllers/Auth/RegisteredUserController.php`, `AuthenticatedSessionController.php` | Register, authenticate, regenerate/invalidate sessions, and throttle login attempts. |
| `resources/views/auth/register.blade.php`, `login.blade.php` | Accessible customer registration and login forms. |
| `resources/views/layouts/app.blade.php` | Show the appropriate login, account, admin, cart, and logout navigation links for the current visitor. |
| `app/Http/Controllers/CustomerOrderController.php`, `resources/views/account/orders/index.blade.php`, `show.blade.php` | List and show only orders belonging to the signed-in customer. |
| `app/Http/Middleware/EnsureUserIsAdmin.php`, `bootstrap/app.php` | Protect admin routes by role using a registered middleware alias. |
| `app/Http/Controllers/Admin/DashboardController.php` | Show product/order summary and missing WhatsApp configuration warning. |
| `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/products/*` | Create, edit, activate/deactivate products; do not expose permanent deletion. |
| `app/Http/Controllers/Admin/StoreSettingController.php`, `resources/views/admin/settings/edit.blade.php` | Validate and update the store WhatsApp number. |
| `app/Http/Controllers/CheckoutController.php`, `app/Http/Controllers/CartController.php` | Preserve guest checkout while deriving custom pre-order quantities from per-unit forms and storing authenticated ownership. |
| `resources/views/checkout/create.blade.php`, `resources/views/orders/confirmation.blade.php`, `resources/views/cart/index.blade.php`, `resources/views/products/show.blade.php` | Render one default custom unit, add-unit control, matching cart language, and success contact link. |
| `resources/js/checkout-preorder.js`, `resources/js/app.js` | Add accessible per-product unit cards and keep displayed quantities/subtotals in sync. |
| `app/Http/Controllers/OrderCustomizationPhotoController.php` | Stream private reference photos only after owner/admin authorization. |
| `app/Http/Controllers/Admin/OrderController.php`, `resources/views/admin/orders/*` | List/show orders and submit allowed status transitions. |
| `app/Services/OrderStatusService.php` | Validate status transitions and apply stock decrement/restoration atomically. |
| `routes/web.php` | Add named auth, account, admin, and private-photo routes. |
| `tests/Feature/OrderDataModelTest.php` | Verify relations, nullable legacy ownership, and customization/settings persistence. |
| `tests/Feature/AuthenticationTest.php`, `CustomerOrderTest.php`, `AdminAccessTest.php` | Cover customer accounts, admin setup, route authorization, and order privacy. |
| `tests/Feature/AdminProductTest.php`, `StoreSettingTest.php`, `AdminOrderTest.php` | Cover admin CRUD/settings and status/stock management. |
| `tests/Feature/CheckoutPreorderTest.php` | Cover per-unit validation, secure file storage, guest/account checkout, and confirmation. |

---

### Task 1: Adding Order and Store Data Foundation

**Files:**
- Create: `database/migrations/2026_12_01_000004_add_role_to_users_table.php`
- Create: `database/migrations/2026_12_01_000005_add_order_ownership_and_availability_snapshot.php`
- Create: `database/migrations/2026_12_01_000006_create_order_item_customizations_table.php`
- Create: `database/migrations/2026_12_01_000007_create_store_settings_table.php`
- Create: `app/Models/OrderItemCustomization.php`
- Create: `app/Models/StoreSetting.php`
- Modify: `app/Models/User.php`
- Modify: `app/Models/Order.php`
- Modify: `app/Models/OrderItem.php`
- Test: `tests/Feature/OrderDataModelTest.php`

**Interfaces:**
- Produces: `User::orders(): HasMany`, `Order::user(): BelongsTo`, `OrderItem::customizations(): HasMany`, `OrderItemCustomization::orderItem(): BelongsTo`, and `StoreSetting::valueFor(string $key): ?string` / `StoreSetting::setValue(string $key, string $value): void`.
- `order_items.availability` is nullable for legacy rows and is set to `ready_stock` or `preorder` on new orders. Backfill existing rows from linked products where possible; leave it null for deleted/unlinked products.
- Customization rows contain `order_item_id`, `unit_number` (one-based), `description`, and `reference_photo_path`; enforce unique `(order_item_id, unit_number)`.

- [ ] **Step 1: Write failing schema/model tests** asserting customer/admin role default, nullable order ownership, legacy item availability compatibility, and model relationship round-trips for settings and unit customizations.
- [ ] **Step 2: Run the targeted tests and confirm they fail** because the new columns/tables and relationships do not exist.

Run: `php artisan test --filter=OrderDataModelTest`
Expected: FAIL on missing schema/relationships.

- [ ] **Step 3: Add the four additive migrations and model relationships.** Keep legacy ownership and snapshots nullable; backfill availability for still-linked products without dropping or rewriting existing order records.
- [ ] **Step 4: Run the targeted tests and confirm they pass.**

Run: `php artisan test --filter=OrderDataModelTest`
Expected: PASS, including a guest/legacy order with null `user_id` and null snapshot.

---

### Task 2: Building Customer Accounts and Admin Seed Identity

**Files:**
- Create: `config/admin.php`
- Create: `database/seeders/AdminSeeder.php`
- Create: `app/Http/Controllers/Auth/RegisteredUserController.php`
- Create: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- Create: `app/Http/Controllers/CustomerOrderController.php`
- Create: `resources/views/auth/register.blade.php`
- Create: `resources/views/auth/login.blade.php`
- Create: `resources/views/account/orders/index.blade.php`
- Create: `resources/views/account/orders/show.blade.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `.env.example`
- Modify: `database/seeders/DatabaseSeeder.php`
- Modify: `database/factories/UserFactory.php`
- Modify: `routes/web.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/AuthenticationTest.php`
- Test: `tests/Feature/CustomerOrderTest.php`

**Interfaces:**
- Produces routes `login`, `register`, `logout`, `account.orders.index`, and `account.orders.show`.
- Registration accepts only `name`, `email`, `password`, and `password_confirmation`; it always creates `role=customer`.
- `AdminSeeder` consumes `config('admin.name')`, `config('admin.email')`, and `config('admin.password')`; it must fail clearly if any are absent and must store the password hashed. It creates/updates only the configured admin identity.
- `CustomerOrderController` scopes both list and detail queries by `auth()->id()`; it never relies on a client-supplied user ID.

- [ ] **Step 1: Write failing tests** for public registration role injection, valid/invalid login, session regeneration and logout invalidation, login throttling, missing admin configuration, hashed seeded password, customer/guest order isolation, and role-aware navigation.
- [ ] **Step 2: Run the targeted tests and confirm they fail.**

Run: `php artisan test --filter=AuthenticationTest`
Expected: FAIL because auth routes/controllers/seed configuration are absent.

- [ ] **Step 3: Implement config-backed admin seeding and account routes/controllers/views.** Keep `role` out of public fillable input; use Laravel session authentication and a bounded login throttle.
- [ ] **Step 4: Implement customer order list/detail with server-side ownership scoping, and update the shared navigation for guest, customer, and admin states.**
- [ ] **Step 5: Run the account tests and confirm they pass.**

Run: `php artisan test --filter="AuthenticationTest|CustomerOrderTest"`
Expected: PASS; an authenticated user cannot read another user's order, and guest orders remain unowned.

---

### Task 3: Creating Protected Admin Product and Store Settings

**Files:**
- Create: `app/Http/Middleware/EnsureUserIsAdmin.php`
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `app/Http/Controllers/Admin/ProductController.php`
- Create: `app/Http/Controllers/Admin/StoreSettingController.php`
- Create: `resources/views/admin/dashboard.blade.php`
- Create: `resources/views/admin/products/index.blade.php`
- Create: `resources/views/admin/products/create.blade.php`
- Create: `resources/views/admin/products/edit.blade.php`
- Create: `resources/views/admin/settings/edit.blade.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminAccessTest.php`
- Test: `tests/Feature/AdminProductTest.php`
- Test: `tests/Feature/StoreSettingTest.php`

**Interfaces:**
- Produces middleware alias `admin`; all `/admin/*` routes require both `auth` and `admin`.
- Produces named routes `admin.dashboard`, `admin.products.*`, and `admin.settings.edit/update`.
- Product deactivation is a status change (`is_active=false`), not a delete route. Store settings expose `whatsapp_number`, validated before saving and normalized for later `wa.me` links.

- [ ] **Step 1: Write failing tests** proving guest/customer denial and admin access, product create/edit/activate/deactivate behavior, product image validation, permanent-delete route absence, and WhatsApp setting format validation.
- [ ] **Step 2: Run the targeted tests and confirm they fail.**

Run: `php artisan test --filter="AdminAccessTest|AdminProductTest|StoreSettingTest"`
Expected: FAIL because admin routes and handlers are absent.

- [ ] **Step 3: Register the admin middleware alias and define protected routes.** Ensure ordinary customers receive 403 and unauthenticated visitors are sent through the existing login flow.
- [ ] **Step 4: Implement product management and settings forms.** Continue using the public disk for storefront product images; do not allow permanent deletion.
- [ ] **Step 5: Implement the dashboard summary and visible warning when the WhatsApp number is unset.**
- [ ] **Step 6: Run the targeted tests and confirm they pass.**

Run: `php artisan test --filter="AdminAccessTest|AdminProductTest|StoreSettingTest"`
Expected: PASS; only an admin can change catalog/store settings.

---

### Task 4: Adding Per-Unit Custom Pre-order Checkout

**Files:**
- Create: `app/Http/Controllers/OrderCustomizationPhotoController.php`
- Create: `resources/js/checkout-preorder.js`
- Modify: `app/Http/Controllers/CartController.php`
- Modify: `app/Http/Controllers/CheckoutController.php`
- Modify: `resources/js/app.js`
- Modify: `resources/views/products/show.blade.php`
- Modify: `resources/views/cart/index.blade.php`
- Modify: `resources/views/checkout/create.blade.php`
- Modify: `resources/views/orders/confirmation.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CheckoutPreorderTest.php`
- Test: `tests/Feature/CartTest.php`
- Test: `tests/Feature/CheckoutTest.php`

**Interfaces:**
- Checkout input shape: `preorder_units[productId][unitNumber][description]` and `preorder_units[productId][unitNumber][reference_photo]`; unit numbers are one-based and must be contiguous.
- A custom pre-order cart line represents one starting unit. Its unit count is selected at checkout using “Tambah unit”; the server derives `order_items.quantity` from the submitted unit records. Ready-stock cart quantity behavior remains unchanged.
- Each valid unit creates one `OrderItemCustomization`; uploaded images go to Laravel's private `local` disk under `order-references/`.
- The existing confirmation route remains public and displays the order number plus configured store WhatsApp link. Normalize the stored number to digits for `https://wa.me/{digits}` and URL-encode a message containing the order number.
- Private photo route: `order-customizations.photo`; allow the owning authenticated customer or admin, never expose a public storage URL.

- [ ] **Step 1: Write failing checkout tests** for one default pre-order unit, normalization of a legacy cart quantity greater than one, multiple posted unit records, required description/photo, invalid MIME/oversized files, missing/inactive products, ready-stock checkout without custom details, guest/account ownership, owner/admin-only photo delivery, and WhatsApp confirmation.
- [ ] **Step 2: Write failing cart tests** proving pre-order cart lines remain one starting unit and ready-stock quantities keep their existing limits.
- [ ] **Step 3: Run the targeted tests and confirm they fail.**

Run: `php artisan test --filter="CheckoutPreorderTest|CartTest|CheckoutTest"`
Expected: FAIL for missing customization persistence and behavior.

- [ ] **Step 4: Update cart/product views and `CartController` so custom pre-orders start as one cart line.** Hide the independent quantity editor for pre-orders, enforce/normalize a pre-order cart quantity of one in cart and checkout handlers (including old session data), and explain that unit count is chosen in checkout; retain current ready-stock quantity controls.
- [ ] **Step 5: Implement checkout unit-card markup and `checkout-preorder.js`.** Render one card per custom pre-order line, require photo and description on every card, append accessible cards with “Tambah unit”, and keep displayed unit count/subtotal synchronized. Keep ready-stock forms and totals unchanged.
- [ ] **Step 6: Validate nested unit data and save customizations with checkout.** Persist order, item snapshots, customization records, and uploaded files as one failure-safe operation; clean up any stored files if the database transaction fails. Do not clear the session cart on validation or storage failure.
- [ ] **Step 7: Add authorized private-photo delivery and confirmation WhatsApp link.** A guest confirmation must not expose customer personal information or photo URLs.
- [ ] **Step 8: Run focused feature tests and build frontend assets.**

Run: `php artisan test --filter="CheckoutPreorderTest|CartTest|CheckoutTest"`
Expected: PASS; invalid unit data creates neither a partial order nor a leftover uploaded file.

Run: `npm run build`
Expected: Vite build succeeds with the unit-card script included.

---

### Task 5: Managing Orders and Transactional Stock Transitions

**Files:**
- Create: `app/Services/OrderStatusService.php`
- Create: `app/Http/Controllers/Admin/OrderController.php`
- Create: `resources/views/admin/orders/index.blade.php`
- Create: `resources/views/admin/orders/show.blade.php`
- Modify: `app/Models/Order.php`
- Modify: `app/Models/OrderItem.php`
- Modify: `app/Models/OrderItemCustomization.php`
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/CustomerOrderController.php`
- Modify: `resources/views/account/orders/show.blade.php`
- Test: `tests/Feature/AdminOrderTest.php`
- Test: `tests/Feature/CustomerOrderTest.php`

**Interfaces:**
- `OrderStatusService::transition(Order $order, string $nextStatus): Order` locks the order and involved products, validates the allowed transition, and applies stock changes in the same database transaction.
- Allowed transitions: `pending_confirmation → confirmed|cancelled`; `confirmed → processing|cancelled`; `processing → shipped|cancelled`; `shipped → completed`. `completed` and `cancelled` are terminal.
- Confirmation decrements only items whose persisted availability snapshot is `ready_stock`. Insufficient stock fails the entire transition. Cancellation from `confirmed` or `processing` restores those quantities exactly once; cancellation before confirmation and all pre-order items do not change stock.
- Admin order details show status actions, contact information, each custom unit description, and its protected photo link. Customer details show only their own order and custom-unit details.

- [ ] **Step 1: Write failing tests** for the complete valid transition graph, invalid/terminal transitions, ready-stock decrement on confirmation, atomic failure on insufficient stock, cancellation restoration exactly once, pre-order no-stock behavior, and custom details shown to admin/order owner.
- [ ] **Step 2: Run the targeted tests and confirm they fail.**

Run: `php artisan test --filter="AdminOrderTest|CustomerOrderTest"`
Expected: FAIL because status-management routes/service are absent.

- [ ] **Step 3: Implement `OrderStatusService::transition`.** Use a database transaction, lock the order before checking its current status, lock affected products in stable ID order, and rely on the transition graph to prevent duplicate stock application.
- [ ] **Step 4: Implement protected admin order list/detail/status actions and render unit customization records.**
- [ ] **Step 5: Render customer order details with the existing ownership-scoped query and authorized private photo route.**
- [ ] **Step 6: Run targeted tests and the full suite.**

Run: `php artisan test --filter="AdminOrderTest|CustomerOrderTest"`
Expected: PASS; stock changes and order status commit together or neither commits.

Run: `php artisan test`
Expected: PASS for all existing and new tests, including the original guest checkout behavior.

Run: `vendor/bin/pint --test`
Expected: PASS with no formatting changes required.

---

## Final Verification

- Run all migrations against the SQLite test database and the configured MySQL development database; verify pre-existing orders remain readable.
- Run `php artisan test` and `vendor/bin/pint --test`.
- Run `npm run build`.
- Manually exercise the desktop/mobile checkout: one initial unit, add-unit control, correct subtotal, visible per-field validation, and image uploads.
- Manually verify guest checkout, customer-owned order history, customer/admin private-photo permissions, admin product deactivation, WhatsApp configuration, and ready-stock transitions.
- Against MySQL, verify two overlapping status requests for the same order cannot apply the same stock transition twice.
- Configure `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` in local `.env` before running `php artisan db:seed`; never publish real credentials.
