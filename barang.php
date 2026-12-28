<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();

if (is_post()) {
    csrf_require();
    $act = $_POST['action'] ?? '';
    $user = current_user();
    try {
        if ($act === 'save_barang') {
            $id = (int)($_POST['id'] ?? 0);
            $kode = strtoupper(preg_replace('/\s+/', '', post_str('kode', 30)));
            $nama = post_str('nama', 150);
            $kat = (int)($_POST['kategori_id'] ?? 0) ?: null;
            $satuan = post_str('satuan', 20) ?: 'pcs';
            $beli = int_in($_POST['harga_beli'] ?? 0);
            $jual = int_in($_POST['harga_jual'] ?? 0);
            $min = max(0, dec_in($_POST['stok_min'] ?? 0));
            $desimal = !empty($_POST['desimal']) ? 1 : 0;
            if ($nama === '') throw new DomainException('Nama barang wajib diisi.');
            if ($kode === '') $kode = next_kode();
            if ($jual <= 0) throw new DomainException('Harga jual harus lebih dari 0.');
            $dup = $pdo->prepare('SELECT id FROM barang WHERE kode = ? AND id <> ?');
            $dup->execute([$kode, $id]);
            if ($dup->fetch()) throw new DomainException("Kode $kode sudah dipakai barang lain.");

            if ($id) {
                $pdo->prepare('UPDATE barang SET kode=?, nama=?, kategori_id=?, satuan=?, harga_beli=?, harga_jual=?, stok_min=?, desimal=? WHERE id=?')
                    ->execute([$kode, $nama, $kat, $satuan, $beli, $jual, $min, $desimal, $id]);
                flash('ok', "Barang \"$nama\" diperbarui.");
            } else {
                $stok = max(0, dec_in($_POST['stok_awal'] ?? 0));
                if (!$desimal && abs($stok - round($stok)) > 0.0001) throw new DomainException('Stok awal harus bilangan bulat untuk barang non-pecahan.');
                in_transaction(function (PDO $pdo) use ($kode, $nama, $kat, $satuan, $beli, $jual, $min, $desimal, $stok, $user) {
                    $pdo->prepare('INSERT INTO barang (kode, nama, kategori_id, satuan, harga_beli, harga_jual, stok, stok_min, desimal) VALUES (?,?,?,?,?,?,0,?,?)')
                        ->execute([$kode, $nama, $kat, $satuan, $beli, $jual, $min, $desimal]);
                    $bid = (int)$pdo->lastInsertId();
                    if ($stok > 0) {
                        $row = $pdo->query("SELECT * FROM barang WHERE id = $bid FOR UPDATE")->fetch();
                        apply_stock($pdo, $row, 'masuk', $stok, ['harga_beli' => $beli, 'keterangan' => 'Stok awal', 'user_id' => $user['id']]);
                    }
                });
                flash('ok', "Barang \"$nama\" ditambahkan.");
            }
        } elseif ($act === 'toggle') {
            $id = (int)$_POST['id'];
            $pdo->prepare('UPDATE barang SET aktif = 1 - aktif WHERE id = ?')->execute([$id]);
            flash('ok', 'Status barang diubah.');
        } elseif ($act === 'delete') {
            $id = (int)$_POST['id'];
            $c = $pdo->prepare('SELECT COUNT(*) FROM transaksi_item WHERE barang_id = ?');
            $c->execute([$id]);
            if ((int)$c->fetchColumn() > 0) throw new DomainException('Barang sudah pernah terjual, tidak bisa dihapus. Nonaktifkan saja agar riwayat tetap utuh.');
            $pdo->prepare('DELETE FROM barang WHERE id = ?')->execute([$id]);
            flash('ok', 'Barang dihapus.');
        } elseif ($act === 'save_kategori') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = post_str('nama', 80);
            $ikon = post_str('ikon', 8) ?: '📦';
            if ($nama === '') throw new DomainException('Nama kategori wajib diisi.');
            if ($id) $pdo->prepare('UPDATE kategori SET nama=?, ikon=? WHERE id=?')->execute([$nama, $ikon, $id]);
            else $pdo->prepare('INSERT INTO kategori (nama, ikon) VALUES (?,?)')->execute([$nama, $ikon]);
            flash('ok', 'Kategori disimpan.');
        } elseif ($act === 'delete_kategori') {
            $pdo->prepare('DELETE FROM kategori WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('ok', 'Kategori dihapus. Barang di dalamnya menjadi tanpa kategori.');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    } catch (PDOException $e) {
        flash('error', ($e->getCode() === '23000') ? 'Data duplikat (nama atau kode sudah ada).' : 'Terjadi kesalahan database.');
    }
    redirect('barang.php');
}

$kategori = $pdo->query('SELECT k.*, (SELECT COUNT(*) FROM barang b WHERE b.kategori_id = k.id) jml FROM kategori k ORDER BY k.nama')->fetchAll();
$barang = $pdo->query('SELECT b.*, k.nama kat_nama, k.ikon FROM barang b LEFT JOIN kategori k ON k.id = b.kategori_id ORDER BY b.nama')->fetchAll();
$satuanList = ['pcs', 'bungkus', 'sachet', 'botol', 'kaleng', 'pouch', 'pak', 'kotak', 'sak', 'karung', 'dus', 'kg', 'liter'];

$cnt = ['aktif' => 0, 'menipis' => 0, 'habis' => 0, 'nonaktif' => 0];
foreach ($barang as &$b) {
    if (!$b['aktif']) $b['_s'] = 'nonaktif';
    elseif ($b['stok'] <= 0) $b['_s'] = 'habis';
    elseif ($b['stok'] <= $b['stok_min']) $b['_s'] = 'menipis';
    else $b['_s'] = 'aman';
    $cnt[$b['_s']] = ($cnt[$b['_s']] ?? 0) + 1;
    if ($b['aktif']) $cnt['aktif']++;
}
unset($b);

page_start('Data Barang', 'barang');
?>
<div class="row wrap" style="margin-bottom:18px">
  <div class="row wrap" style="gap:10px">
    <span class="pill navy"><?= $cnt['aktif'] ?> barang aktif</span>
    <span class="pill orange"><?= $cnt['menipis'] ?> menipis</span>
    <span class="pill red"><?= $cnt['habis'] ?> habis</span>
    <?php if ($cnt['nonaktif']): ?><span class="pill gray"><?= $cnt['nonaktif'] ?> nonaktif</span><?php endif; ?>
  </div>
  <div class="grow"></div>
  <button class="btn btn-ghost" data-open-modal="katModal"><?= icon('layers') ?> Kelola Kategori</button>
  <button class="btn btn-primary" id="addBtn"><?= icon('plus') ?> Tambah Barang</button>
</div>

<section class="card">
  <div class="toolbar">
    <div class="input-icon"><?= icon('search') ?><input class="input" data-table-search="#tbBarang" placeholder="Cari nama, kode, atau kategori…"></div>
    <select class="input" data-table-filter="#tbBarang|kat"><option value="">Semua kategori</option><?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['ikon'] . ' ' . $k['nama']) ?></option><?php endforeach; ?></select>
    <select class="input" data-table-filter="#tbBarang|status"><option value="">Semua status stok</option><option value="aman">Aman</option><option value="menipis">Menipis</option><option value="habis">Habis</option><option value="nonaktif">Nonaktif</option></select>
    <span class="muted small" style="margin-left:auto" data-count-for="#tbBarang"></span>
  </div>
  <div class="table-wrap">
    <table class="table" id="tbBarang" data-smart>
      <thead><tr>
        <th class="sortable">Barang</th><th class="sortable">Kategori</th><th class="sortable right" data-sort="num">Harga beli</th><th class="sortable right" data-sort="num">Harga jual</th>
        <th class="sortable right" data-sort="num">Margin</th><th class="sortable right" data-sort="num">Stok</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($barang as $b):
          $margin = $b['harga_jual'] > 0 ? ($b['harga_jual'] - $b['harga_beli']) / $b['harga_jual'] * 100 : 0;
          $json = json_encode(['id' => (int)$b['id'], 'kode' => $b['kode'], 'nama' => $b['nama'], 'kat' => (int)$b['kategori_id'], 'satuan' => $b['satuan'], 'beli' => (int)$b['harga_beli'], 'jual' => (int)$b['harga_jual'], 'min' => (float)$b['stok_min'], 'desimal' => (int)$b['desimal'], 'stok' => (float)$b['stok']], JSON_UNESCAPED_UNICODE);
      ?>
        <tr data-search="<?= e(mb_strtolower($b['nama'] . ' ' . $b['kode'] . ' ' . $b['kat_nama'])) ?>" data-kat="<?= (int)$b['kategori_id'] ?>" data-status="<?= $b['_s'] ?>" <?= $b['aktif'] ? '' : 'style="opacity:.55"' ?>>
          <td><div class="cell-main"><span class="cell-ico"><?= e($b['ikon'] ?: '📦') ?></span><div><strong><?= e($b['nama']) ?></strong><small><?= e($b['kode']) ?><?= $b['desimal'] ? ' · bisa pecahan' : '' ?></small></div></div></td>
          <td><?= e($b['kat_nama'] ?: '—') ?></td>
          <td class="right num" data-v="<?= (int)$b['harga_beli'] ?>"><?= rupiah($b['harga_beli']) ?></td>
          <td class="right num" data-v="<?= (int)$b['harga_jual'] ?>"><strong><?= rupiah($b['harga_jual']) ?></strong> <span class="muted small">/<?= e($b['satuan']) ?></span></td>
          <td class="right num" data-v="<?= round($margin, 1) ?>"><span class="pill <?= $margin >= 12 ? 'green' : ($margin >= 6 ? 'orange' : 'red') ?>"><?= number_format($margin, 1, ',', '') ?>%</span></td>
          <td class="right num" data-v="<?= (float)$b['stok'] ?>"><strong><?= angka($b['stok']) ?></strong> <span class="muted small"><?= e($b['satuan']) ?></span><br><span class="muted small">min. <?= angka($b['stok_min']) ?></span></td>
          <td><?php
              echo match ($b['_s']) {
                  'aman' => '<span class="pill green">Aman</span>', 'menipis' => '<span class="pill orange">Menipis</span>',
                  'habis' => '<span class="pill red">Habis</span>', default => '<span class="pill gray">Nonaktif</span>'
              }; ?></td>
          <td class="right nowrap">
            <button class="btn btn-ghost btn-icon js-edit" data-b="<?= e($json) ?>" title="Ubah"><?= icon('edit') ?></button>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <button class="btn btn-ghost btn-icon" title="<?= $b['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>" <?= $b['aktif'] ? 'data-confirm="Barang tidak akan muncul di kasir. Lanjutkan?" data-confirm-title="Nonaktifkan barang?"' : '' ?>><?= icon($b['aktif'] ? 'ban' : 'check') ?></button></form>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <button class="btn btn-danger btn-icon" title="Hapus" data-danger data-confirm="Barang <?= e($b['nama']) ?> akan dihapus permanen." data-confirm-title="Hapus barang?" data-confirm-ok="Ya, hapus"><?= icon('trash') ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr class="js-empty" hidden><td colspan="8"><div class="empty"><span class="em">📦</span>Tidak ada barang yang cocok.</div></td></tr>
      </tbody>
    </table>
  </div>
</section>

<!-- Modal barang -->
<div class="modal-root" id="barangModal" data-static="1"><div class="modal-back"></div>
  <form class="modal wide" method="post" id="barangForm" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_barang"><input type="hidden" name="id" id="f_id">
    <div class="modal-head"><h3 id="barangTitle">Tambah barang</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="field full"><label for="f_nama">Nama barang *</label><input class="input" id="f_nama" name="nama" required maxlength="150" placeholder="mis. Beras Premium 5 kg"></div>
        <div class="field"><label for="f_kode">Kode / barcode</label><input class="input" id="f_kode" name="kode" maxlength="30" placeholder="Kosongkan untuk otomatis"></div>
        <div class="field"><label for="f_kat">Kategori</label><select class="input" id="f_kat" name="kategori_id"><option value="">— Tanpa kategori —</option><?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['ikon'] . ' ' . $k['nama']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="f_beli">Harga beli (modal)</label><div class="input-prefix"><span>Rp</span><input class="input" id="f_beli" name="harga_beli" data-money inputmode="numeric" placeholder="0"></div></div>
        <div class="field"><label for="f_jual">Harga jual *</label><div class="input-prefix"><span>Rp</span><input class="input" id="f_jual" name="harga_jual" data-money inputmode="numeric" required placeholder="0"></div></div>
        <div class="full"><div class="alert" id="marginBox" style="background:var(--surface-2);color:var(--muted)">Isi harga beli dan jual untuk melihat margin keuntungan.</div></div>
        <div class="field"><label for="f_satuan">Satuan</label><input class="input" id="f_satuan" name="satuan" list="satuanList" value="pcs" maxlength="20"><datalist id="satuanList"><?php foreach ($satuanList as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?></datalist></div>
        <div class="field"><label for="f_min">Batas stok menipis</label><input class="input" id="f_min" name="stok_min" type="text" inputmode="decimal" value="5"><span class="hint">Notifikasi muncul saat stok ≤ angka ini.</span></div>
        <div class="field" id="stokAwalWrap"><label for="f_stok">Stok awal</label><input class="input" id="f_stok" name="stok_awal" type="text" inputmode="decimal" value="0"><span class="hint">Setelah dibuat, ubah stok lewat menu Kelola Stok.</span></div>
        <div class="field" style="justify-content:flex-end"><label class="check"><input type="checkbox" name="desimal" value="1" id="f_desimal"> Boleh dijual pecahan (mis. 0,5 kg)</label></div>
      </div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn btn-primary" type="submit"><?= icon('check') ?> Simpan</button></div>
  </form>
</div>

<!-- Modal kategori -->
<div class="modal-root" id="katModal"><div class="modal-back"></div>
  <div class="modal" role="dialog" aria-modal="true">
    <div class="modal-head"><h3>Kategori barang</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <?php foreach ($kategori as $k): ?>
        <form method="post" class="row" style="margin-bottom:8px;gap:8px"><?= csrf_field() ?><input type="hidden" name="action" value="save_kategori"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
          <input class="input" name="ikon" value="<?= e($k['ikon']) ?>" maxlength="8" style="width:62px;text-align:center;font-size:18px" aria-label="Ikon">
          <input class="input grow" name="nama" value="<?= e($k['nama']) ?>" required maxlength="80" aria-label="Nama kategori">
          <span class="muted small" style="min-width:52px"><?= (int)$k['jml'] ?> brg</span>
          <button class="btn btn-ghost btn-icon" title="Simpan"><?= icon('check') ?></button>
          <button class="btn btn-danger btn-icon" name="action" value="delete_kategori" title="Hapus" data-danger data-confirm="Kategori <?= e($k['nama']) ?> dihapus. Barangnya tidak ikut terhapus." data-confirm-title="Hapus kategori?" data-confirm-ok="Ya, hapus"><?= icon('trash') ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post" class="row" style="margin-top:14px;padding-top:14px;border-top:1px dashed var(--border);gap:8px"><?= csrf_field() ?><input type="hidden" name="action" value="save_kategori">
        <input class="input" name="ikon" placeholder="📦" maxlength="8" style="width:62px;text-align:center;font-size:18px" aria-label="Ikon baru">
        <input class="input grow" name="nama" placeholder="Nama kategori baru" required maxlength="80">
        <button class="btn btn-primary"><?= icon('plus') ?> Tambah</button></form>
    </div>
  </div>
</div>

<script>
(function () {
  const { $, openModal, rp, fmtMoneyInput } = MT;
  const f = { id: $('#f_id'), nama: $('#f_nama'), kode: $('#f_kode'), kat: $('#f_kat'), beli: $('#f_beli'), jual: $('#f_jual'), satuan: $('#f_satuan'), min: $('#f_min'), stok: $('#f_stok'), desimal: $('#f_desimal') };
  function margin() {
    const b = MT.moneyVal(f.beli), j = MT.moneyVal(f.jual), box = $('#marginBox');
    if (!j) { box.className = 'alert'; box.style.cssText = 'background:var(--surface-2);color:var(--muted)'; box.textContent = 'Isi harga beli dan jual untuk melihat margin keuntungan.'; return; }
    const m = j - b, p = (m / j) * 100;
    box.style.cssText = ''; box.className = 'alert ' + (m < 0 ? 'error' : p < 6 ? 'warn' : 'ok');
    box.innerHTML = m < 0 ? `Harga jual di bawah modal — rugi ${rp(-m)} per satuan.` : `Untung ${rp(m)} per satuan · margin ${p.toFixed(1).replace('.', ',')}%`;
  }
  ['beli', 'jual'].forEach((k) => f[k].addEventListener('input', margin));
  function open(b) {
    $('#barangTitle').textContent = b ? 'Ubah barang' : 'Tambah barang';
    f.id.value = b ? b.id : ''; f.nama.value = b ? b.nama : ''; f.kode.value = b ? b.kode : '';
    f.kat.value = b && b.kat ? b.kat : ''; f.beli.value = b ? b.beli : ''; f.jual.value = b ? b.jual : '';
    f.satuan.value = b ? b.satuan : 'pcs'; f.min.value = b ? b.min : 5; f.stok.value = 0; f.desimal.checked = b ? !!b.desimal : false;
    $('#stokAwalWrap').hidden = !!b; fmtMoneyInput(f.beli); fmtMoneyInput(f.jual); margin(); openModal('barangModal');
  }
  $('#addBtn').addEventListener('click', () => open(null));
  document.addEventListener('click', (e) => { const b = e.target.closest('.js-edit'); if (b) open(JSON.parse(b.dataset.b)); });
  f.satuan.addEventListener('change', () => { if (['kg', 'liter'].includes(f.satuan.value.toLowerCase()) && !f.id.value) f.desimal.checked = true; });
})();
</script>
<?php page_end(); ?>
