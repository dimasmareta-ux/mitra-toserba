# Mitra Toserba — Aplikasi Kasir & Manajemen Stok Sembako

Proyek Akhir Mata Kuliah Proyek Perangkat Lunak · Kelompok Prodigy
Dibuat dengan **PHP (tanpa framework) + MySQL/MariaDB**, HTML/CSS/JavaScript murni.

## Fitur
| Modul | Admin / Pemilik | Kasir |
|---|:--:|:--:|
| Kasir (POS): cari/scan kode, keranjang, total & kembalian otomatis, struk cetak | ✅ | ✅ |
| Riwayat transaksi, detail, cetak ulang struk | semua | milik sendiri |
| Pembatalan transaksi (stok & kas dikembalikan otomatis) | ✅ | – |
| Cek stok & notifikasi stok menipis (lonceng, real-time 30 dtk) | ✅ | ✅ |
| Data barang, kategori, margin keuntungan | ✅ | – |
| Stok masuk, penyesuaian (rusak/opname), kartu stok | ✅ | – |
| Arus kas otomatis (penjualan & pembelian stok) + catat kas manual | ✅ | – |
| Dashboard interaktif & laporan harian/periode (cetak/PDF, CSV) | ✅ | – |
| Manajemen pengguna & ganti password | ✅ | profil |

Pintasan kasir: `F2` cari · `F4` uang diterima · `F9` bayar · `Esc` bersihkan. Ada mode gelap dan tampilan responsif (HP/tablet).

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder `mitra-toserba` ke `htdocs` (XAMPP) atau `www` (Laragon). Wajib PHP 8.0+.
2. Nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/mitra-toserba/install.php`, klik **Pasang sekarang**
   (XAMPP: user `root`, password kosong). Centang data demo agar dashboard langsung terisi.
4. Login di `http://localhost/mitra-toserba/`.
   - Admin: `admin` / `admin123`
   - Kasir: `kasir` / `kasir123`
5. **Hapus `install.php`** dan ganti password bawaan.

Alternatif manual: buat database `mitra_toserba` di phpMyAdmin → Import `database/schema.sql` → sesuaikan `config/config.php`.
Tanpa Apache: `php -S localhost:8000` dari dalam folder ini.

## Struktur
```
config/      pengaturan (config.php; config.local.php dibuat installer)
database/    schema.sql (struktur + data awal), demo_seed.php (data demo)
includes/    bootstrap.php (DB, sesi, CSRF, helper), layout.php (sidebar/topbar)
api/         checkout, batal, live (polling), transaksi (detail)
assets/      css/app.css, js/app.js (modal, grafik SVG, tabel), js/kasir.js
*.php        halaman: dashboard, kasir, riwayat, barang, stok, aruskas, laporan, pengguna, profil
```

## Catatan teknis & keamanan
- Semua query memakai **prepared statement (PDO)**; output di-escape; form & API dilindungi **token CSRF**.
- Password disimpan dengan `password_hash`; sesi diregenerasi saat login; percobaan login dibatasi.
- Checkout memakai **transaksi database** dan mengunci baris stok (`SELECT … FOR UPDATE`); harga selalu dibaca dari database, bukan dari browser, sehingga stok tidak bisa minus walau dua kasir bertransaksi bersamaan.
- Tabel: `users, kategori, barang, transaksi, transaksi_item, stok_mutasi, arus_kas`.
- Font memakai Google Fonts; jika offline, otomatis memakai font sistem.
