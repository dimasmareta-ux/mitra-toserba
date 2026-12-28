<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();

$today = date('Y-m-d');
$mode = ($_GET['mode'] ?? 'harian') === 'periode' ? 'periode' : 'harian';
if ($mode === 'harian') {
    $tgl = valid_date($_GET['tanggal'] ?? null) ? min($_GET['tanggal'], $today) : $today;
    $from = $to = $tgl;
} else {
    $from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-01');
    $to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] : $today;
    if ($from > $to) [$from, $to] = [$to, $from];
}
[$a, $b] = date_range($from, $to);
$daily = $mode === 'harian';

$sum = sales_summary($from, $to);
$kas = cash_summary($from, $to);

$st = $pdo->prepare("SELECT i.nama, i.satuan, SUM(i.qty) qty, SUM(i.subtotal) omzet, SUM(i.subtotal - i.qty * i.harga_beli) laba
                     FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY i.nama, i.satuan ORDER BY omzet DESC");
$st->execute([$a, $b]);
$produk = $st->fetchAll();

$st = $pdo->prepare("SELECT u.nama, COUNT(*) trx, SUM(t.total) omzet FROM transaksi t JOIN users u ON u.id = t.user_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY u.id, u.nama ORDER BY omzet DESC");
$st->execute([$a, $b]);
$kasirs = $st->fetchAll();

$st = $pdo->prepare("SELECT COALESCE(k.nama, 'Tanpa kategori') nama, COALESCE(k.ikon, '📦') ikon, SUM(i.subtotal) omzet
                     FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                     LEFT JOIN barang b ON b.id = i.barang_id LEFT JOIN kategori k ON k.id = b.kategori_id
                     WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY k.id, k.nama, k.ikon ORDER BY omzet DESC");
$st->execute([$a, $b]);
$kategori = $st->fetchAll();

$batal = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(total),0) j FROM transaksi WHERE status='batal' AND tanggal >= ? AND tanggal < ?");
$batal->execute([$a, $b]);
$batal = $batal->fetch();

$hourly = array_fill(0, 24, ['trx' => 0, 'omzet' => 0]);
if ($daily) {
    $st = $pdo->prepare("SELECT HOUR(tanggal) h, COUNT(*) trx, SUM(total) omzet FROM transaksi WHERE status='selesai' AND tanggal >= ? AND tanggal < ? GROUP BY HOUR(tanggal)");
    $st->execute([$a, $b]);
    foreach ($st as $r) $hourly[(int)$r['h']] = ['trx' => (int)$r['trx'], 'omzet' => (int)$r['omzet']];
    $peak = 0; $peakH = null;
    foreach ($hourly as $h => $v) if ($v['omzet'] > $peak) { $peak = $v['omzet']; $peakH = $h; }
    $prev = date('Y-m-d', strtotime($from . ' -1 day'));
    $next = date('Y-m-d', strtotime($from . ' +1 day'));
} else {
    $days = daily_sales($from, $to);
    $nDays = count($days);
}

$labelPeriode = $daily ? hari_tgl($from) : tgl($from) . ' – ' . tgl($to);
$expQ = http_build_query(['dari' => $from, 'sampai' => $to]);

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
        <?php if ($from !== $today): ?><a class="btn btn-ghost btn-sm" href="?mode=harian">Hari ini</a><?php endif; ?>
      </div>
    <?php else: ?>
      <form class="row" method="get" style="gap:8px"><input type="hidden" name="mode" value="periode"><input class="input" type="date" name="dari" value="<?= e($from) ?>" max="<?= e($today) ?>" style="width:auto"><span class="muted">s/d</span><input class="input" type="date" name="sampai" value="<?= e($to) ?>" max="<?= e($today) ?>" style="width:auto"><button class="btn btn-navy">Tampilkan</button></form>
      <div class="chips" style="padding:0"><a class="chip" href="?mode=periode&dari=<?= date('Y-m-d', strtotime('-6 days')) ?>&sampai=<?= $today ?>">7 hari</a><a class="chip" href="?mode=periode&dari=<?= date('Y-m-01') ?>&sampai=<?= $today ?>">Bulan ini</a><a class="chip" href="?mode=periode&dari=<?= date('Y-m-01', strtotime('first day of last month')) ?>&sampai=<?= date('Y-m-t', strtotime('last day of last month')) ?>">Bulan lalu</a></div>
    <?php endif; ?>
    <div class="grow"></div>
    <a class="btn btn-ghost" href="<?= e(url('export.php?type=produk&' . $expQ)) ?>"><?= icon('download') ?> CSV produk</a>
    <a class="btn btn-ghost" href="<?= e(url('export.php?type=transaksi&' . $expQ)) ?>"><?= icon('download') ?> CSV transaksi</a>
    <button class="btn btn-primary" onclick="window.print()"><?= icon('printer') ?> Cetak / PDF</button>
  </div>
</div>

<div class="print-only" style="margin-bottom:14px">
  <h2 style="font-size:20px"><?= e(cfg('toko.nama')) ?></h2>
  <div><?= e(cfg('toko.alamat')) ?></div>
  <h3 style="margin-top:8px">Laporan Penjualan <?= $daily ? 'Harian' : 'Periode' ?> — <?= e($labelPeriode) ?></h3>
  <div class="small">Dicetak <?= e(tgl(date('Y-m-d H:i:s'), true)) ?> oleh <?= e(current_user()['nama']) ?></div>
</div>

<section class="hero" style="margin-bottom:18px">
  <div>
    <h2><?= $daily ? 'Rekap ' . e(hari_tgl($from)) : 'Rekap ' . e($labelPeriode) ?></h2>
    <p style="max-width:52em">
      <?php if (!$sum['trx']): ?>Belum ada transaksi pada <?= $daily ? 'hari' : 'periode' ?> ini.
      <?php else: ?>Tercatat <strong style="color:#fff"><?= $sum['trx'] ?> transaksi</strong> dengan total penjualan <strong style="color:#fff"><?= rupiah($sum['omzet']) ?></strong> dan laba kotor <strong style="color:#fff"><?= rupiah($sum['laba']) ?></strong>.
        <?php if ($daily && $peakH !== null): ?>Jam paling ramai pukul <strong style="color:#fff"><?= sprintf('%02d.00', $peakH) ?></strong>.<?php endif; ?>
        <?php if ($produk): ?>Barang terlaris: <strong style="color:#fff"><?= e($produk[0]['nama']) ?></strong>.<?php endif; ?>
      <?php endif; ?></p>
  </div>
</section>

<div class="grid k4">
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico green"><?= icon('coins', 'lg') ?></span>Total penjualan</div><div class="kpi-value" data-count="<?= $sum['omzet'] ?>">Rp 0</div><div class="kpi-foot"><?= $sum['trx'] ?> transaksi · rata-rata <?= rupiah($sum['avg']) ?></div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico orange"><?= icon('trend', 'lg') ?></span>Laba kotor</div><div class="kpi-value" data-count="<?= $sum['laba'] ?>">Rp 0</div><div class="kpi-foot">Margin <?= $sum['omzet'] ? number_format($sum['laba'] / $sum['omzet'] * 100, 1, ',', '') : '0' ?>%</div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico navy"><?= icon('box', 'lg') ?></span>Barang terjual</div><div class="kpi-value" data-count="<?= (int)round($sum['qty']) ?>" data-fmt="num">0</div><div class="kpi-foot"><?= count($produk) ?> jenis barang</div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico <?= $kas['saldo'] >= 0 ? 'green' : 'red' ?>"><?= icon('wallet', 'lg') ?></span>Saldo kas</div><div class="kpi-value <?= $kas['saldo'] >= 0 ? '' : 'pos-neg-neg' ?>" data-count="<?= $kas['saldo'] ?>">Rp 0</div><div class="kpi-foot"><span class="pos-neg-pos">▲ <?= rupiah($kas['masuk']) ?></span> <span class="pos-neg-neg">▼ <?= rupiah($kas['keluar']) ?></span></div></div>
</div>

<div class="grid main-side mt">
  <section class="card">
    <div class="card-head"><h2><?= $daily ? 'Penjualan per jam' : 'Penjualan per hari' ?></h2></div>
    <div class="card-body"><div class="chart" id="repChart"></div></div>
  </section>
  <section class="card">
    <div class="card-head"><h2>Per kategori</h2></div>
    <div class="card-body"><div class="hbar" id="katBars"></div>
      <?php if ($kasirs): ?><div style="margin-top:22px;padding-top:16px;border-top:1px dashed var(--border)"><div class="label" style="margin-bottom:6px">PER KASIR</div>
        <?php foreach ($kasirs as $k): ?><div class="stat-line"><span><?= e($k['nama']) ?> <span class="muted small">· <?= (int)$k['trx'] ?> trx</span></span><strong class="num"><?= rupiah($k['omzet']) ?></strong></div><?php endforeach; ?></div><?php endif; ?>
      <?php if ($batal['c']): ?><div class="alert warn" style="margin-top:14px"><?= icon('ban') ?><span><?= (int)$batal['c'] ?> transaksi dibatalkan (<?= rupiah($batal['j']) ?>) tidak dihitung.</span></div><?php endif; ?>
    </div>
  </section>
</div>

<section class="card mt">
  <div class="card-head"><h2>Rincian barang terjual</h2><div class="grow"></div><span class="muted small"><?= count($produk) ?> barang</span></div>
  <div class="table-wrap" style="margin-top:12px">
    <table class="table" id="tbProduk" data-smart>
      <thead><tr><th class="sortable">Barang</th><th class="sortable right" data-sort="num">Qty</th><th class="sortable right" data-sort="num">Penjualan</th><th class="sortable right" data-sort="num">Laba kotor</th></tr></thead>
      <tbody>
      <?php foreach ($produk as $p): ?>
        <tr data-search="<?= e(mb_strtolower($p['nama'])) ?>"><td><strong><?= e($p['nama']) ?></strong></td>
          <td class="right num" data-v="<?= (float)$p['qty'] ?>"><?= angka($p['qty']) ?> <span class="muted small"><?= e($p['satuan']) ?></span></td>
          <td class="right num" data-v="<?= (int)$p['omzet'] ?>"><?= rupiah($p['omzet']) ?></td>
          <td class="right num pos-neg-pos" data-v="<?= (int)round($p['laba']) ?>"><?= rupiah(round($p['laba'])) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$produk): ?><tr><td colspan="4"><div class="empty"><span class="em">📊</span>Belum ada penjualan.</div></td></tr><?php endif; ?>
      </tbody>
      <?php if ($produk): ?><tfoot><tr><td>Total</td><td class="right num"><?= angka($sum['qty']) ?></td><td class="right num"><?= rupiah($sum['omzet']) ?></td><td class="right num"><?= rupiah($sum['laba']) ?></td></tr></tfoot><?php endif; ?>
    </table>
  </div>
</section>

<?php if (!$daily): ?>
<section class="card mt">
  <div class="card-head"><h2>Rincian per hari</h2></div>
  <div class="table-wrap" style="margin-top:12px">
    <table class="table"><thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Penjualan</th><th class="right">Laba kotor</th></tr></thead>
      <tbody><?php foreach (array_reverse($days) as $d): ?>
        <tr><td><?= e(hari_tgl($d['d'])) ?></td><td class="right num"><?= $d['trx'] ?></td><td class="right num"><?= $d['omzet'] ? rupiah($d['omzet']) : '<span class="muted">–</span>' ?></td><td class="right num"><?= $d['omzet'] ? rupiah($d['laba']) : '<span class="muted">–</span>' ?></td></tr>
      <?php endforeach; ?></tbody></table>
  </div>
</section>
<?php endif; ?>

<script>
(function () {
  const { rp, hbars } = MT;
  <?php if ($daily): ?>
  const hr = <?= json_encode(array_values($hourly)) ?>;
  const start = Math.max(0, Math.min(6, hr.findIndex((h) => h.omzet > 0) < 0 ? 6 : hr.findIndex((h) => h.omzet > 0))), end = Math.max(21, hr.map((h, i) => h.omzet > 0 ? i : 0).reduce((a, b) => Math.max(a, b), 0));
  const rows = hr.slice(start, end + 1), lab = rows.map((_, i) => String(start + i).padStart(2, '0') + '.00');
  MT.barChart(document.getElementById('repChart'), { labels: lab, every: 2, aria: 'Penjualan per jam', height: 260,
    series: [{ name: 'Penjualan', color: 'var(--green)', values: rows.map((r) => r.omzet) }],
    tip: (i) => `<b>Pukul ${lab[i]}</b><br>${rp(rows[i].omzet)}<br>${rows[i].trx} transaksi` });
  <?php else: ?>
  const days = <?= json_encode($days) ?>;
  const dl = (d) => { const x = new Date(d + 'T00:00:00'); return x.getDate() + ' ' + x.toLocaleDateString('id-ID', { month: 'short' }); };
  MT.barChart(document.getElementById('repChart'), { labels: days.map((d) => dl(d.d)), aria: 'Penjualan per hari', height: 260,
    series: [{ name: 'Penjualan', color: 'var(--green)', values: days.map((d) => d.omzet) }, { name: 'Laba', color: 'var(--orange)', values: days.map((d) => d.laba) }],
    tip: (i) => `<b>${dl(days[i].d)}</b><br>Penjualan: ${rp(days[i].omzet)}<br>Laba: ${rp(days[i].laba)}<br>${days[i].trx} transaksi` });
  <?php endif; ?>
  hbars(document.getElementById('katBars'), <?= json_encode(array_map(fn($k) => ['label' => $k['ikon'] . ' ' . $k['nama'], 'value' => (int)$k['omzet']], $kategori), JSON_UNESCAPED_UNICODE) ?>);
})();
</script>
<?php page_end(); ?>
