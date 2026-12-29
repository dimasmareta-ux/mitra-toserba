<?php
// Modul Kasir (POS) - Menangani pencarian/scan barang, keranjang belanja,
// perhitungan total/kembalian otomatis, shortcut keyboard (F2, F4, F9, Esc),
// serta modal konfirmasi & cetak struk transaksi.
// Dokumentasi diperbarui oleh: Muhammad Adrian Al Muzakky
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$produk = db()->query("SELECT b.id, b.kode, b.nama, b.satuan, b.harga_jual AS harga, b.stok, b.stok_min AS min, b.desimal,
                              COALESCE(b.kategori_id, 0) AS kat, COALESCE(k.ikon, '📦') AS ikon
                       FROM barang b LEFT JOIN kategori k ON k.id = b.kategori_id
                       WHERE b.aktif = 1 ORDER BY b.nama")->fetchAll();
foreach ($produk as &$p) {
    $p['id'] = (int)$p['id']; $p['harga'] = (int)$p['harga']; $p['stok'] = (float)$p['stok'];
    $p['min'] = (float)$p['min']; $p['desimal'] = (int)$p['desimal']; $p['kat'] = (int)$p['kat'];
}
unset($p);$kategori = db()->query("SELECT k.id, k.nama, k.ikon, COUNT(b.id) jml FROM kategori k
                         JOIN barang b ON b.kategori_id = k.id AND b.aktif = 1 GROUP BY k.id ORDER BY k.nama")->fetchAll();

$today = sales_summary(date('Y-m-d'), date('Y-m-d'));

page_start('Kasir', 'kasir', ['body' => 'page-pos']);
?>
<div class="pos" id="pos">
  <section class="pos-left">
    <div class="pos-search">
      <div class="input-icon"><?= icon('search') ?>
        <input class="input" id="q" type="search" placeholder="Cari nama barang atau scan kode, lalu tekan Enter…" autocomplete="off" autofocus>
      </div>
    </div>
    <div class="chips" id="cats">
      <button class="chip active" data-kat="0">Semua <span class="muted"><?= count($produk) ?></span></button>
      <?php foreach ($kategori as$k): ?>
        <button class="chip" data-kat="<?= (int)$k['id'] ?>"><?= e($k['ikon']) ?> <?= e($k['nama']) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="pos-products" id="grid" aria-label="Daftar barang"></div>
    <div class="pos-hints">
      <span><span class="kbd">F2</span> Cari</span>
      <span><span class="kbd">F4</span> Uang diterima</span>
      <span><span class="kbd">F9</span> Bayar</span>
      <span><span class="kbd">Esc</span> Bersihkan</span>
      <span style="margin-left:auto" class="row"><span class="live-dot"></span> Hari ini: <strong id="todayTotal"><?= rupiah($today['omzet']) ?></strong> · <span id="todayTrx"><?= $today['trx'] ?></span> transaksi</span>
    </div>
  </section>

  <aside class="pos-cart" id="cart" aria-label="Keranjang belanja">
    <div class="cart-head">
      <h2>Keranjang <span class="count-bubble" id="cartCount">0</span></h2>
      <button class="btn btn-ghost btn-sm" id="clearCart" title="Kosongkan keranjang"><?= icon('trash') ?> Kosongkan</button>
      <button class="icon-btn only-mobile" id="closeCart" aria-label="Tutup"><?= icon('x') ?></button>
    </div>
    <div class="cart-items" id="cartItems"></div>
    <div class="cart-foot">
      <div class="total-box"><small>TOTAL BELANJA</small><strong id="total">Rp 0</strong></div>
      <div class="field">
        <label for="bayar">Uang diterima</label>
        <div class="input-prefix"><span>Rp</span><input class="input" id="bayar" data-money inputmode="numeric" placeholder="0" autocomplete="off" style="font-size:18px;font-weight:800"></div>
      </div>
      <div class="quick-cash" id="quick"></div>
      <div class="change-row" id="changeRow"><span id="changeLabel">Kembalian</span><strong id="change">Rp 0</strong></div>
      <button class="btn btn-green btn-lg btn-block" id="payBtn" disabled><?= icon('check') ?> Bayar <span class="kbd" style="margin-left:4px;background:rgba(255,255,255,.2);color:#