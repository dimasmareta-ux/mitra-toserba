/* ==========================================================
   Mitra Toserba — utilitas bersama (tema, modal, toast, tabel,
   combobox, grafik SVG, polling notifikasi stok)
   ========================================================== */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const APP = window.APP || {};

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
  const rp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(Number(n) || 0));
  const num = (n) => nf.format(Number(n) || 0);
  const short = (n) => {
    n = Number(n) || 0;
    const a = Math.abs(n);
    if (a >= 1e9) return (n / 1e9).toFixed(1).replace('.0', '').replace('.', ',') + ' M';
    if (a >= 1e6) return (n / 1e6).toFixed(1).replace('.0', '').replace('.', ',') + ' jt';
    if (a >= 1e3) return Math.round(n / 1e3) + ' rb';
    return String(Math.round(n));
  };
  const ic = (name, cls = '') => `<svg class="ic ${cls}"><use href="#i-${name}"/></svg>`;

  /* ---------- API ---------- */
  async function api(path, body, opts = {}) {
    const url = /^https?:/.test(path) ? path : APP.base + '/' + path.replace(/^\//, '');
    const init = { method: body ? 'POST' : 'GET', headers: { 'X-CSRF-Token': APP.csrf, Accept: 'application/json' }, credentials: 'same-origin' };
    if (body) { init.headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(body); }
    const res = await fetch(url, init);
    let data = null;
    try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Respons server tidak valid.' }; }
    if (res.status === 401) { location.href = APP.base + '/login.php'; }
    if (!res.ok && data && data.ok !== false) data.ok = false;
    return data;
  }

  /* ---------- Toast ---------- */
  function toast(msg, type = 'ok', ms = 3800) {
    const box = $('#toasts');
    if (!box) return;
    const el = document.createElement('div');
    el.className = 'toast ' + (type === 'ok' ? '' : type);
    el.setAttribute('role', 'status');
    el.innerHTML = ic(type === 'ok' ? 'check' : type === 'error' ? 'alert' : 'info') + `<span>${esc(msg)}</span>`;
    box.appendChild(el);
    const kill = () => { el.classList.add('out'); setTimeout(() => el.remove(), 260); };
    el.addEventListener('click', kill);
    setTimeout(kill, ms);
  }

  /* ---------- Modal ---------- */
  function openModal(id) {
    const m = typeof id === 'string' ? document.getElementById(id) : id;
    if (!m) return;
    m.classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => { const f = $('[autofocus], input:not([type=hidden]):not([readonly]), select, textarea', m); if (f && !m.dataset.noFocus) f.focus(); }, 60);
    m.dispatchEvent(new CustomEvent('modal:open'));
  }
  function closeModal(id) {
    const m = typeof id === 'string' ? document.getElementById(id) : id;
    if (!m) return;
    m.classList.remove('open');
    if (!$('.modal-root.open')) document.body.style.overflow = '';
    m.dispatchEvent(new CustomEvent('modal:close'));
  }
  document.addEventListener('click', (e) => {
    const o = e.target.closest('[data-open-modal]');
    if (o) { e.preventDefault(); openModal(o.dataset.openModal); return; }
    const c = e.target.closest('[data-close-modal]');
    if (c) { const m = c.closest('.modal-root'); closeModal(m); return; }
    if (e.target.classList.contains('modal-back')) {
      const m = e.target.closest('.modal-root');
      if (!m.dataset.static) closeModal(m);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const open = $$('.modal-root.open');
      if (open.length) { const top = open[open.length - 1]; if (!top.dataset.static) closeModal(top); }
      closeNotif();
    }
  });

  /* ---------- Konfirmasi ---------- */
  function confirmBox(message, { title = 'Konfirmasi', ok = 'Ya, lanjutkan', danger = false } = {}) {
    return new Promise((resolve) => {
      const root = document.createElement('div');
      root.className = 'modal-root open';
      root.style.zIndex = 150;
      root.innerHTML = `<div class="modal-back"></div><div class="modal narrow" role="dialog" aria-modal="true">
        <div class="modal-body center" style="padding-top:28px">
          <div class="confirm-ico">${ic(danger ? 'trash' : 'alert')}</div>
          <h3 style="font-family:var(--serif);font-size:20px;margin-bottom:6px">${esc(title)}</h3>
          <p class="muted">${esc(message)}</p></div>
        <div class="modal-foot" style="justify-content:center">
          <button class="btn btn-ghost" data-r="0">Batal</button>
          <button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-r="1">${esc(ok)}</button></div></div>`;
      document.body.appendChild(root);
      const done = (v) => { root.remove(); document.removeEventListener('keydown', onKey, true); resolve(v); };
      const onKey = (e) => { if (e.key === 'Escape') { e.stopPropagation(); done(false); } };
      document.addEventListener('keydown', onKey, true);
      root.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-back')) return done(false);
        const b = e.target.closest('[data-r]'); if (b) done(b.dataset.r === '1');
      });
      $('[data-r="1"]', root).focus();
    });
  }
  document.addEventListener('click', async (e) => {
    const t = e.target.closest('[data-confirm]');
    if (!t || t.dataset.confirmed) return;
    e.preventDefault();
    const okay = await confirmBox(t.dataset.confirm, { title: t.dataset.confirmTitle || 'Konfirmasi', ok: t.dataset.confirmOk || 'Ya, lanjutkan', danger: t.dataset.danger !== undefined });
    if (!okay) return;
    if (t.tagName === 'A') { location.href = t.href; return; }
    t.dataset.confirmed = '1';
    if (t.form) { t.form.requestSubmit ? t.form.requestSubmit(t) : t.form.submit(); } else t.click();
    setTimeout(() => delete t.dataset.confirmed, 400);
  }, true);

  /* ---------- Tema, sidebar, jam ---------- */
  const root = document.documentElement;
  $('#themeBtn')?.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('mt_theme', next); } catch (e) {}
    window.dispatchEvent(new Event('resize'));
  });
  const closeNav = () => document.body.classList.remove('nav-open');
  $('#menuBtn')?.addEventListener('click', () => document.body.classList.toggle('nav-open'));
  $('#scrim')?.addEventListener('click', closeNav);
  $$('.nav-link').forEach((a) => a.addEventListener('click', closeNav));
  const clock = $('#clock');
  if (clock) setInterval(() => { clock.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false }).replace(/\./g, ':'); }, 1000);

  /* ---------- Notifikasi ---------- */
  const notifBtn = $('#notifBtn'), notifPanel = $('#notifPanel');
  function closeNotif() { if (notifPanel && !notifPanel.hidden) { notifPanel.hidden = true; notifBtn.setAttribute('aria-expanded', 'false'); } }
  notifBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    notifPanel.hidden = !notifPanel.hidden;
    notifBtn.setAttribute('aria-expanded', String(!notifPanel.hidden));
  });
  document.addEventListener('click', (e) => { if (!e.target.closest('#notifWrap')) closeNotif(); });

  function renderLow(low) {
    const dot = $('#notifDot');
    if (dot) { dot.hidden = !low.count; dot.textContent = low.count; }
    const sub = $('#notifSub'); if (sub) sub.textContent = low.count ? low.count + ' barang perlu perhatian' : 'Semua stok aman';
    const list = $('#notifList');
    if (list) {
      list.innerHTML = low.items.length ? low.items.map((it) => {
        const out = Number(it.stok) <= 0;
        const href = APP.role === 'admin' ? `${APP.base}/stok.php?tab=masuk&barang=${it.id}` : `${APP.base}/stok.php?filter=menipis`;
        return `<a class="notif-item" href="${href}"><span class="notif-ico">${esc(it.ikon || '📦')}</span>
          <span class="notif-body"><strong>${esc(it.nama)}</strong><small>${out ? 'Habis' : 'Sisa ' + num(it.stok) + ' ' + esc(it.satuan)} · min. ${num(it.stok_min)}</small></span>
          <span class="pill ${out ? 'red' : 'orange'}">${out ? 'Habis' : 'Menipis'}</span></a>`;
      }).join('') : `<div class="empty-mini">${ic('shield')}<span>Semua stok aman 🎉</span></div>`;
    }
    const nb = $('[data-low-count]');
    if (nb) { nb.textContent = low.count; nb.hidden = !low.count; }
  }
  async function poll() {
    if (document.hidden) return;
    const d = await api('api/live.php');
    if (!d || !d.ok) return;
    renderLow(d.low);
    window.dispatchEvent(new CustomEvent('mt:live', { detail: d }));
  }
  if (APP.role) setInterval(poll, 30000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && APP.role) poll(); });

  /* ---------- Flash dari server -> toast ---------- */
  $$('.flash-seed').forEach((f) => toast(f.dataset.msg, f.dataset.type === 'error' ? 'error' : f.dataset.type === 'warn' ? 'warn' : 'ok', 5000));

  /* ---------- Hitung naik ---------- */
  function countUp(el, to, fmt = rp, ms = 900) {
    const from = Number(el.dataset.cur || 0);
    el.dataset.cur = to;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || from === to) { el.textContent = fmt(to); return; }
    const t0 = performance.now();
    const step = (t) => {
      const p = Math.min(1, (t - t0) / ms), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(Math.round(from + (to - from) * e));
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }
  $$('[data-count]').forEach((el) => countUp(el, Number(el.dataset.count), el.dataset.fmt === 'num' ? num : rp));

  /* ---------- Input uang ---------- */
  function fmtMoneyInput(el) {
    const digits = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    el.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
  }
  document.addEventListener('input', (e) => { if (e.target.matches('input[data-money]')) fmtMoneyInput(e.target); });
  $$('input[data-money]').forEach(fmtMoneyInput);
  const moneyVal = (el) => Number((el.value || '').replace(/\D/g, '')) || 0;

  /* ---------- Tabel: cari, filter, urut ---------- */
  function initTable(table) {
    const id = table.id;
    const search = $(`[data-table-search="#${id}"]`);
    const filters = $$(`[data-table-filter^="#${id}|"]`);
    const counter = $(`[data-count-for="#${id}"]`);
    const rows = $$('tbody tr[data-search]', table);
    const emptyRow = $('tbody tr.js-empty', table);
    function apply() {
      const q = (search?.value || '').toLowerCase().trim();
      let shown = 0;
      rows.forEach((tr) => {
        let ok = !q || tr.dataset.search.includes(q);
        filters.forEach((f) => {
          const key = f.dataset.tableFilter.split('|')[1];
          if (ok && f.value && (tr.dataset[key] ?? '') !== f.value) ok = false;
        });
        tr.hidden = !ok;
        if (ok) shown++;
      });
      if (counter) counter.textContent = shown + ' dari ' + rows.length;
      if (emptyRow) emptyRow.hidden = shown !== 0;
    }
    search?.addEventListener('input', apply);
    filters.forEach((f) => f.addEventListener('change', apply));
    $$('th.sortable', table).forEach((th, idx) => {
      th.addEventListener('click', () => {
        const dir = th.classList.contains('sort-asc') ? -1 : 1;
        $$('th', table).forEach((h) => h.classList.remove('sort-asc', 'sort-desc'));
        th.classList.add(dir === 1 ? 'sort-asc' : 'sort-desc');
        const col = Array.from(th.parentNode.children).indexOf(th);
        const type = th.dataset.sort || 'text';
        const tb = table.tBodies[0];
        const cell = (tr) => { const c = tr.children[col]; return c?.dataset.v ?? c?.textContent.trim() ?? ''; };
        rows.slice().sort((a, b) => {
          const x = cell(a), y = cell(b);
          return (type === 'num' ? (parseFloat(x) || 0) - (parseFloat(y) || 0) : x.localeCompare(y, 'id')) * dir;
        }).forEach((tr) => tb.insertBefore(tr, emptyRow || null));
      });
    });
    apply();
  }
  $$('table[data-smart]').forEach(initTable);

  /* ---------- Combobox pencarian barang ---------- */
  function combo(host, items, { onSelect, placeholder = 'Cari nama atau kode barang…', initial } = {}) {
    host.classList.add('combo');
    host.innerHTML = `<div class="input-icon">${ic('search')}<input class="input" type="text" placeholder="${esc(placeholder)}" autocomplete="off"></div><div class="combo-list" hidden></div>`;
    const input = $('input', host), list = $('.combo-list', host);
    let hl = 0, cur = [];
    function render() {
      const q = input.value.toLowerCase().trim();
      cur = items.filter((i) => !q || (i.nama + ' ' + i.kode).toLowerCase().includes(q)).slice(0, 40);
      hl = Math.min(hl, Math.max(cur.length - 1, 0));
      list.innerHTML = cur.length ? cur.map((i, n) => `<div class="combo-item ${n === hl ? 'hl' : ''}" data-i="${n}"><span style="font-size:20px">${esc(i.ikon || '📦')}</span><div><strong>${esc(i.nama)}</strong><br><span class="muted small">${esc(i.kode)}</span></div><small>Stok ${num(i.stok)} ${esc(i.satuan)}</small></div>`).join('') : '<div class="combo-empty">Barang tidak ditemukan</div>';
    }
    function choose(i) { input.value = i.nama; list.hidden = true; onSelect && onSelect(i); }
    input.addEventListener('focus', () => { render(); list.hidden = false; input.select(); });
    input.addEventListener('input', () => { hl = 0; render(); list.hidden = false; onSelect && onSelect(null); });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') { hl = Math.min(hl + 1, cur.length - 1); render(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { hl = Math.max(hl - 1, 0); render(); e.preventDefault(); }
      else if (e.key === 'Enter' && !list.hidden) { if (cur[hl]) choose(cur[hl]); e.preventDefault(); }
    });
    list.addEventListener('mousedown', (e) => { const el = e.target.closest('.combo-item'); if (el) { e.preventDefault(); choose(cur[Number(el.dataset.i)]); } });
    document.addEventListener('click', (e) => { if (!host.contains(e.target)) list.hidden = true; });
    if (initial) { input.value = initial.nama; }
    return { set: choose, input };
  }

  /* ---------- Grafik SVG ---------- */
  function niceMax(v) {
    if (v <= 0) return 10;
    const p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p;
  }
  /**
   * barChart(el, { labels, series:[{name,color,values}], height, tip:(i)=>html, fmt, every })
   */
  function barChart(el, cfg) {
    const draw = () => {
      const W = Math.max(el.clientWidth, 280), H = cfg.height || 260;
      const m = { l: 46, r: 6, t: 10, b: 28 };
      const iw = W - m.l - m.r, ih = H - m.t - m.b;
      const S = cfg.series, n = cfg.labels.length;
      const max = niceMax(Math.max(0, ...S.flatMap((s) => s.values)));
      const gw = iw / n;
      const bw = Math.max(3, Math.min(34, (gw * 0.7) / S.length));
      const every = cfg.every || Math.ceil(n / Math.max(1, Math.floor(iw / 54)));
      let g = '';
      for (let k = 0; k <= 4; k++) {
        const y = m.t + ih - (ih * k) / 4;
        g += `<line class="grid-line" x1="${m.l}" x2="${W - m.r}" y1="${y}" y2="${y}"/><text x="${m.l - 8}" y="${y + 4}" text-anchor="end">${short((max * k) / 4)}</text>`;
      }
      let bars = '', labels = '', hits = '';
      cfg.labels.forEach((lb, i) => {
        const cx = m.l + gw * i + gw / 2;
        S.forEach((s, si) => {
          const v = s.values[i] || 0, h = (v / max) * ih;
          const x = cx - (bw * S.length) / 2 + si * bw + (si ? 1 : 0);
          bars += `<rect class="bar" data-i="${i}" x="${x}" y="${m.t + ih - h}" width="${Math.max(bw - (S.length > 1 ? 2 : 0), 2)}" height="${Math.max(h, v > 0 ? 2 : 0)}" rx="${Math.min(5, bw / 2)}" fill="${s.color}" style="animation-delay:${i * 18}ms"/>`;
        });
        if (i % every === 0) labels += `<text x="${cx}" y="${H - 8}" text-anchor="middle">${esc(lb)}</text>`;
        hits += `<rect data-i="${i}" x="${m.l + gw * i}" y="${m.t}" width="${gw}" height="${ih}" fill="transparent"/>`;
      });
      el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" width="${W}" height="${H}" role="img" aria-label="${esc(cfg.aria || 'Grafik')}">${g}${bars}${labels}${hits}</svg><div class="tip"></div>`;
      const tip = $('.tip', el), svg = $('svg', el);
      svg.addEventListener('mousemove', (e) => {
        const t = e.target.closest('[data-i]'); if (!t) return;
        const i = Number(t.dataset.i);
        $$('.bar', svg).forEach((b) => b.classList.toggle('dim', Number(b.dataset.i) !== i));
        tip.innerHTML = cfg.tip(i);
        const r = el.getBoundingClientRect();
        tip.style.left = Math.min(Math.max(m.l + gw * i + gw / 2, 70), W - 70) + 'px';
        tip.style.top = Math.max(e.clientY - r.top - 12, 40) + 'px';
        tip.classList.add('show');
      });
      svg.addEventListener('mouseleave', () => { tip.classList.remove('show'); $$('.bar', svg).forEach((b) => b.classList.remove('dim')); });
    };
    draw();
    let t; const ro = new ResizeObserver(() => { clearTimeout(t); t = setTimeout(() => { if (el.clientWidth) draw(); }, 120); });
    ro.observe(el);
    return { redraw: (c) => { if (c) cfg = c; draw(); } };
  }

  function hbars(el, rows, fmt = rp) {
    const max = Math.max(1, ...rows.map((r) => r.value));
    el.innerHTML = rows.length ? rows.map((r, i) => `<div class="hbar-row"><span class="hbar-rank">${i + 1}</span><span class="hbar-name" title="${esc(r.label)}">${esc(r.label)}</span><span class="hbar-val">${fmt(r.value)}</span><div class="hbar-track"><i data-w="${(r.value / max) * 100}"></i></div></div>`).join('') : '<div class="empty" style="padding:24px"><span class="em">📊</span>Belum ada data penjualan.</div>';
    requestAnimationFrame(() => requestAnimationFrame(() => $$('.hbar-track i', el).forEach((b) => { b.style.width = b.dataset.w + '%'; })));
  }
  // progress bar animate-in
  requestAnimationFrame(() => $$('.progress > i[data-w]').forEach((b) => { b.style.width = b.dataset.w + '%'; }));

  /* ---------- Cetak struk lewat iframe tersembunyi ---------- */
  function printStruk(id) {
    let f = $('#printFrame');
    if (!f) { f = document.createElement('iframe'); f.id = 'printFrame'; f.style.cssText = 'position:fixed;width:0;height:0;border:0;opacity:0'; document.body.appendChild(f); }
    f.src = `${APP.base}/struk.php?id=${encodeURIComponent(id)}&print=1`;
  }

  window.MT = { $, $$, esc, rp, num, short, ic, api, toast, openModal, closeModal, confirmBox, countUp, combo, barChart, hbars, printStruk, moneyVal, fmtMoneyInput, renderLow };
})();
