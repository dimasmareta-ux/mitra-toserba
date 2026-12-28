<?php
/** Data ringkas "real-time": dipolling tiap 30 detik oleh semua halaman (notifikasi) dan dashboard (KPI). */
require dirname(__DIR__) . '/includes/bootstrap.php';
api_guard();

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$out = [
    'ok'  => true,
    'now' => date('c'),
    'low' => ['count' => low_stock_count(), 'items' => low_stock_items(6)],
];
if (is_admin()) {
    $out['today'] = sales_summary($today, $today) + ['kas' => cash_summary($today, $today)];
    $out['yesterday'] = sales_summary($yesterday, $yesterday);
    $recent = db()->query("SELECT t.id, t.no_transaksi, t.tanggal, t.total, u.nama kasir
                           FROM transaksi t JOIN users u ON u.id = t.user_id
                           WHERE t.status = 'selesai' ORDER BY t.id DESC LIMIT 6")->fetchAll();
    $out['recent'] = $recent;
}
json_out($out);
