/* ==========================================================
   Kasir (POS) — keranjang, pencarian, pembayaran, pintasan
   ========================================================== */
(function () {
  'use strict';
  const { $, $$, esc, rp, num, ic, api, toast, openModal, closeModal, moneyVal, fmtMoneyInput, printStruk } = window.MT;
  const D = window.POS;
  const KEY = 'mt_cart_v1';
  const prods = new Map(D.produk.map((p) => [p.id, p]));
  const state = { cart: new Map(), q: '', kat: 0, busy: false, lastId: null };

  const el = {
    q: $('#q'), grid: $('#grid'), cats: $('#cats'), items: $('#cartItems'), total: $('#total'), count: $('#cartCount'),
    bayar: $('#bayar'), quick: $('#quick'), changeRow: $('#changeRow'), change: $('#change'), changeLabel: $('#changeLabel'), pay: $('#payBtn'),
    fabCount: $('#fabCount'), fabTotal: $('#fabTotal'),
  };

  /* ---------- Penyimpanan keranjang (bertahan saat refresh) ---------- */
  function save() { try { localStorage.setItem(KEY, JSON.stringify([...state.cart])); } catch (e) {} }
  function load() {
    try {
      const raw = JSON.parse(localStorage.getItem(KEY) || '[]');
      raw.forEach(([id, qty]) => { const p = prods.get(id); if (p && p.stok > 0) state.cart.set(id, Math.min(qty, p.stok)); });
    } catch (e) {}
  }

  const total = () => { let t = 0; state.cart.forEach((q, id) => { t += Math.round(q * prods.get(id).harga); }); return t; };
  const step = (p) => (p.desimal ? 0.5 : 1);
  const round2 = (n) => Math.round(n * 100) / 100;

  /* ---------- Grid barang ---------- */
  function filtered() {
    const q = state.q.toLowerCase().trim();
    return D.produk.filter((p) => (!state.kat || p.kat === state.kat) && (!q || (p.nama + ' ' + p.kode).toLowerCase().includes(q)));
  }
  function renderGrid() {
    const list = filtered();
    if (!list.length) {
      el.grid.innerHTML = `<div class="empty" style="grid-column:1/-1"><span class="em">🔍</span>Barang <strong>"${esc(state.q)}"</strong> tidak ditemukan.<br><span class="small">Periksa ejaan atau coba kata kunci lain.</span></div>`;
      return;
    }
    el.grid.innerHTML = list.map((p, i) => {
      const inCart = state.cart.get(p.id) || 0;
      const avail = round2(p.stok - inCart);
      const out = p.stok <= 0, low = !out && p.stok <= p.min;
      return `<button class="prod" data-id="${p.id}" ${out ? 'disabled' : ''} style="animation-delay:${Math.min(i, 20) * 12}ms" title="${esc(p.nama)}">
        <div class="row" style="justify-content:space-between;align-items:flex-start"><span class="prod-ico">${esc(p.ikon)}</span>
        <span class="stock-tag ${out ? 'out' : low ? 'low' : ''}">${out ? 'Habis' : num(avail) + ' ' + esc(p.satuan)}</span></div>
        <div class="prod-name">${esc(p.nama)}</div>
        <div class="prod-foot"><div class="prod-price">${rp(p.harga)}<br><small>/ ${esc(p.satuan)}</small></div>${inCart ? `<span class="count-bubble">${num(inCart)}</span>` : ''}</div>
      </button>`;
    }).join('');
  }

  /* ---------- Keranjang ---------- */
  function add(id, qty) {
    const p = prods.get(id); if (!p) return;
    const cur = state.cart.get(id) || 0;
    const next = round2(cur + (qty ?? step(p)));
    if (next > p.stok + 0.0001) { toast(`Stok ${p.nama} hanya tersisa ${num(p.stok)} ${p.satuan}.`, 'warn'); if (!cur) return; state.cart.set(id, p.stok); }
    else state.cart.set(id, next);
    state.lastId = id;
    renderCart(true); renderGrid();
    const tile = $(`.prod[data-id="${id}"]`, el.grid);
    if (tile) { tile.classList.add('flash'); setTimeout(() => tile.classList.remove('flash'), 450); }
  }
  function setQty(id, qty) {
    const p = prods.get(id); if (!p) return;
    qty = round2(qty);
    if (!p.desimal) qty = Math.round(qty);
    if (qty <= 0) { state.cart.delete(id); }
    else if (qty > p.stok + 0.0001) { toast(`Stok ${p.nama} hanya tersisa ${num(p.stok)} ${p.satuan}.`, 'warn'); state.cart.set(id, p.stok); }
    else state.cart.set(id, qty);
    renderCart(); renderGrid();
  }

  function renderCart(bump) {
    const n = state.cart.size;
    if (!n) {
      el.items.innerHTML = `<div class="cart-empty"><div class="big">🛒</div><strong>Keranjang masih kosong</strong><span class="small">Klik barang di sebelah kiri atau ketik kode lalu Enter untuk menambah.</span></div>`;
    } else {
      el.items.innerHTML = [...state.cart].map(([id, qty]) => {
        const p = prods.get(id);
        return `<div class="cart-row ${bump && id === state.lastId ? 'bumped' : ''}" data-id="${id}">
          <div><div class="cart-name">${esc(p.nama)}</div><div class="cart-sub">${rp(p.harga)} / ${esc(p.satuan)}</div></div>
          <div class="cart-line">${rp(Math.round(qty * p.harga))}</div>
          <div class="stepper"><button data-act="dec" aria-label="Kurangi">${ic('minus')}</button><input data-act="qty" value="${num(qty).replace(/\./g, '')}" inputmode="decimal" aria-label="Jumlah"><button data-act="inc" aria-label="Tambah">${ic('plus')}</button></div>
          <div style="text-align:right"><button class="cart-rm" data-act="rm" aria-label="Hapus">${ic('trash')}</button></div>
        </div>`;
      }).join('');
      if (bump) { const r = $(`.cart-row[data-id="${state.lastId}"]`, el.items); r?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    }
    const t = total();
    el.total.textContent = rp(t);
    let items = 0; state.cart.forEach(() => items++);
    el.count.textContent = items; el.fabCount.textContent = items; el.fabTotal.textContent = rp(t);
    if (bump) { el.count.classList.remove('bump'); void el.count.offsetWidth; el.count.classList.add('bump'); }
    renderQuick(t); renderChange(); save();
  }

  function renderQuick(t) {
    if (!t) { el.quick.innerHTML = ''; return; }
    const out = [t];
    [5000, 10000, 20000, 50000, 100000].forEach((d) => { const v = Math.ceil(t / d) * d; if (!out.includes(v)) out.push(v); });
    el.quick.innerHTML = out.slice(0, 5).map((v, i) => `<button type="button" data-cash="${v}">${i === 0 ? 'Uang pas' : rp(v).replace('Rp ', '')}</button>`).join('');
  }

  function renderChange() {
    const t = total(), b = moneyVal(el.bayar);
    const ok = t > 0 && b >= t;
    el.pay.disabled = !ok || state.busy;
    el.changeRow.classList.toggle('ok', ok);
    el.changeRow.classList.toggle('bad', t > 0 && b > 0 && b < t);
    if (t > 0 && b > 0 && b < t) { el.changeLabel.textContent = 'Kurang'; el.change.textContent = rp(t - b); }
    else { el.changeLabel.textContent = 'Kembalian'; el.change.textContent = rp(ok ? b - t : 0); }
  }

  function resetSale() {
    state.cart.clear(); el.bayar.value = ''; state.q = ''; el.q.value = '';
    renderCart(); renderGrid(); document.body.classList.remove('cart-open'); el.q.focus();
  }

  /* ---------- Event: grid & kategori & pencarian ---------- */
  el.grid.addEventListener('click', (e) => { const b = e.target.closest('.prod'); if (b && !b.disabled) add(Number(b.dataset.id)); });
  el.cats.addEventListener('click', (e) => {
    const c = e.target.closest('.chip'); if (!c) return;
    $$('.chip', el.cats).forEach((x) => x.classList.toggle('active', x === c));
    state.kat = Number(c.dataset.kat); renderGrid();
  });
  el.q.addEventListener('input', () => { state.q = el.q.value; renderGrid(); });
  el.q.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const v = el.q.value.trim().toLowerCase(); if (!v) return;
    let hit = D.produk.find((p) => p.kode.toLowerCase() === v);
    if (!hit) { const list = filtered(); if (list.length === 1) hit = list[0]; }
    if (hit) { if (hit.stok <= 0) { toast(hit.nama + ' sedang habis.', 'warn'); return; } add(hit.id); el.q.value = ''; state.q = ''; renderGrid(); }
    else toast('Pilih satu barang dari daftar, atau perjelas kata kunci.', 'warn');
  });

  /* ---------- Event: keranjang ---------- */
  el.items.addEventListener('click', (e) => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const row = b.closest('.cart-row'), id = Number(row.dataset.id), p = prods.get(id), cur = state.cart.get(id);
    if (b.dataset.act === 'inc') setQty(id, cur + step(p));
    else if (b.dataset.act === 'dec') setQty(id, cur - step(p));
    else if (b.dataset.act === 'rm') setQty(id, 0);
  });
  el.items.addEventListener('change', (e) => {
    const i = e.target.closest('[data-act="qty"]'); if (!i) return;
    const id = Number(i.closest('.cart-row').dataset.id);
    const v = parseFloat(String(i.value).replace(',', '.'));
    setQty(id, isNaN(v) ? state.cart.get(id) : v);
  });
  el.items.addEventListener('focusin', (e) => { if (e.target.matches('[data-act="qty"]')) e.target.select(); });
  $('#clearCart').addEventListener('click', async () => {
    if (!state.cart.size) return;
    if (await window.MT.confirmBox('Semua barang di keranjang akan dihapus.', { title: 'Kosongkan keranjang?', ok: 'Ya, kosongkan', danger: true })) { el.bayar.value = ''; state.cart.clear(); renderCart(); renderGrid(); }
  });
  el.quick.addEventListener('click', (e) => {
    const b = e.target.closest('[data-cash]'); if (!b) return;
    el.bayar.value = b.dataset.cash; fmtMoneyInput(el.bayar); renderChange(); el.pay.focus();
  });
  el.bayar.addEventListener('input', renderChange);
  el.bayar.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !el.pay.disabled) { e.preventDefault(); pay(); } });
  el.pay.addEventListener('click', pay);

  // Panel keranjang di layar kecil
  $('#cartFab').addEventListener('click', () => document.body.classList.add('cart-open'));
  $('#closeCart').addEventListener('click', () => document.body.classList.remove('cart-open'));

  /* ---------- Pembayaran ---------- */
  async function pay() {
    if (state.busy || el.pay.disabled) return;
    state.busy = true; el.pay.disabled = true;
    const label = el.pay.innerHTML; el.pay.textContent = 'Menyimpan…';
    const payload = { items: [...state.cart].map(([id, qty]) => ({ id, qty })), bayar: moneyVal(el.bayar) };
    const r = await api('api/checkout.php', payload);
    state.busy = false; el.pay.innerHTML = label;
    if (!r || !r.ok) {
      toast((r && r.error) || 'Gagal menyimpan transaksi.', 'error', 6000);
      if (r && r.stok) { Object.entries(r.stok).forEach(([id, s]) => { const p = prods.get(Number(id)); if (p) p.stok = s; }); [...state.cart].forEach(([id, q]) => { const p = prods.get(id); if (p && q > p.stok) { p.stok > 0 ? state.cart.set(id, p.stok) : state.cart.delete(id); } }); renderCart(); renderGrid(); }
      renderChange();
      return;
    }
    Object.entries(r.stok).forEach(([id, s]) => { const p = prods.get(Number(id)); if (p) p.stok = s; });
    showDone(r);
    state.cart.clear(); el.bayar.value = ''; renderCart(); renderGrid();
    const tt = $('#todayTotal'), tx = $('#todayTrx');
    if (tt) { const cur = Number((tt.dataset.v ?? tt.textContent.replace(/\D/g, '')) || 0) + r.total; tt.dataset.v = cur; tt.textContent = rp(cur); }
    if (tx) tx.textContent = Number(tx.textContent) + 1;
    window.dispatchEvent(new Event('mt:poll'));
    try { const l = await api('api/live.php'); if (l && l.ok) window.MT.renderLow(l.low); } catch (e) {}
  }

  let lastTrx = null;
  async function showDone(r) {
    lastTrx = r;
    $('#doneNo').textContent = r.no;
    $('#doneTotal').textContent = rp(r.total); $('#doneBayar').textContent = rp(r.bayar); $('#doneKembali').textContent = rp(r.kembali);
    $('#doneReceipt').innerHTML = '<div class="muted center" style="padding:30px">Memuat struk…</div>';
    const conf = $('#confetti'); conf.innerHTML = '';
    const colors = ['#f39324', '#2f9e57', '#15294f', '#ffb457', '#5fd08c'];
    for (let i = 0; i < 28; i++) { const c = document.createElement('i'); c.style.left = Math.random() * 100 + '%'; c.style.background = colors[i % colors.length]; c.style.animationDelay = Math.random() * .5 + 's'; c.style.transform = `rotate(${Math.random() * 90}deg)`; conf.appendChild(c); }
    document.body.classList.remove('cart-open');
    openModal('doneModal');
    $('#doneNew').focus();
    try {
      const res = await fetch(`${window.APP.base}/struk.php?id=${r.id}&fragment=1`, { credentials: 'same-origin' });
      $('#doneReceipt').innerHTML = await res.text();
    } catch (e) { $('#doneReceipt').innerHTML = ''; }
  }
  $('#doneStruk').addEventListener('click', () => lastTrx && printStruk(lastTrx.id));
  $('#doneNew').addEventListener('click', () => { closeModal('doneModal'); el.q.focus(); });
  $('#doneModal').addEventListener('modal:close', () => el.q.focus());

  /* ---------- Pintasan keyboard ---------- */
  document.addEventListener('keydown', (e) => {
    const done = $('#doneModal').classList.contains('open');
    if (done) { if (e.key === 'Enter') { e.preventDefault(); closeModal('doneModal'); el.q.focus(); } else if (e.key === 'Escape') closeModal('doneModal'); return; }
    if (e.key === 'F2') { e.preventDefault(); el.q.focus(); el.q.select(); }
    else if (e.key === 'F4') { e.preventDefault(); el.bayar.focus(); el.bayar.select(); }
    else if (e.key === 'F9') { e.preventDefault(); pay(); }
    else if (e.key === 'Escape' && document.activeElement === el.q) { el.q.value = ''; state.q = ''; renderGrid(); }
  });

  load();
  renderCart(); renderGrid();
})();
