-- ============================================================
--  Mitra Toserba - Aplikasi Kasir & Manajemen Stok Sembako
--  Skema database MySQL / MariaDB
--
--  Cara pakai manual (phpMyAdmin):
--    1. Buat database kosong bernama  mitra_toserba  (utf8mb4_unicode_ci)
--    2. Pilih database tersebut, lalu Import file ini.
--  Cara otomatis: buka  install.php  di browser.
--
--  Akun awal:  admin / admin123   |   kasir / kasir123
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS arus_kas, stok_mutasi, transaksi_item, transaksi, barang, kategori, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  last_login    DATETIME     NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(80)  NOT NULL UNIQUE,
  ikon       VARCHAR(16)  NOT NULL DEFAULT '📦',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE barang (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(30)  NOT NULL UNIQUE,
  nama        VARCHAR(150) NOT NULL,
  kategori_id INT UNSIGNED NULL,
  satuan      VARCHAR(20)  NOT NULL DEFAULT 'pcs',
  harga_beli  INT UNSIGNED NOT NULL DEFAULT 0,
  harga_jual  INT UNSIGNED NOT NULL DEFAULT 0,
  stok        DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok_min    DECIMAL(12,2) NOT NULL DEFAULT 5,
  desimal     TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = boleh dijual pecahan (mis. 0,5 kg)',
  aktif       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_barang_nama (nama),
  KEY idx_barang_kat (kategori_id),
  CONSTRAINT fk_barang_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  no_transaksi VARCHAR(30)  NOT NULL UNIQUE,
  tanggal      DATETIME     NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  total        INT UNSIGNED NOT NULL,
  bayar        INT UNSIGNED NOT NULL,
  kembali      INT UNSIGNED NOT NULL DEFAULT 0,
  status       ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  batal_oleh   INT UNSIGNED NULL,
  batal_at     DATETIME     NULL,
  batal_alasan VARCHAR(255) NULL,
  KEY idx_trx_tanggal (tanggal),
  KEY idx_trx_status (status),
  KEY idx_trx_user (user_id),
  CONSTRAINT fk_trx_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi_item (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  transaksi_id BIGINT UNSIGNED NOT NULL,
  barang_id    INT UNSIGNED NULL,
  kode         VARCHAR(30)  NULL,
  nama         VARCHAR(150) NOT NULL,
  satuan       VARCHAR(20)  NULL,
  harga_beli   INT UNSIGNED NOT NULL DEFAULT 0,
  harga_jual   INT UNSIGNED NOT NULL,
  qty          DECIMAL(12,2) NOT NULL,
  subtotal     INT UNSIGNED NOT NULL,
  KEY idx_item_trx (transaksi_id),
  KEY idx_item_barang (barang_id),
  CONSTRAINT fk_item_trx    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_barang FOREIGN KEY (barang_id)    REFERENCES barang(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stok_mutasi (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  barang_id    INT UNSIGNED NOT NULL,
  tipe         ENUM('masuk','jual','batal_jual','rusak','koreksi_tambah','koreksi_kurang') NOT NULL,
  qty          DECIMAL(12,2) NOT NULL COMMENT 'bertanda: positif = masuk, negatif = keluar',
  stok_sebelum DECIMAL(12,2) NOT NULL,
  stok_sesudah DECIMAL(12,2) NOT NULL,
  harga_beli   INT UNSIGNED NULL,
  supplier     VARCHAR(100) NULL,
  keterangan   VARCHAR(255) NULL,
  transaksi_id BIGINT UNSIGNED NULL,
  user_id      INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  KEY idx_mut_barang (barang_id, created_at),
  KEY idx_mut_tgl (created_at),
  CONSTRAINT fk_mut_barang FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE arus_kas (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal      DATETIME NOT NULL,
  tipe         ENUM('masuk','keluar') NOT NULL,
  kategori     ENUM('penjualan','pembelian_stok','operasional','lainnya') NOT NULL DEFAULT 'lainnya',
  jumlah       INT UNSIGNED NOT NULL,
  keterangan   VARCHAR(255) NULL,
  transaksi_id BIGINT UNSIGNED NULL,
  mutasi_id    BIGINT UNSIGNED NULL,
  dibatalkan   TINYINT(1) NOT NULL DEFAULT 0,
  user_id      INT UNSIGNED NULL,
  KEY idx_kas_tgl (tanggal),
  KEY idx_kas_trx (transaksi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  DATA AWAL
-- ------------------------------------------------------------
INSERT INTO users (nama, username, password_hash, role) VALUES
  ('Pemilik Warung', 'admin', '$2y$10$6nHGtvTqlit4L2xpO1PtrOXWjKocsP1edzZUWomnyXHoysH2TMQZe', 'admin'),
  ('Kasir Warung',   'kasir', '$2y$10$FagPU/nxrW6r7vJvkj5yReDPazCLPmlk9c.6xyuUg7BkZKy3.wZAK', 'kasir');

INSERT INTO kategori (id, nama, ikon) VALUES
  (1, 'Beras & Tepung',       '🌾'),
  (2, 'Minyak Goreng',        '🛢️'),
  (3, 'Gula & Garam',         '🧂'),
  (4, 'Mie & Makanan Instan', '🍜'),
  (5, 'Minuman',              '☕'),
  (6, 'Bumbu Dapur',          '🌶️'),
  (7, 'Telur & Susu',         '🥚'),
  (8, 'Kebersihan',           '🧼'),
  (9, 'Snack & Roti',         '🍪');

-- kode, nama, kategori, satuan, harga_beli, harga_jual, stok, stok_min, desimal
INSERT INTO barang (kode, nama, kategori_id, satuan, harga_beli, harga_jual, stok, stok_min, desimal) VALUES
  ('BRS-001', 'Beras Premium 5 kg',            1, 'sak',    66000, 71000, 30, 8,  0),
  ('BRS-002', 'Beras Medium Curah',            1, 'kg',     12500, 14000, 120, 25, 1),
  ('BRS-003', 'Tepung Terigu Segitiga Biru 1 kg', 1, 'pak', 11000, 12500, 40, 10, 0),
  ('BRS-004', 'Tepung Tapioka 500 g',          1, 'pak',     6500,  8000, 30, 8,  0),
  ('BRS-005', 'Tepung Beras Rose Brand 500 g', 1, 'pak',     7000,  8500, 30, 8,  0),
  ('MYK-001', 'Minyak Goreng Bimoli 1 L',      2, 'pouch',  19500, 21500, 60, 15, 0),
  ('MYK-002', 'Minyak Goreng Bimoli 2 L',      2, 'pouch',  37500, 40500, 36, 10, 0),
  ('MYK-003', 'Minyak Goreng Curah',           2, 'liter',  15500, 17500, 80, 20, 1),
  ('MYK-004', 'Minyak Goreng Sunco 1 L',       2, 'pouch',  17500, 19500, 40, 10, 0),
  ('GLA-001', 'Gula Pasir Gulaku 1 kg',        3, 'pak',    16500, 18000, 50, 12, 0),
  ('GLA-002', 'Gula Pasir Curah',              3, 'kg',     15500, 17000, 60, 15, 1),
  ('GLA-003', 'Garam Dapur Refina 250 g',      3, 'pak',     2500,  3500, 40, 10, 0),
  ('GLA-004', 'Garam Halus Cap Kapal 500 g',   3, 'pak',     3500,  4500, 30, 8,  0),
  ('MIE-001', 'Indomie Goreng 85 g',           4, 'bungkus', 2900,  3500, 150, 40, 0),
  ('MIE-002', 'Indomie Soto 69 g',             4, 'bungkus', 2700,  3300, 100, 30, 0),
  ('MIE-003', 'Mie Sedaap Goreng 90 g',        4, 'bungkus', 3000,  3600, 100, 30, 0),
  ('MIE-004', 'Bihun Jagung 150 g',            4, 'pak',     3500,  4500, 30, 8,  0),
  ('MIE-005', 'Sarden ABC 155 g',              4, 'kaleng',  9500, 11500, 24, 6,  0),
  ('MNM-001', 'Kopi Kapal Api Special 165 g',  5, 'pak',    12500, 14500, 24, 6,  0),
  ('MNM-002', 'Kopi Good Day Cappuccino',      5, 'sachet',  1500,  2000, 120, 40, 0),
  ('MNM-003', 'Teh Celup Sariwangi 25 pcs',    5, 'kotak',   5000,  6500, 30, 8,  0),
  ('MNM-004', 'Teh Botol Sosro 350 ml',        5, 'botol',   3500,  4500, 48, 12, 0),
  ('MNM-005', 'Air Mineral Aqua 600 ml',       5, 'botol',   2800,  3500, 72, 24, 0),
  ('MNM-006', 'Susu Kental Manis Frisian Flag 370 g', 5, 'kaleng', 11000, 12500, 24, 6, 0),
  ('BMB-001', 'Kecap Manis Bango 220 ml',      6, 'botol',   9500, 11000, 24, 6,  0),
  ('BMB-002', 'Saus Sambal ABC 135 ml',        6, 'botol',   5500,  6800, 24, 6,  0),
  ('BMB-003', 'Masako Sapi 100 g',             6, 'sachet',  3500,  4500, 40, 10, 0),
  ('BMB-004', 'Bawang Merah',                  6, 'kg',     32000, 38000, 15, 4,  1),
  ('BMB-005', 'Bawang Putih',                  6, 'kg',     30000, 36000, 15, 4,  1),
  ('BMB-006', 'Merica Bubuk Ladaku',           6, 'sachet',  1500,  2000, 50, 15, 0),
  ('TLR-001', 'Telur Ayam',                    7, 'kg',     27000, 30000, 40, 10, 1),
  ('TLR-002', 'Susu UHT Ultra Milk 250 ml',    7, 'kotak',   5200,  6500, 48, 12, 0),
  ('TLR-003', 'Susu Bubuk Dancow 400 g',       7, 'pak',    60000, 66000, 10, 3,  0),
  ('KBS-001', 'Sabun Mandi Lifebuoy 75 g',     8, 'pcs',     3000,  3800, 48, 12, 0),
  ('KBS-002', 'Deterjen Rinso 800 g',          8, 'pak',    17500, 20000, 24, 6,  0),
  ('KBS-003', 'Sabun Cuci Piring Sunlight 750 ml', 8, 'pouch', 12500, 14500, 24, 6, 0),
  ('KBS-004', 'Pasta Gigi Pepsodent 190 g',    8, 'pcs',    11500, 13500, 20, 5,  0),
  ('KBS-005', 'Shampo Clear Sachet',           8, 'sachet',  1000,  1500, 100, 30, 0),
  ('SNK-001', 'Chitato Sapi Panggang 68 g',    9, 'bungkus', 8500, 10000, 24, 6,  0),
  ('SNK-002', 'Roti Tawar Sari Roti',          9, 'bungkus',12000, 14000, 10, 4,  0),
  ('SNK-003', 'Biskuit Roma Kelapa 189 g',     9, 'bungkus', 8500, 10000, 24, 6,  0);

INSERT INTO stok_mutasi (barang_id, tipe, qty, stok_sebelum, stok_sesudah, harga_beli, keterangan, user_id, created_at)
  SELECT id, 'masuk', stok, 0, stok, harga_beli, 'Stok awal', 1, NOW() FROM barang;
