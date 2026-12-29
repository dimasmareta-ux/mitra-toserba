<?php
// Modul Laporan Penjualan - Menampilkan rekap harian dan periode (omzet, laba kotor,
// margin, saldo kas), grafik penjualan per jam/hari, rincian per kategori & kasir,
// serta fitur ekspor CSV dan cetak/PDF laporan.
// Dokumentasi diperbarui oleh: allenaufal
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();

$today = date('Y-m-d');
$mode = ($_GET['mode'] ?? 'harian') === 'periode' ? 'periode' : 'harian';
if ($mode === 'harian') {$tgl = valid_date($_GET['tanggal'] ?? null) ? min($_GET['tanggal'], $today) :$today;
    $from = $to =$tgl;
} else {
    $from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-01');
    $to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] :$today;
    if ($from >$to) [$from,$to] = [$to,$from];
}
[$a,$b] = date_range($from,$to);
$daily =$mode === 'harian';

$sum = sales_summary($from, $to);$kas = cash_summary($from,$to);

$st =$pdo->prepare("SELECT i.nama, i.satuan, SUM(i.qty) qty, SUM(i.subtotal) omzet, SUM(i.subtotal - i.qty * i.harga_beli) laba
                     FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY i.nama, i.satuan ORDER BY omzet DESC");
$st->execute([$a,$b]);
$produk =$st->fetchAll();

$st =$pdo->prepare("SELECT u.nama, COUNT(*) trx, SUM(t.total) omzet FROM transaksi t JOIN users u ON u.id = t.user_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY u.id, u.nama ORDER BY omzet DESC");
$st->execute([$a,$b]);
$kasirs =$st->fetchAll();

$st =$pdo->prepare("SELECT COALESCE(k.nama, 'Tanpa kategori') nama, COALESCE(k.ikon, '📦') ikon, SUM(i.subtotal) omzet
                     FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                     LEFT JOIN barang b ON b.id = i.barang_id LEFT JOIN kategori k ON k.id = b.kategori_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY k.id, k.nama, k.ikon ORDER BY omzet DESC");
$st->execute([$a,$b]);
$kategori =$st->fetchAll();

$batal =$pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(total),0) j FROM transaksi WHERE status='batal' AND tanggal >= ? AND tanggal < ?");
$batal->execute([$a,$b]);
$batal =$batal->fetch();

$hourly = array_fill(0, 24, ['trx' => 0, 'omzet' => 0]);
if ($daily) {
    $st =$pdo->prepare("SELECT HOUR(tanggal) h, COUNT(*) trx, SUM(total) omzet FROM transaksi WHERE status='selesai' AND tanggal >= ? AND tanggal < ? GROUP BY HOUR(tanggal)");
    $st->execute([$a,$b]);
    foreach ($st as$r) $hourly[(int)$r['h']] = ['trx' => (int)$r['trx'], 'omzet' => (int)$r['omzet']];
    $peak = 0; $peakH = null;
    foreach ($hourly as $h =>$v) if ($v['omzet'] >$peak) { $peak =$v['omzet']; $peakH =$h; }
    $prev = date('Y-m-d', strtotime($from . ' -1 day'));
    $next = date('Y-m-d', strtotime($from . ' +1 day'));
} else {
    $days = daily_sales($from,$to);
    $nDays = count($days);
}

$labelPeriode =$daily ? hari_tgl($from) : tgl($from) . ' – ' . tgl($to);$expQ = http_build_query(['dari' => $from, 'sampai' =>$to]);

page_start('Laporan', 'laporan');
?>
<div class="no-print">
  <div class="row wrap" style="margin-bottom:18px">
    <div class="tabs">
      <a class="tab <?= $daily ? 'active' : '' ?>" href="?mode=harian"><?= icon('calendar') ?> Harian</a>
      <a class="tab <?= !$daily ? 'active' : '' ?>" href="?mode=periode"><?= icon('chart') ?> Periode</a>
    </div>
    <?php if ($daily): ?>
      <div class="row" style="gap:6px">
        <a class="btn btn-ghost btn-icon" href="?mode=harian&tanggal=<?= $prev ?>" aria-label="Hari sebelumnya"><?= icon('chevl') ?></a>
        <form method="get"><input type="hidden" name="mode" value="harian"><input class="input" type="date" name="tanggal" value="<?= e($from) ?>" max="<?= e($today) ?>" onchange="this.form.submit()" style="width:auto"></form>
        <a class="btn btn-ghost btn-icon <?= $from >= $today ? 'disabled' : '' ?>" href="<?= $from >= $today ? '#' : '?mode=harian&tanggal=' . $next ?>" aria-label="Hari berikutnya"><?= icon('chevr') ?></a>
        <?php if ($from !==$today): ?><a class="btn btn-ghost btn-sm" href="?mode=harian">Hari ini</a><?