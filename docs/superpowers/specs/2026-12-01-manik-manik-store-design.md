# Rancangan Toko Manik-Manik — Versi Awal

## Tujuan

Membuat toko online sederhana untuk membantu pembeli melihat produk manik-manik, mengetahui mana yang ready stock atau pre-order, dan mengirim pesanan melalui checkout. Pembayaran dikonfirmasi manual agar versi pertama tidak bergantung pada layanan eksternal.

## Sasaran

- Halaman toko responsif berbahasa Indonesia dengan daftar produk dan detail produk.
- Status ready stock dan pre-order terlihat jelas; produk pre-order dapat menampilkan estimasi pengerjaan yang diisi penjual.
- Keranjang dan checkout sederhana untuk nama, nomor WhatsApp, alamat, dan catatan pesanan.
- Pesanan tersimpan di MySQL dengan rincian dan harga saat checkout serta status awal menunggu konfirmasi.
- Halaman konfirmasi menampilkan nomor pesanan dan subtotal; ongkir dan instruksi pembayaran dikonfirmasi penjual secara manual.
- Tampilan hangat, rapi, berkesan handmade; prioritas pada foto dan informasi produk, bukan dekorasi.

## Bukan sasaran versi awal

- Payment gateway, akun pelanggan, dashboard admin, promosi, pengiriman otomatis, dan pelacakan pesanan.
- Panel pengelolaan produk khusus. Data katalog dapat dikelola langsung melalui MySQL/phpMyAdmin untuk sementara.
- Otomatisasi stok setelah pembayaran. Penjual mengonfirmasi pesanan dan mengelola stok secara manual.

## Pendekatan

- **Dipilih: Laravel Blade + MySQL.** Satu aplikasi server-rendered memenuhi kebutuhan dan paling ringan untuk pemula; phpMyAdmin adalah alat administrasi MySQL, bukan database.
- **Tidak dipilih: Laravel API + Vue.** Interaksi lebih dinamis, tetapi menambah aplikasi frontend dan setup build tanpa kebutuhan yang jelas di versi awal.

## Rancangan perilaku

- Produk memiliki nama, deskripsi, harga, foto, tipe ketersediaan, serta status aktif. Produk ready stock memiliki jumlah stok; pre-order dapat memiliki catatan/estimasi pengerjaan.
- Pembeli dapat memasukkan produk aktif ke keranjang, mengubah jumlah, lalu mengirim checkout. Ketersediaan dan jumlah stok ready stock divalidasi kembali saat pesanan dibuat.
- Checkout menyimpan informasi kontak, alamat, catatan, item, kuantitas, harga saat pemesanan, subtotal, dan status `menunggu konfirmasi`. Ongkir tidak termasuk subtotal dan ditentukan penjual setelah pesanan diterima.
- Keranjang disimpan dalam sesi browser. Halaman konfirmasi menampilkan nomor pesanan, subtotal, dan keterangan bahwa penjual akan menghubungi pembeli melalui WhatsApp untuk mengonfirmasi ongkir serta instruksi pembayaran.
- Tidak ada halaman pelacakan pesanan; status awal menunggu konfirmasi dan proses berikutnya ditangani penjual secara manual.
- Karena belum ada admin panel atau reservasi stok, konfirmasi pembayaran dan penyesuaian stok dilakukan penjual secara manual; beberapa pesanan tertunda dapat memerlukan pengecekan stok.

## Batasan dan keputusan untuk implementasi

- Mengikuti Laravel, Blade, dan MySQL; versi Laravel ditentukan dari PHP/Composer yang tersedia saat implementasi.
- Gunakan migrasi dan seeder untuk skema dan katalog contoh. Jangan menyimpan kredensial database di kode; koneksi lokal diatur melalui `.env`.
- Gunakan form Laravel dengan CSRF, validasi server-side, dan tampilan aksesibel serta nyaman di ponsel.
- Nama toko, nomor WhatsApp, foto, harga, dan produk contoh bersifat placeholder yang dapat diganti.

## Arahan visual

Palet netral hangat dengan aksen warna tanah/merah muda, tipografi bersih dengan sentuhan artisan, kartu produk sederhana, tombol kontras, dan label teks (bukan warna saja) untuk ready stock/pre-order. Hindari animasi berat dan ikon emoji.
