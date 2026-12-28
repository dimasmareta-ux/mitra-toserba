<?php
/**
 * Simpan transaksi penjualan.
 * Input JSON: { items: [{id, qty}], bayar: int }
 * Harga SELALU diambil dari database (bukan dari browser) dan stok dikunci selama transaksi.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
api_guard(false, true);

$in = json_in();
$items = $in['items'] ?? [];
$bayar = (int)($in['bayar'] ?? 0);
if (!is_array($items) || !$items) json_out(['ok' => false, 'error' => 'Keranjang masih kosong.'], 422);

// gabungkan id kembar
$want = [];
foreach ($items as $it) {
    $id = (int)($it['id'] ?? 0);
    $qty = round((float)($it['qty'] ?? 0), 2);
    if ($id <= 0 || $qty <= 0) json_out(['ok' => false, 'error' => 'Data barang tidak valid.'], 422);
    $want[$id] = round(($want[$id] ?? 0) + $qty, 2);
}
ksort($want);
$user = current_user();

try {
    $result = null;
    for ($attempt = 0; $attempt < 3 && !$result; $attempt++) {
        try {
            $result = in_transaction(function (PDO $pdo) use ($want, $bayar, $user) {
                $in = implode(',', array_fill(0, count($want), '?'));
                $st = $pdo->prepare("SELECT * FROM barang WHERE id IN ($in) ORDER BY id FOR UPDATE");
                $st->execute(array_keys($want));
                $rows = [];
                foreach ($st as $r) $rows[(int)$r['id']] = $r;

                $total = 0;
                $lines = [];
                foreach ($want as $id => $qty) {
                    $b = $rows[$id] ?? null;
                    if (!$b || !(int)$b['aktif']) throw new DomainException('Ada barang yang sudah tidak tersedia. Muat ulang halaman kasir.');
                    if (!(int)$b['desimal'] && abs($qty - round($qty)) > 0.0001) throw new DomainException($b['nama'] . ' hanya bisa dijual dalam jumlah bulat.');
                    if ((float)$b['stok'] + 0.0001 < $qty) {
                        throw new DomainException('Stok ' . $b['nama'] . ' tidak cukup (tersisa ' . angka($b['stok']) . ' ' . $b['satuan'] . ').');
                    }
                    $sub = (int)round($qty * (int)$b['harga_jual']);
                    $total += $sub;
                    $lines[] = [$b, $qty, $sub];
                }
                if ($bayar < $total) throw new DomainException('Uang diterima kurang dari total belanja.');

                $now = date('Y-m-d H:i:s');
                $prefix = 'TRX' . date('ymd');
                $n = (int)$pdo->query("SELECT COUNT(*) FROM transaksi WHERE no_transaksi LIKE '{$prefix}-%'")->fetchColumn() + 1;
                $no = $prefix . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);

                $pdo->prepare('INSERT INTO transaksi (no_transaksi, tanggal, user_id, total, bayar, kembali) VALUES (?,?,?,?,?,?)')
                    ->execute([$no, $now, $user['id'], $total, $bayar, $bayar - $total]);
                $trxId = (int)$pdo->lastInsertId();

                $insItem = $pdo->prepare('INSERT INTO transaksi_item (transaksi_id, barang_id, kode, nama, satuan, harga_beli, harga_jual, qty, subtotal) VALUES (?,?,?,?,?,?,?,?,?)');
                $stokBaru = [];
                foreach ($lines as [$b, $qty, $sub]) {
                    $insItem->execute([$trxId, $b['id'], $b['kode'], $b['nama'], $b['satuan'], $b['harga_beli'], $b['harga_jual'], $qty, $sub]);
                    apply_stock($pdo, $b, 'jual', -$qty, ['transaksi_id' => $trxId, 'user_id' => $user['id'], 'keterangan' => $no, 'at' => $now]);
                    $stokBaru[(int)$b['id']] = round((float)$b['stok'] - $qty, 2);
                }
                $pdo->prepare("INSERT INTO arus_kas (tanggal, tipe, kategori, jumlah, keterangan, transaksi_id, user_id) VALUES (?, 'masuk', 'penjualan', ?, ?, ?, ?)")
                    ->execute([$now, $total, 'Penjualan ' . $no, $trxId, $user['id']]);

                return ['id' => $trxId, 'no' => $no, 'total' => $total, 'bayar' => $bayar, 'kembali' => $bayar - $total, 'stok' => $stokBaru];
            });
        } catch (PDOException $e) {
            // bentrok nomor transaksi (dua kasir bersamaan) -> coba lagi
            if ($e->getCode() !== '23000' || $attempt === 2) throw $e;
        }
    }
    json_out(['ok' => true] + $result);
} catch (DomainException $e) {
    // kirim stok terbaru supaya tampilan kasir sinkron
    $stok = [];
    foreach (db()->query('SELECT id, stok FROM barang WHERE id IN (' . implode(',', array_map('intval', array_keys($want))) . ')') as $r) $stok[(int)$r['id']] = (float)$r['stok'];
    json_out(['ok' => false, 'error' => $e->getMessage(), 'stok' => $stok], 422);
} catch (Throwable $e) {
    error_log('[checkout] ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Gagal menyimpan transaksi. Coba lagi.'], 500);
}
