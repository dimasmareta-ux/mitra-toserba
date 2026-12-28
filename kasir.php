<?php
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
unset($p);
$kategori = db()->query("SELECT k.id, k.nama, k.ikon, COUNT(b.id) jml FROM kategori k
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
      <?php foreach ($kategori as $k): ?>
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
      <button class="btn btn-green btn-lg btn-block" id="payBtn" disabled><?= icon('check') ?> Bayar <span class="kbd" style="margin-left:4px;background:rgba(255,255,255,.2);color:#fff;border-color:rgba(255,255,255,.3)">F9</span></button>
    </div>
  </aside>
</div>

<button class="cart-fab" id="cartFab"><?= icon('cart') ?> <span><span id="fabCount">0</span> barang</span><strong id="fabTotal">Rp 0</strong></button>

<!-- Modal sukses -->
<div class="modal-root" id="doneModal" data-static="1">
  <div class="modal-back"></div>
  <div class="modal wide" role="dialog" aria-modal="true">
    <div class="confetti" id="confetti"></div>
    <div class="modal-body" style="padding-top:26px">
      <div class="grid k2" style="align-items:center;gap:26px">
        <div class="center">
          <div class="success-ring"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
          <h3 style="font-family:var(--serif);font-size:24px">Transaksi berhasil!</h3>
          <p class="muted" id="doneNo" style="margin:4px 0 16px"></p>
          <div class="stat-line"><span class="muted">Total</span><strong id="doneTotal" class="num"></strong></div>
          <div class="stat-line"><span class="muted">Diterima</span><strong id="doneBayar" class="num"></strong></div>
          <div class="stat-line"><span class="muted">Kembalian</span><strong id="doneKembali" class="num" style="color:var(--green-d);font-size:20px"></strong></div>
          <div class="row" style="margin-top:20px;justify-content:center;gap:10px;flex-wrap:wrap">
            <button class="btn btn-ghost" id="doneStruk"><?= icon('printer') ?> Cetak struk</button>
            <button class="btn btn-primary" id="doneNew"><?= icon('plus') ?> Transaksi baru <span class="kbd">Enter</span></button>
          </div>
        </div>
        <div id="doneReceipt" style="max-height:60vh;overflow:auto;padding:6px"></div>
      </div>
    </div>
  </div>
</div>
<script>
window.POS = <?= json_encode(['produk' => $produk, 'csrf' => csrf_token()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php page_end(['scripts' => ['kasir.js']]); ?>
