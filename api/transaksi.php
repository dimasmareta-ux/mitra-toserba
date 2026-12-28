<?php
/** Fragmen HTML detail transaksi (dipakai di modal Dashboard & Riwayat). */
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!current_user() || !refresh_session_user()) { http_response_code(401); exit('Silakan login.'); }

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT t.*, u.nama kasir, ub.nama pembatal FROM transaksi t
                     JOIN users u ON u.id = t.user_id LEFT JOIN users ub ON ub.id = t.batal_oleh WHERE t.id = ?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t || (!is_admin() && (int)$t['user_id'] !== (int)current_user()['id'])) { http_response_code(404); exit('Transaksi tidak ditemukan.'); }
$si = db()->prepare('SELECT * FROM transaksi_item WHERE transaksi_id = ? ORDER BY id');
$si->execute([$id]);
$items = $si->fetchAll();
$laba = 0;
foreach ($items as $i) $laba += $i['subtotal'] - $i['qty'] * $i['harga_beli'];
?>
<?php if ($t['status'] === 'batal'): ?>
  <div class="void-banner">Transaksi ini <strong>dibatalkan</strong> oleh <?= e($t['pembatal'] ?: '-') ?> pada <?= e(tgl($t['batal_at'], true)) ?>.<?= $t['batal_alasan'] ? '<br>Alasan: ' . e($t['batal_alasan']) : '' ?></div>
<?php endif; ?>
<dl class="detail-meta">
  <div><dt>No. transaksi</dt><dd><?= e($t['no_transaksi']) ?></dd></div>
  <div><dt>Waktu</dt><dd><?= e(tgl($t['tanggal'], true)) ?></dd></div>
  <div><dt>Kasir</dt><dd><?= e($t['kasir']) ?></dd></div>
  <div><dt>Status</dt><dd><?= $t['status'] === 'selesai' ? '<span class="pill green">Selesai</span>' : '<span class="pill red">Dibatalkan</span>' ?></dd></div>
</dl>
<div class="table-wrap card" style="box-shadow:none">
  <table class="table">
    <thead><tr><th>Barang</th><th class="right">Harga</th><th class="right">Qty</th><th class="right">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr><td><strong><?= e($i['nama']) ?></strong><br><span class="muted small"><?= e($i['kode']) ?></span></td>
        <td class="right num"><?= rupiah($i['harga_jual']) ?></td>
        <td class="right num"><?= angka($i['qty']) ?> <?= e($i['satuan']) ?></td>
        <td class="right num"><strong><?= rupiah($i['subtotal']) ?></strong></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="3" class="right">Total</td><td class="right num"><?= rupiah($t['total']) ?></td></tr>
    </tfoot>
  </table>
</div>
<div class="row wrap" style="margin-top:14px;gap:24px">
  <div><span class="muted small">Dibayar</span><br><strong class="num"><?= rupiah($t['bayar']) ?></strong></div>
  <div><span class="muted small">Kembalian</span><br><strong class="num"><?= rupiah($t['kembali']) ?></strong></div>
  <?php if (is_admin()): ?><div><span class="muted small">Laba kotor</span><br><strong class="num pos-neg-pos"><?= rupiah(round($laba)) ?></strong></div><?php endif; ?>
</div>
