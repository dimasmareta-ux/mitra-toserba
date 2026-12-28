<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();
$user = current_user();

if (is_post()) {
    csrf_require();
    try {
        $act = $_POST['action'] ?? '';
        if ($act === 'add') {
            $tipe = ($_POST['tipe'] ?? '') === 'masuk' ? 'masuk' : 'keluar';
            $kat = in_array($_POST['kategori'] ?? '', ['operasional', 'lainnya'], true) ? $_POST['kategori'] : 'lainnya';
            $jml = int_in($_POST['jumlah'] ?? 0);
            $ket = post_str('keterangan', 255);
            $tgl = valid_date($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : date('Y-m-d');
            if ($jml <= 0) throw new DomainException('Jumlah harus lebih dari 0.');
            if ($ket === '') throw new DomainException('Keterangan wajib diisi.');
            $when = $tgl === date('Y-m-d') ? date('Y-m-d H:i:s') : $tgl . ' 12:00:00';
            $pdo->prepare('INSERT INTO arus_kas (tanggal, tipe, kategori, jumlah, keterangan, user_id) VALUES (?,?,?,?,?,?)')
                ->execute([$when, $tipe, $kat, $jml, $ket, $user['id']]);
            flash('ok', 'Catatan kas ' . ($tipe === 'masuk' ? 'pemasukan' : 'pengeluaran') . ' ditambahkan.');
        } elseif ($act === 'delete') {
            $st = $pdo->prepare('DELETE FROM arus_kas WHERE id = ? AND transaksi_id IS NULL AND mutasi_id IS NULL');
            $st->execute([(int)$_POST['id']]);
            flash($st->rowCount() ? 'ok' : 'error', $st->rowCount() ? 'Catatan dihapus.' : 'Catatan otomatis dari penjualan / stok tidak bisa dihapus.');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    }
    redirect('aruskas.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$today = date('Y-m-d');
$from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-01');
$to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] : $today;
if ($from > $to) [$from, $to] = [$to, $from];
$jenis = in_array($_GET['jenis'] ?? '', ['masuk', 'keluar'], true) ? $_GET['jenis'] : '';
$page = max(1, (int)($_GET['hal'] ?? 1));
$per = 20;
[$a, $b] = date_range($from, $to);

$sum = cash_summary($from, $to);
$st = $pdo->prepare("SELECT kategori, tipe, SUM(jumlah) j FROM arus_kas WHERE dibatalkan = 0 AND tanggal >= ? AND tanggal < ? GROUP BY kategori, tipe");
$st->execute([$a, $b]);
$byKat = [];
foreach ($st as $r) $byKat[$r['tipe']][$r['kategori']] = (int)$r['j'];

// harian
$st = $pdo->prepare("SELECT DATE(tanggal) d, SUM(CASE WHEN tipe='masuk' THEN jumlah ELSE 0 END) masuk, SUM(CASE WHEN tipe='keluar' THEN jumlah ELSE 0 END) keluar
                     FROM arus_kas WHERE dibatalkan = 0 AND tanggal >= ? AND tanggal < ? GROUP BY DATE(tanggal)");
$st->execute([$a, $b]);
$map = [];
foreach ($st as $r) $map[$r['d']] = $r;
$days = [];
$nDays = (int)((strtotime($to) - strtotime($from)) / 86400) + 1;
if ($nDays <= 62) {
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
        $d = date('Y-m-d', $t);
        $days[] = ['d' => $d, 'masuk' => (int)($map[$d]['masuk'] ?? 0), 'keluar' => (int)($map[$d]['keluar'] ?? 0)];
    }
}

$where = 'dibatalkan = 0 AND tanggal >= ? AND tanggal < ?';
$args = [$a, $b];
if ($jenis) { $where .= ' AND tipe = ?'; $args[] = $jenis; }
$cs = $pdo->prepare("SELECT COUNT(*) FROM arus_kas WHERE $where"); $cs->execute($args);
$totalRows = (int)$cs->fetchColumn(); $pages = max(1, (int)ceil($totalRows / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
$st = $pdo->prepare("SELECT k.*, u.nama oleh FROM arus_kas k LEFT JOIN users u ON u.id = k.user_id WHERE $where ORDER BY k.tanggal DESC, k.id DESC LIMIT $per OFFSET $off");
$st->execute($args);
$rows = $st->fetchAll();
$qs = fn(array $o = []) => '?' . http_build_query(array_filter(array_merge($_GET, $o), fn($v) => $v !== ''));
$quick = ['Hari ini' => [$today, $today], '7 hari' => [date('Y-m-d', strtotime('-6 days')), $today], 'Bulan ini' => [date('Y-m-01'), $today], 'Bulan lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))]];

page_start('Arus Kas', 'aruskas');
?>
<div class="row wrap" style="margin-bottom:18px">
  <div class="chips" style="padding:0">
    <?php foreach ($quick as $l => [$f, $t]): ?><a class="chip <?= $from === $f && $to === $t ? 'active' : '' ?>" href="<?= e($qs(['dari' => $f, 'sampai' => $t, 'hal' => ''])) ?>"><?= e($l) ?></a><?php endforeach; ?>
  </div>
  <div class="grow"></div>
  <form class="row" method="get" style="gap:8px"><input class="input" type="date" name="dari" value="<?= e($from) ?>" style="width:auto"><span class="muted">s/d</span><input class="input" type="date" name="sampai" value="<?= e($to) ?>" style="width:auto"><button class="btn btn-ghost">Terapkan</button></form>
  <button class="btn btn-primary" data-open-modal="kasModal"><?= icon('plus') ?> Catat Kas</button>
</div>

<div class="grid k3">
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico green"><?= icon('arrowdown', 'lg') ?></span>Kas masuk</div><div class="kpi-value pos-neg-pos" data-count="<?= $sum['masuk'] ?>">Rp 0</div>
    <div class="kpi-foot">Penjualan <?= rupiah($byKat['masuk']['penjualan'] ?? 0) ?><?= !empty($byKat['masuk']['lainnya']) ? ' · Lainnya ' . rupiah($byKat['masuk']['lainnya']) : '' ?></div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico red"><?= icon('arrowup', 'lg') ?></span>Kas keluar</div><div class="kpi-value pos-neg-neg" data-count="<?= $sum['keluar'] ?>">Rp 0</div>
    <div class="kpi-foot">Stok <?= rupiah($byKat['keluar']['pembelian_stok'] ?? 0) ?> · Operasional <?= rupiah($byKat['keluar']['operasional'] ?? 0) ?></div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico orange"><?= icon('wallet', 'lg') ?></span>Saldo periode</div><div class="kpi-value <?= $sum['saldo'] >= 0 ? 'pos-neg-pos' : 'pos-neg-neg' ?>" data-count="<?= $sum['saldo'] ?>">Rp 0</div>
    <div class="kpi-foot"><?= e(tgl($from)) ?><?= $from !== $to ? ' – ' . e(tgl($to)) : '' ?></div></div>
</div>

<?php if ($days): ?>
<section class="card mt">
  <div class="card-head"><h2>Kas masuk vs keluar per hari</h2><div class="grow"></div><div class="legend"><span><i style="background:var(--green)"></i>Masuk</span><span><i style="background:var(--red)"></i>Keluar</span></div></div>
  <div class="card-body"><div class="chart" id="kasChart"></div></div>
</section>
<script>
(function () {
  const rows = <?= json_encode($days) ?>;
  const dl = (d) => { const x = new Date(d + 'T00:00:00'); return x.getDate() + ' ' + x.toLocaleDateString('id-ID', { month: 'short' }); };
  MT.barChart(document.getElementById('kasChart'), { labels: rows.map((r) => dl(r.d)), aria: 'Kas masuk dan keluar per hari', height: 250,
    series: [{ name: 'Masuk', color: 'var(--green)', values: rows.map((r) => r.masuk) }, { name: 'Keluar', color: 'var(--red)', values: rows.map((r) => r.keluar) }],
    tip: (i) => `<b>${dl(rows[i].d)}</b><br>Masuk: ${MT.rp(rows[i].masuk)}<br>Keluar: ${MT.rp(rows[i].keluar)}<br>Bersih: ${MT.rp(rows[i].masuk - rows[i].keluar)}` });
})();
</script>
<?php endif; ?>

<section class="card mt">
  <div class="card-head"><h2>Buku kas</h2><div class="grow"></div>
    <div class="chips" style="padding:0"><a class="chip <?= !$jenis ? 'active' : '' ?>" href="<?= e($qs(['jenis' => '', 'hal' => ''])) ?>">Semua</a><a class="chip <?= $jenis === 'masuk' ? 'active' : '' ?>" href="<?= e($qs(['jenis' => 'masuk', 'hal' => ''])) ?>">Masuk</a><a class="chip <?= $jenis === 'keluar' ? 'active' : '' ?>" href="<?= e($qs(['jenis' => 'keluar', 'hal' => ''])) ?>">Keluar</a></div></div>
  <div class="table-wrap" style="margin-top:12px">
    <table class="table">
      <thead><tr><th>Waktu</th><th>Keterangan</th><th>Kategori</th><th class="right">Jumlah</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $auto = $r['transaksi_id'] || $r['mutasi_id']; ?>
        <tr><td class="nowrap"><?= e(tgl($r['tanggal'], true, true)) ?></td>
          <td><?= e($r['keterangan']) ?><?= $r['oleh'] ? '<br><span class="muted small">oleh ' . e($r['oleh']) . '</span>' : '' ?></td>
          <td><span class="pill <?= $r['tipe'] === 'masuk' ? 'green' : 'orange' ?>"><?= e(KAS_LABEL[$r['kategori']]) ?></span><?= $auto ? ' <span class="muted small">otomatis</span>' : '' ?></td>
          <td class="right num"><strong class="<?= $r['tipe'] === 'masuk' ? 'pos-neg-pos' : 'pos-neg-neg' ?>"><?= $r['tipe'] === 'masuk' ? '+' : '−' ?><?= rupiah($r['jumlah']) ?></strong></td>
          <td class="right"><?php if (!$auto): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-danger btn-icon" data-danger data-confirm="Catatan kas ini akan dihapus." data-confirm-title="Hapus catatan?" data-confirm-ok="Ya, hapus" title="Hapus"><?= icon('trash') ?></button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5"><div class="empty"><span class="em">💰</span>Belum ada catatan kas pada periode ini.</div></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalRows > $per): ?><div class="pager"><span class="muted small"><?= $totalRows ?> catatan</span><div class="pages">
    <?php if ($page > 1): ?><a href="<?= e($qs(['hal' => $page - 1])) ?>"><?= icon('chevl') ?></a><?php endif; ?>
    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?><?= $i === $page ? '<span class="cur">' . $i . '</span>' : '<a href="' . e($qs(['hal' => $i])) . '">' . $i . '</a>' ?><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e($qs(['hal' => $page + 1])) ?>"><?= icon('chevr') ?></a><?php endif; ?></div></div><?php endif; ?>
</section>

<div class="modal-root" id="kasModal"><div class="modal-back"></div>
  <form class="modal" method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="modal-head"><h3>Catat kas manual</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <p class="muted" style="margin-bottom:14px">Penjualan dan pembelian stok tercatat otomatis. Gunakan form ini untuk biaya lain, mis. listrik, plastik, gaji, atau modal tambahan.</p>
      <div class="form-grid">
        <div class="field full"><label>Jenis</label>
          <div class="tabs" style="width:100%"><label class="tab active" style="flex:1;justify-content:center;cursor:pointer"><input type="radio" name="tipe" value="keluar" checked hidden>Pengeluaran</label><label class="tab" style="flex:1;justify-content:center;cursor:pointer"><input type="radio" name="tipe" value="masuk" hidden>Pemasukan lain</label></div></div>
        <div class="field"><label for="kKat">Kategori</label><select class="input" id="kKat" name="kategori"><option value="operasional">Operasional</option><option value="lainnya">Lainnya</option></select></div>
        <div class="field"><label for="kTgl">Tanggal</label><input class="input" type="date" id="kTgl" name="tanggal" value="<?= e($today) ?>" max="<?= e($today) ?>"></div>
        <div class="field full"><label for="kJml">Jumlah *</label><div class="input-prefix"><span>Rp</span><input class="input" id="kJml" name="jumlah" data-money inputmode="numeric" required placeholder="0"></div></div>
        <div class="field full"><label for="kKet">Keterangan *</label><input class="input" id="kKet" name="keterangan" required maxlength="255" placeholder="mis. Bayar listrik bulan Desember"></div>
      </div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn btn-primary"><?= icon('check') ?> Simpan</button></div>
  </form></div>
<script>
document.querySelectorAll('#kasModal input[name=tipe]').forEach(function (r) {
  r.addEventListener('change', function () { document.querySelectorAll('#kasModal .tabs .tab').forEach(function (t) { t.classList.toggle('active', t.contains(r) && r.checked); }); });
});
</script>
<?php page_end(); ?>
