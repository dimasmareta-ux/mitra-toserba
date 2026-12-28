<?php
/**
 * Struk belanja.
 *   struk.php?id=12              -> halaman struk
 *   struk.php?id=12&fragment=1   -> hanya kertas struk (untuk modal)
 *   struk.php?id=12&print=1      -> halaman struk yang langsung membuka dialog cetak
 */
require __DIR__ . '/includes/bootstrap.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT t.*, u.nama AS kasir FROM transaksi t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t || (!is_admin() && (int)$t['user_id'] !== (int)current_user()['id'])) {
    http_response_code(404);
    exit('Transaksi tidak ditemukan.');
}
$si = db()->prepare('SELECT * FROM transaksi_item WHERE transaksi_id = ? ORDER BY id');
$si->execute([$id]);
$items = $si->fetchAll();

function struk_paper(array $t, array $items): void
{ ?>
<div class="struk-paper">
  <h4><?= e(cfg('toko.nama')) ?></h4>
  <div class="c"><?= e(cfg('toko.alamat')) ?></div>
  <hr>
  <div class="r2"><span><?= e($t['no_transaksi']) ?></span><span><?= e(date('d/m/y H:i', strtotime($t['tanggal']))) ?></span></div>
  <div>Kasir: <?= e($t['kasir']) ?></div>
  <hr>
  <?php if ($t['status'] === 'batal'): ?><div class="void">DIBATALKAN</div><?php endif; ?>
  <?php foreach ($items as $i): ?>
    <div class="it">
      <div><?= e($i['nama']) ?></div>
      <div class="r2"><span>&nbsp;&nbsp;<?= angka($i['qty']) ?> <?= e($i['satuan']) ?> x <?= number_format((int)$i['harga_jual'], 0, ',', '.') ?></span><span><?= number_format((int)$i['subtotal'], 0, ',', '.') ?></span></div>
    </div>
  <?php endforeach; ?>
  <hr>
  <div class="r2 big"><span>TOTAL</span><span><?= rupiah($t['total']) ?></span></div>
  <div class="r2"><span>Bayar</span><span><?= rupiah($t['bayar']) ?></span></div>
  <div class="r2"><span>Kembali</span><span><?= rupiah($t['kembali']) ?></span></div>
  <hr>
  <div class="c"><?= e(cfg('toko.footer')) ?></div>
</div>
<?php }

if (!empty($_GET['fragment'])) {
    struk_paper($t, $items);
    exit;
}
$print = !empty($_GET['print']);
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Struk <?= e($t['no_transaksi']) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<style>
@media print { @page { margin: 4mm; size: 80mm auto; } .struk-page { background: #fff; padding: 0; min-height: 0; }
  .struk-paper { box-shadow: none; max-width: none; padding: 0; } .struk-paper::after { display: none; } .noprint { display: none; } }
</style></head>
<body class="struk-page">
<?php struk_paper($t, $items); ?>
<?php if (!$print): ?>
<div class="center noprint" style="margin-top:20px"><button class="btn btn-primary" onclick="window.print()">Cetak</button></div>
<?php else: ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 150); });</script>
<?php endif; ?>
</body></html>
