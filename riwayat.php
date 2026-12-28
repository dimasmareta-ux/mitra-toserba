<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$today = date('Y-m-d');
$from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : $today;
$to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] : $today;
if ($from > $to) [$from, $to] = [$to, $from];
$q      = trim((string)($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['selesai', 'batal'], true) ? $_GET['status'] : '';
$kasirF = is_admin() ? (int)($_GET['kasir'] ?? 0) : (int)current_user()['id'];
$page   = max(1, (int)($_GET['hal'] ?? 1));
$per    = 15;

[$a, $b] = date_range($from, $to);
$where = ['t.tanggal >= ?', 't.tanggal < ?'];
$args  = [$a, $b];
if ($q !== '') { $where[] = '(t.no_transaksi LIKE ? OR EXISTS (SELECT 1 FROM transaksi_item i WHERE i.transaksi_id = t.id AND i.nama LIKE ?))'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($status) { $where[] = 't.status = ?'; $args[] = $status; }
if ($kasirF) { $where[] = 't.user_id = ?'; $args[] = $kasirF; }
$W = implode(' AND ', $where);

$st = db()->prepare("SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN t.status='selesai' THEN t.total END),0) omzet,
                            SUM(t.status='batal') batal FROM transaksi t WHERE $W");
$st->execute($args);
$agg = $st->fetch();
$totalRows = (int)$agg['c'];
$pages = max(1, (int)ceil($totalRows / $per));
$page = min($page, $pages);
$off = ($page - 1) * $per;

$st = db()->prepare("SELECT t.*, u.nama kasir, (SELECT COUNT(*) FROM transaksi_item i WHERE i.transaksi_id = t.id) n,
                            (SELECT GROUP_CONCAT(i.nama ORDER BY i.id SEPARATOR ', ') FROM transaksi_item i WHERE i.transaksi_id = t.id) ringkas
                     FROM transaksi t JOIN users u ON u.id = t.user_id WHERE $W ORDER BY t.id DESC LIMIT $per OFFSET $off");
$st->execute($args);
$rows = $st->fetchAll();
$kasirs = is_admin() ? db()->query("SELECT id, nama FROM users ORDER BY nama")->fetchAll() : [];

function qs(array $over = []): string
{
    $p = array_merge($_GET, $over);
    return '?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 0));
}
$quick = [
    'Hari ini'  => [$today, $today],
    'Kemarin'   => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
    '7 hari'    => [date('Y-m-d', strtotime('-6 days')), $today],
    'Bulan ini' => [date('Y-m-01'), $today],
];

page_start('Riwayat Transaksi', 'riwayat');
?>
<div class="grid k3" style="margin-bottom:18px">
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico navy"><?= icon('receipt', 'lg') ?></span>Transaksi ditemukan</div><div class="kpi-value num"><?= number_format($totalRows, 0, ',', '.') ?></div>
    <div class="kpi-foot"><?= e(tgl($from)) ?><?= $from !== $to ? ' – ' . e(tgl($to)) : '' ?></div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico green"><?= icon('coins', 'lg') ?></span>Total penjualan (selesai)</div><div class="kpi-value num"><?= rupiah($agg['omzet']) ?></div>
    <div class="kpi-foot">Tidak termasuk transaksi dibatalkan</div></div>
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico red"><?= icon('ban', 'lg') ?></span>Dibatalkan</div><div class="kpi-value num"><?= (int)$agg['batal'] ?></div>
    <div class="kpi-foot"><?= $agg['batal'] ? 'Stok sudah dikembalikan' : 'Tidak ada pembatalan' ?></div></div>
</div>

<section class="card">
  <form class="toolbar" method="get" id="filterForm">
    <div class="input-icon"><?= icon('search') ?><input class="input" name="q" value="<?= e($q) ?>" placeholder="No. transaksi atau nama barang…"></div>
    <div class="row" style="gap:8px"><input class="input" type="date" name="dari" value="<?= e($from) ?>" max="<?= e($today) ?>" style="width:auto"><span class="muted">s/d</span><input class="input" type="date" name="sampai" value="<?= e($to) ?>" max="<?= e($today) ?>" style="width:auto"></div>
    <?php if (is_admin()): ?>
    <select class="input" name="kasir"><option value="">Semua kasir</option><?php foreach ($kasirs as $k): ?><option value="<?= (int)$k['id'] ?>" <?= $kasirF === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?></select>
    <?php endif; ?>
    <select class="input" name="status"><option value="">Semua status</option><option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option><option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Dibatalkan</option></select>
    <button class="btn btn-navy" type="submit">Terapkan</button>
  </form>
  <div class="chips" style="padding:12px 20px 0">
    <?php foreach ($quick as $label => [$f, $t]): $on = $from === $f && $to === $t; ?>
      <a class="chip <?= $on ? 'active' : '' ?>" href="<?= e(qs(['dari' => $f, 'sampai' => $t, 'hal' => ''])) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="table-wrap" style="margin-top:8px">
    <table class="table">
      <thead><tr><th>No. transaksi</th><th>Waktu</th><th>Barang</th><?php if (is_admin()): ?><th>Kasir</th><?php endif; ?><th class="right">Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="clickable" data-trx="<?= (int)$r['id'] ?>" data-status="<?= e($r['status']) ?>" data-no="<?= e($r['no_transaksi']) ?>">
          <td><strong><?= e($r['no_transaksi']) ?></strong></td>
          <td class="nowrap"><?= e(tgl($r['tanggal'], true, true)) ?></td>
          <td style="max-width:300px"><div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?= e($r['ringkas']) ?>"><?= e($r['ringkas']) ?></div><span class="muted small"><?= (int)$r['n'] ?> jenis barang</span></td>
          <?php if (is_admin()): ?><td><?= e($r['kasir']) ?></td><?php endif; ?>
          <td class="right num"><strong <?= $r['status'] === 'batal' ? 'style="text-decoration:line-through;opacity:.6"' : '' ?>><?= rupiah($r['total']) ?></strong></td>
          <td><?= $r['status'] === 'selesai' ? '<span class="pill green">Selesai</span>' : '<span class="pill red">Batal</span>' ?></td>
          <td class="right"><button class="btn btn-ghost btn-sm" type="button"><?= icon('eye') ?> Detail</button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7"><div class="empty"><span class="em">🧾</span>Tidak ada transaksi pada rentang ini.<br><span class="small">Coba ubah tanggal atau kata kunci pencarian.</span></div></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalRows > $per): ?>
  <div class="pager"><span class="muted small">Menampilkan <?= $off + 1 ?>–<?= min($off + $per, $totalRows) ?> dari <?= $totalRows ?></span>
    <div class="pages">
      <?php if ($page > 1): ?><a href="<?= e(qs(['hal' => $page - 1])) ?>" aria-label="Sebelumnya"><?= icon('chevl') ?></a><?php endif; ?>
      <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
        <?= $i === $page ? '<span class="cur">' . $i . '</span>' : '<a href="' . e(qs(['hal' => $i])) . '">' . $i . '</a>' ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?><a href="<?= e(qs(['hal' => $page + 1])) ?>" aria-label="Berikutnya"><?= icon('chevr') ?></a><?php endif; ?>
    </div></div>
  <?php endif; ?>
</section>

<div class="modal-root" id="trxModal"><div class="modal-back"></div>
  <div class="modal" role="dialog" aria-modal="true"><div class="modal-head"><h3 id="trxTitle">Detail transaksi</h3><button class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body" id="trxBody"></div>
    <div class="modal-foot">
      <?php if (is_admin()): ?><button class="btn btn-danger" id="trxVoid" style="margin-right:auto"><?= icon('ban') ?> Batalkan transaksi</button><?php endif; ?>
      <button class="btn btn-ghost" data-close-modal>Tutup</button><button class="btn btn-primary" id="trxPrint"><?= icon('printer') ?> Cetak ulang struk</button></div></div></div>

<?php if (is_admin()): ?>
<div class="modal-root" id="voidModal"><div class="modal-back"></div>
  <div class="modal narrow" role="dialog" aria-modal="true">
    <div class="modal-body center" style="padding-top:28px">
      <div class="confirm-ico"><?= icon('ban') ?></div>
      <h3 style="font-family:var(--serif);font-size:20px;margin-bottom:6px">Batalkan transaksi?</h3>
      <p class="muted" id="voidInfo" style="margin-bottom:14px"></p>
      <p class="small muted" style="margin-bottom:12px">Stok barang akan dikembalikan dan uang masuk dari transaksi ini dihapus dari arus kas.</p>
      <div class="field" style="text-align:left"><label for="voidReason">Alasan pembatalan</label><input class="input" id="voidReason" maxlength="200" placeholder="mis. salah input barang"></div>
    </div>
    <div class="modal-foot" style="justify-content:center"><button class="btn btn-ghost" data-close-modal>Kembali</button><button class="btn btn-danger" id="voidGo">Ya, batalkan</button></div></div></div>
<?php endif; ?>

<script>
(function () {
  const { $, openModal, closeModal, api, toast } = MT;
  let cur = null, curStatus = null, curNo = '';
  async function show(id, status, no) {
    cur = id; curStatus = status; curNo = no;
    $('#trxBody').innerHTML = '<div class="muted center" style="padding:30px">Memuat…</div>'; openModal('trxModal');
    const v = $('#trxVoid'); if (v) v.hidden = status === 'batal';
    const r = await fetch(`${APP.base}/api/transaksi.php?id=${id}`, { credentials: 'same-origin' }); $('#trxBody').innerHTML = await r.text();
  }
  document.querySelector('.table').addEventListener('click', (e) => { const tr = e.target.closest('tr[data-trx]'); if (tr) show(tr.dataset.trx, tr.dataset.status, tr.dataset.no); });
  $('#trxPrint').addEventListener('click', () => cur && MT.printStruk(cur));
  $('#trxVoid')?.addEventListener('click', () => { $('#voidInfo').textContent = curNo; $('#voidReason').value = ''; openModal('voidModal'); });
  $('#voidGo')?.addEventListener('click', async () => {
    const btn = $('#voidGo'); btn.disabled = true;
    const r = await api('api/batal.php', { id: cur, alasan: $('#voidReason').value });
    btn.disabled = false;
    if (r && r.ok) { toast('Transaksi dibatalkan, stok dikembalikan.'); setTimeout(() => location.reload(), 700); }
    else toast((r && r.error) || 'Gagal membatalkan.', 'error');
  });
})();
</script>
<?php page_end(); ?>
