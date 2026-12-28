<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$today = date('Y-m-d');
$yday  = date('Y-m-d', strtotime('-1 day'));
$sum   = sales_summary($today, $today);
$sumY  = sales_summary($yday, $yday);
$kas   = cash_summary($today, $today);
$low   = low_stock_items(6);
$lowN  = low_stock_count();
$days  = daily_sales(date('Y-m-d', strtotime('-29 days')), $today);
$topToday = top_products($today, $today, 5);
$top30 = top_products(date('Y-m-d', strtotime('-29 days')), $today, 5);
$recent = db()->query("SELECT t.id, t.no_transaksi, t.tanggal, t.total, u.nama kasir,
                         (SELECT COUNT(*) FROM transaksi_item i WHERE i.transaksi_id = t.id) n
                       FROM transaksi t JOIN users u ON u.id = t.user_id WHERE t.status = 'selesai' ORDER BY t.id DESC LIMIT 6")->fetchAll();
$nBarang = (int)db()->query('SELECT COUNT(*) FROM barang WHERE aktif = 1')->fetchColumn();
$nilaiStok = (int)db()->query('SELECT COALESCE(SUM(stok * harga_beli),0) FROM barang WHERE aktif = 1')->fetchColumn();

$h = (int)date('G');
$sapa = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));

function delta_html(int $now, int $prev): string
{
    if ($prev <= 0) return $now > 0 ? '<span class="delta up">' . icon('arrowup') . 'Baru</span>' : '<span class="delta flat">–</span>';
    $p = round(($now - $prev) / $prev * 100);
    if ($p == 0) return '<span class="delta flat">sama</span>';
    return '<span class="delta ' . ($p > 0 ? 'up' : 'down') . '">' . icon($p > 0 ? 'arrowup' : 'arrowdown') . abs($p) . '%</span>';
}

page_start('Dashboard', 'dashboard');
?>
<section class="hero">
  <div>
    <h2><?= $sapa ?>, <?= e(explode(' ', current_user()['nama'])[0]) ?> 👋</h2>
    <p>Ringkasan warung hari ini. Data diperbarui otomatis <span class="live-dot" style="margin:0 4px"></span> setiap 30 detik.</p>
  </div>
  <div class="actions">
    <a class="btn btn-primary" href="<?= e(url('kasir.php')) ?>"><?= icon('cart') ?> Buka Kasir</a>
    <a class="btn btn-light" href="<?= e(url('stok.php?tab=masuk')) ?>"><?= icon('truck') ?> Stok Masuk</a>
    <a class="btn btn-light" href="<?= e(url('laporan.php')) ?>"><?= icon('chart') ?> Laporan Hari Ini</a>
  </div>
</section>

<div class="grid k4" id="kpis">
  <div class="card kpi hoverable">
    <div class="kpi-top"><span class="kpi-ico green"><?= icon('coins', 'lg') ?></span>Penjualan hari ini</div>
    <div class="kpi-value" id="kOmzet" data-count="<?= $sum['omzet'] ?>">Rp 0</div>
    <div class="kpi-foot" id="kOmzetFoot"><?= delta_html($sum['omzet'], $sumY['omzet']) ?> dibanding kemarin (<?= rupiah($sumY['omzet']) ?>)</div>
  </div>
  <div class="card kpi hoverable">
    <div class="kpi-top"><span class="kpi-ico navy"><?= icon('receipt', 'lg') ?></span>Transaksi hari ini</div>
    <div class="kpi-value" id="kTrx" data-count="<?= $sum['trx'] ?>" data-fmt="num">0</div>
    <div class="kpi-foot" id="kTrxFoot">Rata-rata <?= rupiah($sum['avg']) ?> / transaksi</div>
  </div>
  <div class="card kpi hoverable">
    <div class="kpi-top"><span class="kpi-ico orange"><?= icon('wallet', 'lg') ?></span>Saldo kas hari ini</div>
    <div class="kpi-value" id="kSaldo" data-count="<?= $kas['saldo'] ?>">Rp 0</div>
    <div class="kpi-foot" id="kSaldoFoot"><span class="pos-neg-pos">▲ <?= rupiah($kas['masuk']) ?></span> <span class="pos-neg-neg">▼ <?= rupiah($kas['keluar']) ?></span></div>
  </div>
  <a class="card kpi" href="<?= e(url('stok.php?filter=menipis')) ?>">
    <div class="kpi-top"><span class="kpi-ico <?= $lowN ? 'red' : 'green' ?>"><?= icon($lowN ? 'alert' : 'shield', 'lg') ?></span>Stok menipis</div>
    <div class="kpi-value" id="kLow" data-count="<?= $lowN ?>" data-fmt="num">0</div>
    <div class="kpi-foot"><?= $lowN ? 'Barang perlu segera diisi ulang' : 'Semua stok aman' ?> · dari <?= $nBarang ?> barang</div>
  </a>
</div>

<div class="grid main-side mt">
  <section class="card">
    <div class="card-head">
      <h2>Tren penjualan</h2>
      <div class="grow"></div>
      <div class="chips" id="rangeChips" style="padding:0">
        <button class="chip" data-n="7">7 hari</button><button class="chip active" data-n="14">14 hari</button><button class="chip" data-n="30">30 hari</button>
      </div>
    </div>
    <div class="card-body">
      <div class="row wrap" style="gap:22px;margin-bottom:6px">
        <div><div class="muted small">Total periode</div><div class="big-number num" id="trendTotal">–</div></div>
        <div><div class="muted small">Rata-rata / hari</div><div class="big-number num" id="trendAvg">–</div></div>
        <div class="legend" style="margin-left:auto"><span><i style="background:var(--green)"></i>Penjualan</span><span><i style="background:var(--orange)"></i>Laba kotor</span></div>
      </div>
      <div class="chart" id="trendChart"></div>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>Stok perlu perhatian</h2><div class="grow"></div><a class="btn btn-ghost btn-sm" href="<?= e(url('stok.php?filter=menipis')) ?>">Semua</a></div>
    <div class="card-body" style="padding-top:8px">
      <?php if (!$low): ?>
        <div class="empty" style="padding:30px"><span class="em">✅</span>Semua stok masih aman.</div>
      <?php endif; ?>
      <?php foreach ($low as $it): $habis = (float)$it['stok'] <= 0; $pct = $it['stok_min'] > 0 ? min(100, $it['stok'] / $it['stok_min'] * 100) : 0; ?>
        <div class="stat-line" style="align-items:center;gap:12px">
          <span class="notif-ico"><?= e($it['ikon'] ?: '📦') ?></span>
          <div style="flex:1;min-width:0">
            <div class="row" style="justify-content:space-between"><strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($it['nama']) ?></strong>
              <span class="small <?= $habis ? 'pos-neg-neg' : '' ?>" style="font-weight:800;white-space:nowrap"><?= $habis ? 'HABIS' : angka($it['stok']) . ' ' . e($it['satuan']) ?></span></div>
            <div class="progress <?= $habis ? 'red' : 'orange' ?>" style="margin-top:6px"><i data-w="<?= max(4, round($pct)) ?>"></i></div>
          </div>
          <a class="btn btn-ghost btn-icon" title="Tambah stok" href="<?= e(url('stok.php?tab=masuk&barang=' . $it['id'])) ?>"><?= icon('plus') ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<div class="grid k2 mt">
  <section class="card">
    <div class="card-head"><h2>Produk terlaris</h2><div class="grow"></div>
      <div class="chips" id="topChips" style="padding:0"><button class="chip active" data-w="30">30 hari</button><button class="chip" data-w="1">Hari ini</button></div></div>
    <div class="card-body"><div class="hbar" id="topBars"></div></div>
  </section>

  <section class="card">
    <div class="card-head"><h2>Transaksi terbaru</h2><span class="live-dot"></span><div class="grow"></div><a class="btn btn-ghost btn-sm" href="<?= e(url('riwayat.php')) ?>">Lihat semua</a></div>
    <div class="table-wrap" style="margin-top:10px">
      <table class="table" id="recentTable">
        <tbody id="recentBody">
        <?php foreach ($recent as $r): ?>
          <tr class="clickable" data-trx="<?= (int)$r['id'] ?>">
            <td><strong><?= e($r['no_transaksi']) ?></strong><br><span class="muted small"><?= e(date('H:i', strtotime($r['tanggal']))) ?> · <?= e($r['kasir']) ?> · <?= (int)$r['n'] ?> item</span></td>
            <td class="right"><strong class="num"><?= rupiah($r['total']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td><div class="empty" style="padding:26px"><span class="em">🧾</span>Belum ada transaksi.</div></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-body" style="padding-top:12px;border-top:1px solid var(--border)">
      <div class="row wrap" style="justify-content:space-between">
        <span class="muted small">Nilai stok (harga beli)</span><strong class="num"><?= rupiah($nilaiStok) ?></strong>
      </div>
    </div>
  </section>
</div>

<!-- Detail transaksi -->
<div class="modal-root" id="trxModal"><div class="modal-back"></div>
  <div class="modal" role="dialog" aria-modal="true"><div class="modal-head"><h3>Detail transaksi</h3><button class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body" id="trxBody"></div>
    <div class="modal-foot"><button class="btn btn-ghost" data-close-modal>Tutup</button><button class="btn btn-primary" id="trxPrint"><?= icon('printer') ?> Cetak struk</button></div></div></div>

<script>
const DASH = <?= json_encode([
    'days' => $days,
    'top' => ['30' => array_map(fn($r) => ['label' => $r['nama'], 'value' => (int)$r['omzet']], $top30), '1' => array_map(fn($r) => ['label' => $r['nama'], 'value' => (int)$r['omzet']], $topToday)],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
(function () {
  const { $, $$, rp, num, esc, barChart, hbars, countUp, api, openModal } = MT;
  const dLabel = (d) => { const x = new Date(d + 'T00:00:00'); return x.getDate() + ' ' + x.toLocaleDateString('id-ID', { month: 'short' }); };
  let range = 14, chart;
  function drawTrend() {
    const rows = DASH.days.slice(-range);
    const sum = rows.reduce((a, r) => a + r.omzet, 0);
    $('#trendTotal').textContent = rp(sum); $('#trendAvg').textContent = rp(sum / rows.length);
    const cfg = {
      labels: rows.map((r) => dLabel(r.d)), aria: 'Grafik penjualan harian', height: 270,
      series: [{ name: 'Penjualan', color: 'var(--green)', values: rows.map((r) => r.omzet) }, { name: 'Laba', color: 'var(--orange)', values: rows.map((r) => r.laba) }],
      tip: (i) => `<b>${new Date(rows[i].d + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' })}</b><br>Penjualan: ${rp(rows[i].omzet)}<br>Laba kotor: ${rp(rows[i].laba)}<br>${rows[i].trx} transaksi`,
    };
    if (chart) chart.redraw(cfg); else chart = barChart($('#trendChart'), cfg);
  }
  $('#rangeChips').addEventListener('click', (e) => { const c = e.target.closest('.chip'); if (!c) return; $$('#rangeChips .chip').forEach((x) => x.classList.toggle('active', x === c)); range = Number(c.dataset.n); drawTrend(); });
  drawTrend();

  hbars($('#topBars'), DASH.top['30']);
  $('#topChips').addEventListener('click', (e) => { const c = e.target.closest('.chip'); if (!c) return; $$('#topChips .chip').forEach((x) => x.classList.toggle('active', x === c)); hbars($('#topBars'), DASH.top[c.dataset.w]); });

  // Detail transaksi
  let cur = null;
  async function showTrx(id) {
    cur = id; $('#trxBody').innerHTML = '<div class="muted center" style="padding:30px">Memuat…</div>'; openModal('trxModal');
    const r = await fetch(`${APP.base}/api/transaksi.php?id=${id}`, { credentials: 'same-origin' }); $('#trxBody').innerHTML = await r.text();
  }
  document.addEventListener('click', (e) => { const tr = e.target.closest('tr[data-trx]'); if (tr) showTrx(tr.dataset.trx); });
  $('#trxPrint').addEventListener('click', () => cur && MT.printStruk(cur));

  // Real-time: perbarui KPI saat polling
  window.addEventListener('mt:live', (ev) => {
    const d = ev.detail; if (!d.today) return;
    countUp($('#kOmzet'), d.today.omzet); countUp($('#kTrx'), d.today.trx, num); countUp($('#kSaldo'), d.today.kas.saldo); countUp($('#kLow'), d.low.count, num);
    $('#kTrxFoot').textContent = 'Rata-rata ' + rp(d.today.avg) + ' / transaksi';
    $('#kSaldoFoot').innerHTML = `<span class="pos-neg-pos">▲ ${rp(d.today.kas.masuk)}</span> <span class="pos-neg-neg">▼ ${rp(d.today.kas.keluar)}</span>`;
    const last = DASH.days[DASH.days.length - 1]; if (last) { last.omzet = d.today.omzet; last.trx = d.today.trx; last.laba = d.today.laba; drawTrend(); }
    $('#recentBody').innerHTML = d.recent.map((r) => `<tr class="clickable" data-trx="${r.id}"><td><strong>${esc(r.no_transaksi)}</strong><br><span class="muted small">${r.tanggal.slice(11, 16)} · ${esc(r.kasir)}</span></td><td class="right"><strong class="num">${rp(r.total)}</strong></td></tr>`).join('');
  });
})();
</script>
<?php page_end(); ?>
