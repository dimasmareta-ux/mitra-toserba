<?php
/**
 * Kerangka halaman: sidebar, topbar, notifikasi stok menipis, toast flash.
 * Pemakaian:  page_start('Judul', 'menu-aktif');  ...isi...  page_end();
 */
function icon_sprite(): string
{
    $s = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.6"/><rect x="14" y="3" width="7" height="5" rx="1.6"/><rect x="14" y="12" width="7" height="9" rx="1.6"/><rect x="3" y="16" width="7" height="5" rx="1.6"/>',
        'cart'      => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.2a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20.5 8H6"/>',
        'box'       => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'layers'    => '<path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/>',
        'history'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'chart'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'wallet'    => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-3"/><path d="M21 9h-4a2 2 0 0 0 0 4h4V9z"/>',
        'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.3-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6"/><path d="M18 14.7c2 .7 3.2 2.6 3.5 5.3"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
        'bell'      => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10.3 20a2 2 0 0 0 3.4 0"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'minus'     => '<path d="M5 12h14"/>',
        'x'         => '<path d="M18 6L6 18M6 6l12 12"/>',
        'trash'     => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'printer'   => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="9" rx="2"/><path d="M6 14h12v7H6z"/>',
        'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'alert'     => '<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18.5v.01"/>',
        'moon'      => '<path d="M21 13a9 9 0 1 1-10-10 7 7 0 0 0 10 10z"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'edit'      => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
        'download'  => '<path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/>',
        'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'store'     => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-5h4v5"/>',
        'truck'     => '<path d="M2 6h11v10H2z"/><path d="M13 9h5l3 3v4h-8"/><circle cx="6" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'trend'     => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'lock'      => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'eye'       => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'ban'       => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'chevl'     => '<path d="M15 5l-7 7 7 7"/>',
        'chevr'     => '<path d="M9 5l7 7-7 7"/>',
        'receipt'   => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3z"/><path d="M9 8h6M9 12h6"/>',
        'arrowup'   => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'arrowdown' => '<path d="M12 5v14M5 12l7 7 7-7"/>',
        'coins'     => '<circle cx="9" cy="9" r="6"/><path d="M15 11.3a6 6 0 1 1-2.3 8.7"/><path d="M9 6.5v5M7.2 8h3.6"/>',
        'keyboard'  => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 9h.01M10 9h.01M14 9h.01M18 9h.01M7 15h10"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'shield'    => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
    ];
    $out = '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>';
    foreach ($s as $id => $p) {
        $out .= '<symbol id="i-' . $id . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $p . '</symbol>';
    }
    return $out . '</defs></svg>';
}

function nav_items(): array
{
    if (is_admin()) {
        return [
            ['dashboard', 'Dashboard',        'dashboard.php', 'dashboard', 'Utama'],
            ['kasir',     'Kasir (POS)',      'kasir.php',     'cart',      null],
            ['riwayat',   'Riwayat Transaksi', 'riwayat.php',  'history',   null],
            ['barang',    'Data Barang',      'barang.php',    'box',       'Inventori'],
            ['stok',      'Kelola Stok',      'stok.php',      'layers',    null],
            ['aruskas',   'Arus Kas',         'aruskas.php',   'wallet',    'Keuangan'],
            ['laporan',   'Laporan',          'laporan.php',   'chart',     null],
            ['pengguna',  'Pengguna',         'pengguna.php',  'users',     'Pengaturan'],
        ];
    }
    return [
        ['kasir',   'Kasir (POS)',       'kasir.php',   'cart',    'Utama'],
        ['riwayat', 'Riwayat Transaksi', 'riwayat.php', 'history', null],
        ['stok',    'Cek Stok',          'stok.php',    'layers',  null],
    ];
}

function page_start(string $title, string $active = '', array $opt = []): void
{
    $u = current_user();
    $lowCount = low_stock_count();
    $lowItems = $lowCount ? low_stock_items(6) : [];
    $initial = mb_strtoupper(mb_substr($u['nama'], 0, 1));
    $bodyClass = $opt['body'] ?? '';
    ?>
<!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(cfg('app_name')) ?></title>
<meta name="theme-color" content="#15294f">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%2315294f'/%3E%3Cpath d='M7 13l1.5-5h15L25 13M7 13a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 16v8h14v-8' fill='none' stroke='%23fff' stroke-width='1.8' stroke-linejoin='round' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>
try { var t = localStorage.getItem('mt_theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
window.APP = { base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>, role: <?= json_encode($u['role']) ?> };
</script>
</head>
<body class="<?= e($bodyClass) ?>">
<?= icon_sprite() ?>
<div class="app" id="app">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url(home_for_role())) ?>">
      <span class="brand-mark"><?= icon('store') ?></span>
      <span class="brand-text"><strong>Mitra Toserba</strong><small>Kasir &amp; Stok Sembako</small></span>
    </a>
    <nav class="nav">
      <?php foreach (nav_items() as [$key, $label, $href, $ic, $group]): ?>
        <?php if ($group): ?><div class="nav-group"><?= e($group) ?></div><?php endif; ?>
        <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url($href)) ?>">
          <?= icon($ic) ?><span><?= e($label) ?></span>
          <?php if ($key === 'stok' && $lowCount): ?><em class="nav-badge" data-low-count><?= $lowCount ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="me">
        <span class="avatar"><?= e($initial) ?></span>
        <span class="me-text"><strong><?= e($u['nama']) ?></strong><small><?= $u['role'] === 'admin' ? 'Admin / Pemilik' : 'Kasir' ?></small></span>
      </div>
      <a class="nav-link subtle" href="<?= e(url('logout.php')) ?>" data-confirm="Keluar dari aplikasi?"><?= icon('logout') ?><span>Keluar</span></a>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn only-mobile" id="menuBtn" aria-label="Menu"><?= icon('menu') ?></button>
      <div class="topbar-title">
        <h1><?= e($title) ?></h1>
        <span class="muted small" id="topDate"><?= e(hari_tgl(date('Y-m-d'))) ?></span>
      </div>
      <div class="topbar-actions">
        <div class="clock" id="clock" title="Waktu sekarang"><?= date('H:i:s') ?></div>
        <button class="icon-btn" id="themeBtn" aria-label="Ganti tema" title="Mode terang / gelap"><span class="when-light"><?= icon('moon') ?></span><span class="when-dark"><?= icon('sun') ?></span></button>
        <div class="dropdown" id="notifWrap">
          <button class="icon-btn" id="notifBtn" aria-label="Notifikasi stok" aria-expanded="false">
            <?= icon('bell') ?>
            <span class="dot-badge" id="notifDot" <?= $lowCount ? '' : 'hidden' ?>><?= $lowCount ?></span>
          </button>
          <div class="dropdown-panel notif" id="notifPanel" hidden>
            <div class="dropdown-head"><strong>Stok menipis</strong><span class="muted small" id="notifSub"><?= $lowCount ? $lowCount . ' barang perlu perhatian' : 'Semua stok aman' ?></span></div>
            <div id="notifList">
              <?php if (!$lowItems): ?>
                <div class="empty-mini"><?= icon('shield') ?><span>Semua stok aman 🎉</span></div>
              <?php endif; ?>
              <?php foreach ($lowItems as $it): $habis = (float)$it['stok'] <= 0; ?>
                <a class="notif-item" href="<?= e(url(is_admin() ? 'stok.php?tab=masuk&barang=' . $it['id'] : 'stok.php?filter=menipis')) ?>">
                  <span class="notif-ico"><?= e($it['ikon'] ?: '📦') ?></span>
                  <span class="notif-body"><strong><?= e($it['nama']) ?></strong>
                    <small><?= $habis ? 'Habis' : 'Sisa ' . angka($it['stok']) . ' ' . e($it['satuan']) ?> · min. <?= angka($it['stok_min']) ?></small></span>
                  <span class="pill <?= $habis ? 'red' : 'orange' ?>"><?= $habis ? 'Habis' : 'Menipis' ?></span>
                </a>
              <?php endforeach; ?>
            </div>
            <a class="dropdown-foot" href="<?= e(url('stok.php?filter=menipis')) ?>">Lihat semua stok menipis <?= icon('chevr') ?></a>
          </div>
        </div>
        <a class="icon-btn only-desktop" href="<?= e(url('profil.php')) ?>" title="Profil &amp; ganti password"><?= icon('user') ?></a>
      </div>
    </header>
    <main class="content" id="content">
<?php
    foreach (pull_flash() as $f) {
        echo '<div class="flash-seed" data-type="' . e($f['type']) . '" data-msg="' . e($f['msg']) . '" hidden></div>';
    }
    // Tampung isi halaman: script inline dipindah ke bawah, setelah app.js (agar objek MT sudah ada).
    ob_start();
}

function page_end(array $opt = []): void
{
    $html = ob_get_clean();
    $inline = [];
    $html = preg_replace_callback('#<script>(.*?)</script>#s', function ($m) use (&$inline) { $inline[] = $m[1]; return ''; }, $html);
    echo $html;
    ?>
    </main>
  </div>
</div>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($inline as $code): ?><script><?= $code ?></script>
<?php endforeach; ?>
<?php foreach ($opt['scripts'] ?? [] as $s): ?><script src="<?= e(asset('js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
