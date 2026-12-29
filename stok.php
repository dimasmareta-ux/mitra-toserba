<?php
// Modul Manajemen Stok - Menampilkan ringkasan level stok (aman/menipis/habis),
// pencatatan stok masuk (opsional masuk arus kas), penyesuaian stok (rusak/opname),
// serta riwayat kartu stok/mutasi barang.
// Dokumentasi diperbarui oleh: tomasalvaadison
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$pdo = db();$admin = is_admin();
$tab =$_GET['tab'] ?? 'ringkasan';
if (!$admin || !in_array($tab, ['ringkasan', 'masuk', 'sesuaikan', 'mutasi'], true)) $tab = 'ringkasan';$user = current_user();

/* ---------------- Aksi POST (admin) ---------------- */
if (is_post()) {
    require_admin();
    csrf_require();
    $act =$_POST['action'] ?? '';
    try {
        $bid = (int)($_POST['barang_id'] ?? 0);
        if (!$bid) throw new DomainException('Pilih barang terlebih dahulu.');

        if ($act === 'masuk') {
            $qty = dec_in($_POST['qty'] ?? 0);
            $harga = int_in($_POST['harga_beli'] ?? 0);
            $supplier = post_str('supplier', 100);$ket = post_str('keterangan', 255);
            $catatKas = !empty($_POST['catat_kas']);
            if ($qty <= 0) throw new DomainException('Jumlah stok masuk harus lebih dari 0.');$nama = in_transaction(function (PDO $pdo) use ($bid, $qty,$harga, $supplier,$ket, $catatKas,$user) {
                $b =$pdo->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
                $b->execute([$bid]);
                $row =$b->fetch();
                if (!$row) throw new DomainException('Barang tidak ditemukan.');
                if (!(int)$row['desimal'] && abs($qty - round($qty)) > 0.0001) throw new DomainException($row['nama'] . ' tidak boleh pecahan.');
                $now = date('Y-m-d H:i:s');$mid = apply_stock($pdo,$row, 'masuk', $qty, ['harga_beli' =>$harga ?: null, 'supplier' => $supplier ?: null, 'keterangan' => $ket ?: null, 'user_id' => $user['id'], 'at' =>$now]);
                if ($harga > 0)$pdo->prepare('UPDATE barang SET harga_beli = ? WHERE id = ?')->execute([$harga,$bid]);
                if ($catatKas && $harga > 0) {$pdo->prepare("INSERT INTO arus_kas (tanggal, tipe, kategori, jumlah, keterangan, mutasi_id, user_id) VALUES (?, 'keluar', 'pembelian_stok', ?, ?, ?, ?)")
                        ->execute([$now, (int)round($qty * $harga), 'Beli ' . $row['nama'] . ' x' . angka($qty) . ($supplier ? ' (' . $supplier . ')' : ''), $mid,$user['id']]);
                }
                return $row['nama'];
            });
            flash('ok', "Stok $nama bertambah " . angka($qty) . '.');
            redirect('stok.php?tab=masuk');
        } elseif ($act === 'sesuaikan') {$jenis = $_POST['jenis'] ?? '';$qty = dec_in($_POST['qty'] ?? 0);$ket = post_str('keterangan', 255);
            if (!in_array($jenis, ['rusak', 'koreksi_kurang', 'koreksi_tambah'], true)) throw new DomainException('Jenis penyesuaian tidak valid.');
            if ($qty <= 0) throw new DomainException('Jumlah harus lebih dari 0.');
            if ($ket === '') throw new DomainException('Keterangan wajib diisi agar bisa ditelusuri.');$nama = in_transaction(function (PDO $pdo) use ($bid, $qty,$jenis, $ket,$user) {
                $b =$pdo->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
                $b->execute([$bid]);
                $row =$b->fetch();
                if (!$row) throw new DomainException('Barang tidak ditemukan.');
                apply_stock($pdo,$row, $jenis,$jenis === 'koreksi_tambah' ? $qty : -$qty, ['keterangan' => $ket, 'user_id' =>$user['id']]);
                return $row['nama'];
            });
            flash('ok', "Penyesuaian stok $nama tersimpan.");
            redirect('stok.php?tab=sesuaikan');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
        redirect('stok.php?tab=' . urlencode($tab));
    }
}

/* ---------------- Data ---------------- */
$all =$pdo->query('SELECT b.*, k.nama kat_nama, k.ikon FROM barang b LEFT JOIN kategori k ON k.id = b.kategori_id WHERE b.aktif = 1 ORDER BY b.nama')->fetchAll();
$stat = ['total' => count($all), 'menipis' => 0, 'habis' => 0, 'nilai' => 0];
foreach ($all as &$b) {
    $b['_s'] =$b['stok'] <= 0 ? 'habis' : ($b['stok'] <=$b['stok_min'] ? 'menipis' : 'aman');
    if ($b['_s'] === 'habis')$stat['habis']++;
    elseif ($b['_s'] === 'menipis') $stat['menipis']++;$stat['nilai'] += $b['stok'] *$b['harga_beli'];
}
unset($b);
$combo = array_map(fn($b) => ['id' => (int)$b['id'], 'kode' =>$b['kode'], 'nama' => $b['nama'], 'satuan' =>$b['satuan'], 'stok' => (float)$b['stok'], 'ikon' =>$b['ikon'], 'beli' => (int)$b['harga_beli'], 'desimal' => (int)$b['desimal']], $all);$preBarang = (int)($_GET['barang'] ?? 0);$filterInit = in_array($_GET['filter'] ?? '', ['menipis', 'habis'], true) ?$_GET['filter'] : '';

page_start($admin ? 'Kelola Stok' : 'Cek Stok', 'stok');
?>
<?php if ($admin): ?>
<div class="tabs" style="margin-bottom:18px">
  <a class="tab <?= $tab === 'ringkasan' ? 'active' : '' ?>" href="?tab=ringkasan"><?= icon('layers') ?> Ringkasan stok</a>
  <a class="tab <?= $tab === 'masuk' ? 'active' : '' ?>" href="?tab=masuk"><?= icon('truck') ?> Stok masuk</a>
  <a class="tab <?= $tab === 'sesuaikan' ? 'active' : '' ?>" href="?tab=sesuaikan"><?= icon('edit') ?> Penyesuaian</a>
  <a class="tab <?= $tab === 'mutasi' ? 'active' : '' ?>" href="?tab=mutasi"><?= icon('history') ?> Kartu stok</a>
</div>
<?php endif; ?>

<?php if ($tab === 'ringkasan'): ?>
<div class="grid k4" style="margin-bottom:18px">
  <div class="card kpi"><div class="kpi-top"><span class="kpi-ico navy"><?= icon('box', 'lg') ?></span>Jenis barang</div><div class="kpi-value num"><?= $stat['total'] ?></div><div class="kpi-foot">barang aktif</div></div>
  <button class="card kpi" style="text-align:left;cursor:pointer;font:inherit;color:inherit" data-quick="menipis"><div class="kpi-top"><span class="kpi-ico orange"><?= icon('alert', 'lg') ?></span>Stok menipis</div><div class="kpi-value num"><?= $stat['menipis'] ?></div><div class="kpi-foot">klik untuk menyaring</div></button>
  <button class="card kpi" style="text-align:left;cursor:pointer;font:inherit;color:inherit" data-quick="habis"><div class="kpi-top"><span class="kpi-ico red"><?= icon('ban', 'lg') ?></span>Stok habis</div><div class="kpi-value num"><?= $stat['habis'] ?></div><div class="kpi-foot">klik untuk menyaring</div></button>
  <?php if ($admin): ?><div class="card kpi"><div class="kpi-top"><span class="kpi-ico green"><?= icon('coins', 'lg') ?></span>Nilai stok</div><div class="kpi-value num" style="font-size:24px"><?= rupiah($stat['nilai']) ?></div><div class="kpi-foot">berdasarkan harga beli</div></div><?php endif; ?>
</div>

<section class="card">
  <div class="toolbar">
    <div class="input-icon"><?= icon('search') ?><input class="input" data-table-search="#tbStok" placeholder="Cari barang…"></div>
    <select class="input" id="stokFilter" data-table-filter="#tbStok|status"><option value="">Semua status</option><option value="aman">Aman</option><option value="menipis">Menipis</option><option value="habis">Habis</option></select>
    <span class="muted small" style="margin-left:auto" data-count-for="#tbStok"></span>
  </div>
  <div class="table-wrap">
    <table class="table" id="tbStok" data-smart>
      <thead><tr><th class="sortable">Barang</th><th class="sortable">Kategori</th><th class="sortable" data-sort="num" style="min-width:200px">Level stok</th><th class="sortable right" data-sort="num">Minimum</th><?php if ($admin): ?><th class="sortable right" data-sort="num">Nilai</th><?php endif; ?><th>Status</th><?php if ($admin): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($all as$b):
          $pct =$b['stok_min'] > 0 ? min(100, max(3, $b['stok'] / ($b['stok_min'] * 3) * 100)) : 100;
          if ($b['stok'] <= 0)$pct = 3;
      ?>
        <tr data-search="<?= e(mb_strtolower($b['nama'] . ' ' .$b['kode'] . ' ' . $b['kat_nama'])) ?>" data-status="<?= $b['_s'] ?>">
          <td><div class="cell-main"><span class="cell-ico"><?= e($b['ikon'] ?: '📦') ?></span><div><strong><?= e($b['nama']) ?></strong><small><?= e($b['kode']) ?></small></div></div></td>
          <td><?= e($b['kat_nama'] ?: '—') ?></td>
          <td data-v="<?= (float)$b['stok'] ?>"><div class="row" style="gap:10px"><div class="progress <?= $b['_s'] === 'habis' ? 'red' : ($b['_s'] === 'menipis' ? 'orange' : '') ?>" style="flex:1"><i data-w="<?= round($pct) ?>"></i></div><strong class="num nowrap"><?= angka($b['stok']) ?> <span class="muted small" style="font-weight:600"><?= e($b['satuan']) ?></span></strong></div></td>
          <td class="right num muted"><?= angka($b['stok_min']) ?></td>
          <?php if ($admin): ?><td class="right num" data-v="<?= (int)round($b['stok'] *$b['harga_beli']) ?>"><?= rupiah(round($b['stok'] *$b['harga_beli'])) ?></td><?php endif; ?>
          <td><?= match ($b['_s']) { 'aman' => '<span class="pill green">Aman</span>', 'menipis' => '<span class="pill orange">Menipis</span>', default => '<span class="pill red">Habis</span>' } ?></td>
          <?php if ($admin): ?><td class="right"><a class="btn btn-ghost btn-sm" href="?tab=masuk&barang=<?= (int)$b['id'] ?>"><?= icon('plus') ?> Stok</a></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <tr class="js-empty" hidden><td colspan="7"><div class="empty"><span class="em">📦</span>Tidak ada barang yang cocok.</div></td></tr>
      </tbody>
    </table>
  </div>
</section>
<script>
(function () {
  const sel = document.getElementById('stokFilter');
  const apply = (v) => { sel.value = v; sel.dispatchEvent(new Event('change')); };
  document.querySelectorAll('[data-quick]').forEach((b) => b.addEventListener('click', () => { apply(sel.value === b.dataset.quick ? '' : b.dataset.quick); document.getElementById('tbStok').scrollIntoView({ behavior: 'smooth', block: 'start' }); }));
  <?php if ($filterInit): ?>apply(<?= json_encode($filterInit) ?>);<?php endif; ?>
})();
</script>

<?php elseif ($tab === 'masuk'): ?>
<?php
$recent =$pdo->query("SELECT m.*, b.nama, b.satuan, u.nama oleh FROM stok_mutasi m JOIN barang b ON b.id = m.barang_id LEFT JOIN users u ON u.id = m.user_id
                       WHERE m.tipe = 'masuk' ORDER BY m.id DESC LIMIT 8")->fetchAll();
?>
<div class="grid main-side">
  <section class="card">
    <div class="card-head"><h2>Catat stok masuk</h2></div>
    <form class="card-body" method="post" id="masukForm" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="masuk"><input type="hidden" name="barang_id" id="mBarang">
      <div class="form-grid">
        <div class="field full"><label>Barang *</label><div id="mCombo"></div></div>
        <div class="full" id="mInfo" hidden><div class="alert" style="background:var(--blue-bg);color:var(--navy-600)" id="mInfoText"></div></div>
        <div class="field"><label for="mQty">Jumlah masuk *</label><input class="input" id="mQty" name="qty" inputmode="decimal" required placeholder="0"><span class="hint" id="mUnit">&nbsp;</span></div>
        <div class="field"><label for="mHarga">Harga beli per satuan</label><div class="input-prefix"><span>Rp</span><input class="input" id="mHarga" name="harga_beli" data-money inputmode="numeric" placeholder="0"></div></div>
        <div class="field"><label for="mSup">Supplier / toko</label><input class="input" id="mSup" name="supplier" maxlength="100" placeholder="mis. Grosir Natar"></div>
        <div class="field"><label for="mKet">Catatan</label><input class="input" id="mKet" name="keterangan" maxlength="255" placeholder="opsional"></div>
        <div class="full"><label class="check"><input type="checkbox" name="catat_kas" value="1" checked> Catat sebagai pengeluaran kas <span class="muted small" id="mTotal"></span></label></div>
      </div>
      <div class="row" style="margin-top:18px;justify-content:flex-end"><button class="btn btn-green btn-lg" type="submit" id="mSubmit" disabled><?= icon('check') ?> Simpan stok masuk</button></div>
    </form>
  </section>
  <section class="card">
    <div class="card-head"><h2>Stok masuk terakhir</h2></div>
    <div class="card-body" style="padding-top:8px">
      <?php foreach ($recent as$m): ?>
        <div class="stat-line" style="gap:10px"><div><strong><?= e($m['nama']) ?></strong><br><span class="muted small"><?= e(tgl($m['created_at'], true, true)) ?><?= $m['supplier'] ? ' · ' . e($m['supplier']) : '' ?></span></div>
          <div class="right"><span class="pill green">+<?= angka($m['qty']) ?> <?= e($m['sat