# Penjelasan Backend dan Frontend Toko Manik-Manik

Dokumen ini menjelaskan struktur dan alur aplikasi toko manik-manik berdasarkan implementasi saat ini. Aplikasi menggunakan halaman HTML yang dirender Laravel Blade; bukan aplikasi SPA dan tidak menyediakan REST API untuk fitur toko.

## 1. Ringkasan teknologi

| Area | Teknologi / komponen |
|---|---|
| Backend | PHP 8.3+, Laravel 13, controller, middleware, Eloquent, service |
| Database | MySQL/MariaDB dapat dipilih melalui konfigurasi Laravel; SQLite juga tersedia untuk test |
| Administrasi database | phpMyAdmin adalah alat GUI untuk mengelola MySQL, bukan bagian yang dipanggil langsung oleh aplikasi |
| Frontend | Laravel Blade, Tailwind CSS 4, Vite, JavaScript biasa |
| Autentikasi | Session Laravel, login/register, kolom `role` untuk customer/admin |
| Penyimpanan gambar | Disk `public` untuk foto produk; disk `local` untuk foto referensi pesanan |
| Test | PHPUnit melalui feature test Laravel |

Laravel membaca pengaturan koneksi database dari konfigurasi aplikasi dan environment. Kode aplikasi melakukan query melalui Eloquent/query builder; phpMyAdmin dapat dipakai untuk melihat data dan struktur, tetapi perubahan skema sebaiknya dilakukan lewat migration agar skema antar mesin tetap konsisten.

Alur request umumnya:

```mermaid
flowchart LR
    Browser --> Route["routes/web.php"]
    Route --> Middleware["auth / admin middleware"]
    Middleware --> Controller
    Controller --> Service["service bila ada"]
    Controller --> Model["Eloquent model"]
    Model --> Database[(MySQL / SQLite)]
    Controller --> Blade["resources/views"]
    Blade --> Browser
    Browser --> JavaScript["Vite + JavaScript"]
```

## 2. Struktur utama proyek

| Lokasi | Tanggung jawab |
|---|---|
| [`routes/web.php`](../routes/web.php) | URL, HTTP method, nama route, middleware, dan controller tujuan |
| [`app/Http/Controllers/`](../app/Http/Controllers/) | Menerima request, validasi input, memanggil model/service, lalu memilih response atau view |
| [`app/Http/Middleware/`](../app/Http/Middleware/) | Memeriksa role admin sebelum mengakses panel pengelola |
| [`app/Models/`](../app/Models/) | Representasi tabel, relasi Eloquent, mass assignment, dan casting tipe data |
| [`app/Services/`](../app/Services/) | Logika reusable, validasi unit pre-order, nomor pesanan, dan perubahan status/stok |
| [`database/migrations/`](../database/migrations/) | Riwayat dan definisi struktur tabel |
| [`database/seeders/`](../database/seeders/) | Data contoh produk dan akun admin dari konfigurasi environment |
| [`resources/views/`](../resources/views/) | Template halaman Blade |
| [`resources/js/`](../resources/js/) | JavaScript untuk interaksi unit pre-order |
| [`resources/css/app.css`](../resources/css/app.css) | Tailwind import, token warna, placeholder produk, dan aturan CSS khusus |
| [`bootstrap/app.php`](../bootstrap/app.php) | Registrasi alias middleware aplikasi, termasuk alias `admin` |

## 3. Backend

### 3.1 Route dan akses

Semua halaman toko menggunakan web routes Laravel, sehingga form yang mengubah data memakai proteksi CSRF dan session.

#### Halaman publik

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| GET | `/` | `products.index` | Katalog produk aktif ready stock |
| GET | `/products/{product:slug}` | `products.show` | Detail produk aktif |
| GET | `/preorder` | `products.preorders` | Halaman informasi/form pre-order; form transaksi hanya tampil setelah login |
| GET | `/orders/{orderNumber}/confirmation` | `orders.confirmation` | Ringkasan konfirmasi pesanan |
| GET/POST | `/login` | `login` | Form dan proses login |
| GET/POST | `/register` | `register` | Form dan proses pendaftaran pelanggan |

Halaman katalog dan detail produk dapat dilihat tanpa akun. Konfirmasi pesanan juga tetap dapat dibuka melalui nomor pesanan, tetapi tidak menampilkan nama, nomor WhatsApp, atau alamat pelanggan.

#### Route transaksi yang mewajibkan login

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| POST | `/preorder` | `preorders.store` | Menyimpan permintaan Produk Custom |
| GET | `/cart` | `cart.index` | Menampilkan isi keranjang |
| POST | `/cart/items` | `cart.items.store` | Menambahkan produk |
| PATCH | `/cart/items/{product}` | `cart.items.update` | Mengubah jumlah ready stock |
| DELETE | `/cart/items/{product}` | `cart.items.destroy` | Menghapus produk dari keranjang |
| GET | `/checkout` | `checkout.create` | Menampilkan form checkout |
| POST | `/checkout` | `checkout.store` | Membuat pesanan dari keranjang |
| GET | `/order-customizations/{customization}/photo` | `order-customizations.photo` | Menayangkan foto referensi setelah pemeriksaan pemilik/admin |
| POST | `/logout` | `logout` | Mengakhiri session login |

Route-route tersebut berada di dalam middleware `auth`. Jika tamu mengirim request langsung tanpa melalui tampilan, middleware tetap menolak dan mengarahkannya ke login. Isi keranjang yang sudah ada di session tidak dibuang oleh redirect tersebut.

#### Route pelanggan dan admin

Route akun pelanggan `/account/orders` dan `/account/orders/{order}` memerlukan login. Pelanggan hanya dapat melihat pesanan yang terhubung ke akunnya; permintaan detail pesanan milik orang lain menghasilkan 404.

Route `/admin/*` memerlukan login dan middleware `admin`. Alias itu menunjuk ke [`EnsureUserIsAdmin`](../app/Http/Middleware/EnsureUserIsAdmin.php), yang hanya mengizinkan user dengan `role = admin`.

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| GET | `/account/orders` | `account.orders.index` | Daftar pesanan milik pelanggan |
| GET | `/account/orders/{order}` | `account.orders.show` | Detail pesanan milik pelanggan |
| GET | `/admin` | `admin.dashboard` | Dashboard admin |
| GET | `/admin/products` | `admin.products.index` | Daftar produk |
| GET/POST | `/admin/products/create`, `/admin/products` | `admin.products.create`, `admin.products.store` | Form dan penyimpanan produk |
| GET/PUT | `/admin/products/{product}/edit`, `/admin/products/{product}` | `admin.products.edit`, `admin.products.update` | Form dan penyimpanan perubahan produk |
| PATCH/DELETE | `/admin/products/{product}/activation`, `/admin/products/{product}` | `admin.products.activation`, `admin.products.destroy` | Mengubah status aktif atau menghapus produk |
| GET | `/admin/orders` | `admin.orders.index` | Daftar pesanan |
| GET | `/admin/orders/{order}` | `admin.orders.show` | Detail pesanan untuk ditinjau |
| PATCH | `/admin/orders/{order}/status` | `admin.orders.status` | Memperbarui status pesanan |
| GET/PUT | `/admin/settings` | `admin.settings.edit`, `admin.settings.update` | Form dan penyimpanan pengaturan toko |

### 3.2 Login, register, dan role

- Pendaftaran menerima nama, email unik, dan password minimal 8 karakter yang harus dikonfirmasi.
- Password di-hash melalui cast `hashed` pada model [`User`](../app/Models/User.php); input role tidak tersedia pada form register, sehingga pelanggan tidak dapat mendaftarkan diri sebagai admin.
- Login memakai email/password, membatasi percobaan login dengan `throttle:5,1`, dan meregenerasi session setelah berhasil.
- Logout mengakhiri autentikasi, meng-invalidasi session, dan membuat ulang token CSRF.
- Role default user adalah `customer`. [`AdminSeeder`](../database/seeders/AdminSeeder.php) membuat atau memperbarui akun admin memakai `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` dari konfigurasi `admin`.
- Pesanan baru dari checkout maupun form pre-order menyimpan `user_id` pengguna yang sedang login.

### 3.3 Katalog dan pengelolaan produk

[`ProductController`](../app/Http/Controllers/ProductController.php) hanya menampilkan produk aktif dengan `availability = ready_stock` pada halaman utama. Detail produk memakai slug; produk nonaktif menghasilkan 404.

[`Admin\ProductController`](../app/Http/Controllers/Admin/ProductController.php) menyediakan daftar, tambah, ubah, aktif/nonaktif, dan hapus produk. Input divalidasi di server, antara lain harga non-negatif, slug unik, ketersediaan yang diizinkan, stok wajib untuk ready stock, dan foto JPEG/PNG/WebP maksimal 5 MB.

Foto produk disimpan pada disk `public` dalam folder `products`. Template membentuk URL dari `storage/...`, sehingga link storage Laravel perlu tersedia agar gambar dapat dilayani web server. Saat produk dihapus, controller juga mencoba menghapus file foto terkait.

### 3.4 Keranjang belanja

Keranjang disimpan di session Laravel yang diidentifikasi oleh cookie browser, dengan struktur sederhana berupa pasangan `product_id => quantity`; keranjang tidak menjadi tabel database tersendiri.

[`CartController`](../app/Http/Controllers/CartController.php):

1. Memvalidasi bentuk data session dan hanya memuat produk yang masih aktif.
2. Menghitung harga dari data produk di database, bukan harga kiriman browser.
3. Memeriksa stok ready stock saat produk ditambahkan atau jumlah diperbarui.
4. Menormalkan baris pre-order katalog menjadi satu unit awal; jumlah unit final diatur di checkout.
5. Menghapus item dari session saat pengguna memilih hapus.

### 3.5 Checkout produk dari keranjang

Halaman checkout menampilkan ringkasan harga database, form kontak, dan detail custom per unit untuk setiap produk katalog yang bertipe pre-order.

[`CheckoutController`](../app/Http/Controllers/CheckoutController.php) memproses checkout secara berurutan:

1. Memvalidasi nama, nomor WhatsApp, alamat, catatan, dan data unit pre-order.
2. Membuka transaksi database dan mengunci produk aktif dengan `lockForUpdate()`.
3. Memastikan produk masih tersedia dan stok ready stock cukup.
4. Menghitung subtotal menggunakan harga dari database dan membuat `orders` serta snapshot `order_items`.
5. Untuk produk pre-order katalog, menyimpan deskripsi dan foto tiap unit di `order_item_customizations`.
6. Menghapus foto yang baru diunggah apabila transaksi gagal, lalu melempar kembali error agar kegagalan tidak terlihat seperti sukses.
7. Mengosongkan session cart hanya setelah transaksi berhasil dan mengarahkan pengguna ke halaman konfirmasi.

Stok tidak langsung dikurangi ketika checkout dibuat. Pengurangan terjadi saat admin mengonfirmasi pesanan; dengan demikian perubahan stok final berada dalam alur status pesanan.

### 3.6 Form pre-order langsung

Form pada `/preorder` berbeda dari katalog pre-order produk. Pengguna yang login dapat mengirim permintaan generik **Produk Custom**, terdiri dari satu atau beberapa unit yang masing-masing wajib memiliki deskripsi dan foto referensi. Tamu tetap dapat membuka halaman informasi, tetapi melihat tautan Masuk/Daftar, bukan form transaksi.

[`PreorderRequestController`](../app/Http/Controllers/PreorderRequestController.php) membuat satu order dengan:

- `product_id = null`, karena belum dipilih produk katalog tertentu.
- `product_name = Produk Custom`.
- Jumlah item berdasarkan banyaknya unit yang dikirim.
- `subtotal = null` dan `unit_price = null`, bukan nol, karena harga akan ditentukan setelah admin meninjau desain.
- Satu record customization untuk setiap unit, berisi deskripsi dan lokasi foto.
- `user_id` akun pelanggan yang login.

Permintaan langsung tidak membaca ataupun mengosongkan keranjang. Harga dikonfirmasi manual oleh admin melalui WhatsApp; tidak ada pembayaran online atau panel penawaran harga dalam alur ini.

Validasi bersama berada di [`PreorderUnitValidator`](../app/Services/PreorderUnitValidator.php). Nomor unit harus berurutan dari 1, deskripsi wajib dan maksimal 2.000 karakter, foto wajib JPEG/PNG/WebP maksimal 5 MB, dan total file dibatasi oleh `max_file_uploads` PHP.

### 3.7 Status pesanan dan stok

[`OrderStatusService`](../app/Services/OrderStatusService.php) menjaga alur status berikut:

```text
pending_confirmation -> confirmed -> processing -> shipped -> completed
          |                 |             |
          +-> cancelled     +-> cancelled +-> cancelled
```

Status `completed` dan `cancelled` bersifat terminal. Perubahan status dan penyesuaian stok berjalan di transaksi database dengan row lock.

- Saat status berpindah menjadi `confirmed`, stok dikurangi hanya untuk item yang snapshot ketersediaannya `ready_stock`.
- Jika pesanan yang sudah dikonfirmasi/diproses dibatalkan sebelum dikirim, stok ready stock dikembalikan.
- Pre-order tidak mengubah stok.
- Snapshot `availability` pada item membuat keputusan stok tidak bergantung pada perubahan tipe produk di masa mendatang.

### 3.8 Foto referensi pesanan dan privasi

Foto referensi pre-order disimpan pada disk `local`, bukan disk publik. Link foto dilayani oleh [`OrderCustomizationPhotoController`](../app/Http/Controllers/OrderCustomizationPhotoController.php), yang memeriksa bahwa peminta adalah pemilik pesanan atau admin dan bahwa filenya masih ada. Response memakai cache privat/tidak disimpan.

Foto produk publik dan foto referensi pesanan memiliki tujuan berbeda: foto produk dapat ditampilkan katalog, sedangkan referensi desain berisi materi pesanan pelanggan dan hanya dibagikan melalui endpoint terotorisasi.

### 3.9 Dashboard dan pengaturan admin

- Dashboard menghitung jumlah produk, produk aktif, pesanan menunggu konfirmasi, dan memeriksa apakah nomor WhatsApp toko telah diatur.
- Admin mengelola produk, meninjau kontak/detail pesanan, dan mengubah status pesanan.
- Nomor WhatsApp toko disimpan pada tabel `store_settings` dengan key `whatsapp_number`, bukan di view atau kode tetap.
- [`StoreSettingController`](../app/Http/Controllers/Admin/StoreSettingController.php) memvalidasi nomor dan menyimpannya; halaman konfirmasi menggunakan nomor itu untuk membuat link `wa.me`.

## 4. Database dan hubungan data

Model utama ada di [`app/Models/`](../app/Models/) dan skemanya dibuat lewat migration.

```mermaid
erDiagram
    USERS o|--o{ ORDERS : owns
    ORDERS ||--|{ ORDER_ITEMS : contains
    PRODUCTS o|--o{ ORDER_ITEMS : snapshots
    ORDER_ITEMS ||--o{ ORDER_ITEM_CUSTOMIZATIONS : specifies

    USERS {
        bigint id PK
        string name
        string email
        string role
    }
    PRODUCTS {
        bigint id PK
        string name
        string slug UK
        decimal price
        string availability
        unsigned_int stock_quantity
        boolean is_active
        string image_path
    }
    ORDERS {
        bigint id PK
        string order_number UK
        bigint user_id FK
        decimal subtotal
        string status
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name
        decimal unit_price
        unsigned_int quantity
        string availability
    }
    ORDER_ITEM_CUSTOMIZATIONS {
        bigint id PK
        bigint order_item_id FK
        unsigned_int unit_number
        text description
        string reference_photo_path
    }
    STORE_SETTINGS {
        bigint id PK
        string setting_key UK
        text setting_value
    }
```

Tabel domain dan fungsinya:

| Tabel | Isi penting |
|---|---|
| `users` | Identitas login; kolom role membedakan customer dan admin |
| `products` | Nama, slug, deskripsi, harga, foto, tipe ketersediaan, stok, catatan pre-order, status aktif |
| `orders` | Nomor pesanan unik, pemilik akun opsional untuk data lama, kontak, alamat, catatan, subtotal, status |
| `order_items` | Snapshot nama/harga/kuantitas/ketersediaan saat pesanan dibuat; `product_id` dapat null untuk Produk Custom |
| `order_item_customizations` | Satu deskripsi/foto per unit custom; kombinasi item dan nomor unit unik |
| `store_settings` | Pengaturan toko berbentuk pasangan key/value, termasuk WhatsApp toko |

Relasi penting:

- Menghapus order menghapus item dan customization-nya melalui cascade.
- Jika produk dihapus, foreign key produk pada order item menjadi null; snapshot nama, harga, kuantitas, dan availability tetap tersimpan.
- `user_id` pada order nullable agar record order lama/legacy tetap dapat direpresentasikan; alur transaksi baru mewajibkan login.
- Migration nullable amount memungkinkan pesanan Produk Custom menunggu penawaran tanpa menyimpan nilai palsu `0`.

File migration berada di [`database/migrations/`](../database/migrations/). Migration baru perlu diterapkan pada database MySQL proyek dengan `php artisan migrate` jika belum berjalan.

## 5. Frontend

### 5.1 Render halaman dan navigasi

Template utama [`layouts/app.blade.php`](../resources/views/layouts/app.blade.php) mengatur bahasa halaman, viewport, metadata, judul, Vite assets, header, navigasi, skip link, dan footer. Navigasi menampilkan Masuk/Daftar untuk tamu; setelah login, link Pesanan Saya muncul dan link Panel Admin hanya muncul untuk role admin.

Frontend dibangun dengan Blade di server. Data produk, harga, dan pesanan dikirim controller ke view; browser tidak menjadi sumber kebenaran harga atau stok.

### 5.2 Halaman pelanggan

| View | Tampilan dan fungsi |
|---|---|
| [`products/index.blade.php`](../resources/views/products/index.blade.php) | Hero toko dan grid koleksi ready stock aktif |
| [`products/_card.blade.php`](../resources/views/products/_card.blade.php) | Kartu reusable: foto atau placeholder, harga, badge Ready stock/Pre-order, link detail |
| [`products/show.blade.php`](../resources/views/products/show.blade.php) | Foto, deskripsi, harga, stok/catatan pre-order, jumlah ready stock; tamu mendapat tautan login/daftar, pelanggan login mendapat kontrol keranjang |
| [`cart/index.blade.php`](../resources/views/cart/index.blade.php) | Isi keranjang, ubah jumlah, hapus item, subtotal dan link checkout; hanya untuk pengguna login |
| [`checkout/create.blade.php`](../resources/views/checkout/create.blade.php) | Ringkasan belanja, form kontak, detail unit pre-order katalog, subtotal yang diperbarui saat jumlah unit berubah |
| [`products/preorders.blade.php`](../resources/views/products/preorders.blade.php) | Informasi Produk Custom; form lengkap untuk pengguna login dan prompt login/daftar untuk tamu |
| [`orders/confirmation.blade.php`](../resources/views/orders/confirmation.blade.php) | Nomor/status pesanan, subtotal atau status harga pending, dan link WhatsApp toko bila tersedia |
| [`account/orders/index.blade.php`](../resources/views/account/orders/index.blade.php) | Daftar pesanan milik akun login |
| [`account/orders/show.blade.php`](../resources/views/account/orders/show.blade.php) | Rincian item, status, unit custom, dan link foto privat |
| [`auth/login.blade.php`](../resources/views/auth/login.blade.php) / [`auth/register.blade.php`](../resources/views/auth/register.blade.php) | Form login dan pendaftaran pelanggan |

Form perubahan data menggunakan method HTTP yang sesuai, menyertakan `@csrf`, dan menampilkan error validasi di halaman. Untuk route transaksi yang dibatasi, tombol/form transaksi tidak ditampilkan ke tamu; server tetap memeriksa autentikasi sebagai lapisan utama.

### 5.3 Panel admin

- [`admin/dashboard.blade.php`](../resources/views/admin/dashboard.blade.php): ringkasan angka dan navigasi pengelolaan.
- [`admin/products/index.blade.php`](../resources/views/admin/products/index.blade.php): daftar produk, status aktif, edit, aktif/nonaktif, hapus.
- [`admin/products/_form.blade.php`](../resources/views/admin/products/_form.blade.php): form create/edit reusable, termasuk upload gambar dan pilihan ready stock/pre-order.
- [`admin/orders/index.blade.php`](../resources/views/admin/orders/index.blade.php) dan [`admin/orders/show.blade.php`](../resources/views/admin/orders/show.blade.php): daftar/detail pesanan, informasi pelanggan, custom unit, harga pending, dan perubahan status.
- [`admin/settings/edit.blade.php`](../resources/views/admin/settings/edit.blade.php): konfigurasi nomor WhatsApp toko.

### 5.4 Interaksi JavaScript

[`resources/js/app.js`](../resources/js/app.js) mengimpor [`checkout-preorder.js`](../resources/js/checkout-preorder.js). Script tersebut memakai `data-*` hooks dari Blade untuk:

- Menambah atau menghapus kartu spesifikasi unit pre-order tanpa reload.
- Menomori ulang unit dan nama field agar sesuai format request server.
- Menampilkan jumlah unit dan membatasi penambahan sesuai batas file upload PHP.
- Menghitung ulang subtotal checkout ketika jumlah unit produk pre-order katalog berubah.

Validasi JavaScript membantu pengalaman pengguna, tetapi aturan wajib tetap divalidasi ulang di backend.

### 5.5 Styling dan aksesibilitas

[`resources/css/app.css`](../resources/css/app.css) mengimpor Tailwind CSS 4 dan menentukan token warna hangat melalui `@theme`. View memakai utility class responsif untuk grid, spacing, fokus keyboard, dan tombol. CSS khusus menyediakan placeholder foto manik-manik ketika produk belum memiliki foto.

Template juga memakai label form, elemen semantik, `aria-*` untuk status tertentu, link lompat ke konten utama, serta `prefers-reduced-motion` agar animasi/scroll halus dapat dikurangi sesuai preferensi perangkat.

Build asset dikelola oleh Vite melalui [`vite.config.js`](../vite.config.js), dengan perintah `npm run dev` untuk development dan `npm run build` untuk asset production.

## 6. Dua alur pesanan utama

### 6.1 Ready stock atau pre-order produk katalog

```mermaid
sequenceDiagram
    actor Customer
    participant Browser
    participant Laravel
    participant Session
    participant DB as Database
    participant Storage

    Customer->>Browser: Login, pilih detail produk
    Browser->>Laravel: POST /cart/items
    Laravel->>Session: Simpan product_id dan quantity
    Customer->>Browser: Buka checkout
    Browser->>Laravel: POST /checkout + form kontak/unit
    Laravel->>DB: Transaksi, lock/validasi produk, simpan order/items
    Laravel->>Storage: Simpan foto unit pre-order ke local disk
    Laravel->>Session: Hapus cart setelah transaksi sukses
    Laravel-->>Browser: Redirect ke konfirmasi
```

### 6.2 Permintaan Produk Custom langsung

```mermaid
sequenceDiagram
    actor Customer
    participant Browser
    participant Laravel
    participant DB as Database
    participant Storage
    actor Admin

    Customer->>Browser: Login, buka halaman Pre-order
    Browser->>Laravel: POST /preorder + kontak/deskripsi/foto
    Laravel->>Laravel: Validasi unit dan file
    Laravel->>DB: Simpan order dengan harga null
    Laravel->>Storage: Simpan foto privat
    Laravel-->>Browser: Redirect ke konfirmasi harga pending
    Admin->>Customer: Tinjau detail dan konfirmasi harga via WhatsApp
```

## 7. Data contoh dan menjalankan aplikasi

[`ProductSeeder`](../database/seeders/ProductSeeder.php) menyediakan contoh produk ready stock dan pre-order dengan foto placeholder. [`AdminSeeder`](../database/seeders/AdminSeeder.php) membaca nama, email, dan password admin dari konfigurasi environment; nilai rahasia tidak disimpan dalam kode.

Untuk menyiapkan database lokal, pastikan pengaturan koneksi pada `.env` sesuai dengan database yang akan dipakai, lalu gunakan:

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8001
```

Jalankan Vite secara terpisah saat mengembangkan CSS/JavaScript:

```powershell
npm run dev
```

Untuk memeriksa aplikasi:

```powershell
php artisan test
```

phpMyAdmin dapat digunakan untuk melihat tabel dan record MySQL. Hindari mengubah struktur tabel hanya melalui phpMyAdmin; buat migration Laravel dan jalankan `php artisan migrate` agar perubahan skema dapat dilacak.
