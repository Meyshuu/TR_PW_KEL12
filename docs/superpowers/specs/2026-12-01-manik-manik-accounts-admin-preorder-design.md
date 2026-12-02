# Rancangan Akun, Admin, dan Pre-order Custom

## Tujuan

Mengembangkan toko Laravel yang sudah memiliki katalog, keranjang sesi, dan checkout tamu menjadi toko yang dapat dikelola pemiliknya. Pelanggan dapat membuat akun dan melihat pesanan mereka; admin dapat mengelola katalog, stok, pengaturan kontak toko, dan status pesanan. Pembeli tetap dapat checkout tanpa akun.

## Kondisi sekarang

- Toko menggunakan Laravel Blade dan MySQL dengan tampilan berbahasa Indonesia dan palet hangat.
- Tabel `users` dan model autentikasi Laravel sudah tersedia, tetapi belum ada halaman atau rute login, registrasi, maupun otorisasi peran.
- Keranjang memakai sesi dan hanya menyimpan ID produk serta jumlah.
- Checkout menerima pesanan tamu. Tabel pesanan belum terhubung ke akun pengguna.
- Produk dapat berupa ready stock atau pre-order. Pre-order hanya memiliki catatan/estimasi pengerjaan; detail desain custom belum dikumpulkan.
- Status awal pesanan adalah `pending_confirmation`. Belum ada admin panel atau otomatisasi stok.

## Sasaran

- Registrasi, login, dan logout pelanggan dengan autentikasi sesi Laravel.
- Registrasi publik selalu menghasilkan peran `customer`; peran admin tidak dapat dipilih atau diubah melalui form publik.
- Akun pelanggan dapat melihat daftar dan detail status pesanan miliknya sendiri.
- Checkout tamu tetap berfungsi dan pesanan lama tanpa akun tetap valid.
- Admin yang dibuat melalui seeder dapat mengelola produk dan pesanan melalui rute yang terlindungi.
- Untuk setiap unit pre-order custom, checkout mengumpulkan satu foto referensi wajib dan deskripsi wajib.
- Jumlah unit pre-order dimulai dari satu; pembeli menambahkan unit dengan tombol, dan setiap unit tambahan mendapat form spesifikasi sendiri.
- Admin dapat mengatur nomor WhatsApp toko; halaman sukses menampilkannya dan menyediakan tautan chat yang menyertakan nomor pesanan.
- Stok ready stock berubah secara transaksional saat admin mengonfirmasi pesanan; stok dipulihkan jika pesanan dibatalkan sebelum dikirim.

## Bukan sasaran

- Payment gateway, verifikasi email, reset kata sandi melalui email, daftar alamat pelanggan, ulasan, kupon, dan pengelolaan akun pelanggan oleh admin.
- Otomatisasi biaya/pemesanan pengiriman, nomor resi, pelacakan kurir, atau pembayaran.
- Form pre-order konfigurabel, color wheel, dan pertanyaan untuk bentuk/ukuran/jenis manik.
- Penghapusan permanen produk dari panel. Produk yang tidak dijual dinonaktifkan agar riwayat pesanan tetap aman.
- Batas bisnis tetap untuk jumlah unit pre-order. Kapasitas request dan database tetap menjadi batas teknis.

## Pendekatan yang dipertimbangkan

1. **Akun dan admin dasar, stok tetap manual.** Menambah akun, riwayat pesanan, manajemen produk, dan status pesanan tanpa perubahan stok otomatis. Implementasi paling kecil, tetapi admin harus mengingat penyesuaian stok dan pesanan ready stock berisiko melampaui stok.
2. **Akun dan alur stok transaksional — dipilih.** Admin mengonfirmasi pesanan; stok ready stock dikunci dan dikurangi dalam transaksi yang sama. Pembatalan sebelum pengiriman mengembalikan stok tepat satu kali. Ini lebih aman untuk operasi toko, dengan tambahan aturan transisi dan pengujian.
3. **Spesifikasi pre-order tetap vs form yang dapat dikonfigurasi.** Form bebas atau daftar field per produk lebih fleksibel tetapi menambah beban konfigurasi dan kompleksitas. Dipilih format sederhana yang sama untuk semua unit custom: foto referensi dan deskripsi.

## Perilaku pelanggan

- Form registrasi meminta nama, email, kata sandi, dan konfirmasi kata sandi. Form publik tidak menerima atribut peran.
- Login menggunakan email dan kata sandi; sesi diperbarui saat login dan dihancurkan saat logout. Login diberi pembatasan percobaan.
- Checkout tamu yang ada tetap didukung. Pesanan yang dibuat pengguna terautentikasi dihubungkan ke akunnya; pelanggan memasukkan nomor WhatsApp dan alamat untuk setiap pesanan.
- Halaman akun menampilkan daftar pesanan milik pengguna tersebut, subtotal, item, dan status terkini. Tidak ada akses ke pesanan pengguna lain.
- Checkout pre-order custom dimulai dengan satu unit. Tombol “Tambah unit” menambahkan satu kartu spesifikasi baru; jumlah unit pesanan berasal dari jumlah kartu, bukan input angka terpisah.
- Setiap unit memiliki satu foto referensi wajib (JPEG/PNG/WebP, maksimal 5 MB) dan deskripsi desain wajib. Tidak ada color wheel atau field terpisah untuk bentuk, ukuran, warna, maupun jenis manik.
- Jumlah unit tidak memiliki batas bisnis tetap; sistem tetap harus menolak payload yang melampaui batas teknis secara jelas dan tanpa membuat pesanan parsial.
- Foto disimpan privat, hanya dapat dilihat admin dan pemilik pesanan yang terautentikasi, tidak diakses sebagai file publik.
- Setelah checkout berhasil, halaman konfirmasi menampilkan nomor pesanan dan nomor WhatsApp toko yang diatur admin. Tombol WhatsApp membuka chat dengan nomor pesanan pada pesan awal; pembeli tetap mengirim pesan secara manual.

## Perilaku admin

- Seeder membuat atau memperbarui satu akun admin berdasarkan `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` dari `.env`. Tidak ada kata sandi default atau rahasia di source control; kata sandi disimpan dengan hashing Laravel. Seeder gagal dengan pesan jelas jika konfigurasi wajib tidak tersedia.
- Middleware autentikasi dan pemeriksaan peran melindungi seluruh `/admin/*`; pelanggan biasa menerima akses ditolak.
- Dashboard admin menampilkan ringkasan produk dan pesanan serta pengaturan nomor WhatsApp toko.
- Admin dapat membuat/mengubah produk, harga, foto, tipe ketersediaan, stok ready stock, dan catatan pengerjaan. Admin dapat menonaktifkan produk tetapi tidak menghapusnya secara permanen.
- Admin dapat melihat daftar dan detail pesanan, informasi kontak yang diperlukan untuk memprosesnya, spesifikasi tiap unit, serta foto referensi privat.
- Admin dapat mengubah status menggunakan transisi berikut:
  - `pending_confirmation` → `confirmed` atau `cancelled`
  - `confirmed` → `processing` atau `cancelled`
  - `processing` → `shipped` atau `cancelled`
  - `shipped` → `completed`
  - Status `completed` dan `cancelled` bersifat terminal.
- `confirmed` berarti admin menerima pesanan setelah konfirmasi manual; bukan bukti pembayaran otomatis. Pada transisi tersebut, semua stok ready stock dikurangi dalam transaksi. Jika satu produk tidak cukup stok, seluruh perubahan gagal dan pesanan tetap menunggu konfirmasi.
- Pembatalan dari `confirmed` atau `processing` hanya dapat dilakukan sebelum `shipped`; stok ready stock yang pernah dikurangi dipulihkan dalam transaksi yang sama. Pembatalan pesanan yang masih `pending_confirmation` tidak mengubah stok. Pre-order tidak memakai penghitung stok.
- Pelanggan melihat status terkini, bukan pelacakan kurir atau histori perubahan status.
- Nomor WhatsApp toko disimpan sebagai pengaturan toko yang dapat diubah admin. Jika belum diatur, dashboard memberi peringatan agar admin mengisinya.

## Data dan kompatibilitas

- Tambahkan `users.role` dengan nilai aplikasi `customer` atau `admin`, default `customer`; jangan menerima role dari input registrasi.
- Tambahkan `orders.user_id` nullable agar checkout tamu dan pesanan lama tetap didukung.
- Simpan nomor WhatsApp toko pada pengaturan toko dan validasi formatnya saat admin menyimpan.
- Tambahkan snapshot tipe ketersediaan pada item pesanan agar perlakuan stok tidak bergantung pada konfigurasi produk yang diedit kemudian.
- Simpan satu record spesifikasi untuk setiap unit pre-order. Jawaban menyimpan label/nilai yang dibutuhkan untuk menampilkan snapshot pesanan, dan foto menyimpan path ke disk privat. Pesanan lama tanpa spesifikasi tetap dapat ditampilkan.
- Migrasi harus non-destruktif, kompatibel dengan MySQL produksi dan SQLite pengujian, serta mempertahankan seluruh tabel dan pesanan yang ada.
- Unggah foto hanya menjadi bagian pesanan setelah validasi berhasil. Kegagalan pembuatan pesanan tidak boleh meninggalkan pesanan parsial atau file referensi yang tidak terhubung.

## Keamanan, privasi, dan aksesibilitas

- Gunakan middleware `auth` dan middleware admin khusus; otorisasi pesanan pelanggan dilakukan berdasarkan `user_id` di server.
- Gunakan CSRF, validasi server-side, pembatasan percobaan login, regenerasi sesi, dan hashing kata sandi.
- Abaikan role dan harga yang dikirim dari browser. Validasi jumlah unit, deskripsi, serta unggahan foto di server.
- Validasi file berdasarkan tipe gambar yang diizinkan, ukuran maksimum, dan simpan di disk privat. Sajikan foto hanya melalui rute yang memeriksa pemilik/admin.
- Informasi pribadi hanya terlihat kepada pelanggan pemilik pesanan dan admin yang berwenang.
- Pertahankan label terlihat, kesalahan dekat field, navigasi keyboard, fokus yang terlihat, kontras yang memadai, dan tampilan responsif. Tombol tambah unit dan kontrol unggah foto harus mudah digunakan pada layar sentuh.

## Arahan visual

Pertahankan bahasa visual toko yang sudah ada: latar netral hangat dengan aksen tanah dan merah muda. Halaman admin menggunakan kartu/tabel sederhana yang mudah dipindai; form spesifikasi per unit ditampilkan sebagai kartu berulang, dan ditumpuk pada layar ponsel.

## Keberhasilan

- Pelanggan dapat mendaftar, login/logout, checkout sebagai tamu atau akun, dan hanya melihat pesanan akun mereka sendiri.
- Akun pelanggan tidak dapat membuka rute admin atau mengubah peran menjadi admin.
- Admin hasil seeder dapat mengelola produk, nomor WhatsApp toko, dan pesanan.
- Pesanan ready stock mengurangi stok sekali saat dikonfirmasi; percobaan stok kurang gagal atomik; pembatalan sebelum dikirim mengembalikan stok sekali.
- Setiap unit pre-order dimulai dengan satu form foto+deskripsi wajib; unit tambahan hanya muncul setelah pembeli menekan “Tambah unit”, dan seluruh detail tersimpan pada unit yang benar.
- Halaman sukses menampilkan nomor pesanan dan WhatsApp toko yang dikonfigurasi admin, dengan tautan chat berisi nomor pesanan.
- Produk dan pesanan lama tetap dapat dibuka setelah migrasi.
- Tes terotomasi mencakup alur autentikasi, otorisasi, pemilikan pesanan, jumlah unit, validasi deskripsi/foto, dan transisi stok.
