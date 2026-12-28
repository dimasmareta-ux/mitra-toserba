<?php
/** Unduh CSV (pemisah titik-koma agar langsung rapi di Excel Indonesia). */
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-d');
$to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] : $from;
$type = ($_GET['type'] ?? '') === 'transaksi' ? 'transaksi' : 'produk';
[$a, $b] = date_range($from, $to);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-' . $type . '-' . $from . ($to !== $from ? '_sd_' . $to : '') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'transaksi') {
    fputcsv($out, ['No Transaksi', 'Waktu', 'Kasir', 'Status', 'Total', 'Bayar', 'Kembali', 'Barang'], ';');
    $st = db()->prepare("SELECT t.*, u.nama kasir, (SELECT GROUP_CONCAT(CONCAT(i.nama, ' x', i.qty) SEPARATOR ', ') FROM transaksi_item i WHERE i.transaksi_id = t.id) barang
                         FROM transaksi t JOIN users u ON u.id = t.user_id WHERE t.tanggal >= ? AND t.tanggal < ? ORDER BY t.id");
    $st->execute([$a, $b]);
    foreach ($st as $r) fputcsv($out, [$r['no_transaksi'], $r['tanggal'], $r['kasir'], $r['status'], $r['total'], $r['bayar'], $r['kembali'], $r['barang']], ';');
} else {
    fputcsv($out, ['Barang', 'Satuan', 'Qty Terjual', 'Penjualan', 'Laba Kotor'], ';');
    $st = db()->prepare("SELECT i.nama, i.satuan, SUM(i.qty) qty, SUM(i.subtotal) omzet, SUM(i.subtotal - i.qty * i.harga_beli) laba
                         FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                         WHERE t.status = 'selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY i.nama, i.satuan ORDER BY omzet DESC");
    $st->execute([$a, $b]);
    foreach ($st as $r) fputcsv($out, [$r['nama'], $r['satuan'], $r['qty'], $r['omzet'], round($r['laba'])], ';');
}
fclose($out);
