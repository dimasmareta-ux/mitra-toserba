<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user() && refresh_session_user()) redirect(home_for_role());

$error = '';
$username = '';
if (is_post()) {
    csrf_require();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $_SESSION['login_fail'] = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
    $lf = &$_SESSION['login_fail'];
    if ($lf['n'] >= 5 && time() - $lf['t'] < 60) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . (60 - (time() - $lf['t'])) . ' detik.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $u = $st->fetch();
        if ($u && (int)$u['aktif'] === 1 && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
            $_SESSION['login_fail'] = ['n' => 0, 't' => 0];
            db()->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $u['id']]);
            flash('ok', 'Selamat datang, ' . $u['nama'] . '!');
            redirect(home_for_role());
        }
        $lf['n']++;
        $lf['t'] = time();
        $error = ($u && !(int)$u['aktif']) ? 'Akun ini dinonaktifkan. Hubungi pemilik warung.' : 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · <?= e(cfg('app_name')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>try{var t=localStorage.getItem('mt_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body>
<?= (function () { require_once __DIR__ . '/includes/layout.php'; return icon_sprite(); })() ?>
<div class="auth">
  <section class="auth-art">
    <div class="brand" style="padding:0">
      <span class="brand-mark"><?= icon('store') ?></span>
      <span class="brand-text"><strong>Mitra Toserba</strong><small><?= e(cfg('toko.alamat')) ?></small></span>
    </div>
    <div>
      <h1>Kasir cepat, stok tertata, laporan beres sendiri.</h1>
      <p class="lead">Aplikasi kasir &amp; manajemen stok sembako berbasis web untuk <?= e(cfg('toko.nama')) ?>. Tak ada lagi nota terselip atau hitungan meleset.</p>
      <div class="auth-feats">
        <div class="auth-feat"><span class="kpi-ico"><?= icon('cart') ?></span><div><strong>Hitung otomatis</strong><small>Total dan kembalian langsung muncul</small></div></div>
        <div class="auth-feat"><span class="kpi-ico"><?= icon('layers') ?></span><div><strong>Stok berkurang sendiri</strong><small>Plus peringatan sebelum barang habis</small></div></div>
        <div class="auth-feat"><span class="kpi-ico"><?= icon('chart') ?></span><div><strong>Arus kas &amp; laporan harian</strong><small>Tercatat real-time, siap dicetak</small></div></div>
      </div>
    </div>
    <small style="color:#8fa0c6">Proyek Akhir PPL · Kelompok Prodigy</small>
  </section>

  <section class="auth-card-wrap">
    <div class="auth-card">
      <h2>Masuk</h2>
      <p class="muted" style="margin:6px 0 22px">Gunakan akun Admin / Pemilik atau Kasir.</p>
      <?php foreach (pull_flash() as $f): ?><div class="alert <?= $f['type'] === 'error' ? 'error' : 'ok' ?>" style="margin-bottom:16px"><?= icon('check') ?><span><?= e($f['msg']) ?></span></div><?php endforeach; ?>
      <?php if ($error): ?><div class="alert error" style="margin-bottom:16px"><?= icon('alert') ?><span><?= e($error) ?></span></div><?php endif; ?>
      <form method="post" class="stack" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field"><label for="username">Username</label>
          <div class="input-icon"><?= icon('user') ?><input class="input" id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username"></div></div>
        <div class="field"><label for="password">Password</label>
          <div class="input-icon" style="position:relative"><?= icon('lock') ?><input class="input" id="password" name="password" type="password" required autocomplete="current-password">
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Tampilkan password"><?= icon('eye') ?></button></div></div>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Masuk ke aplikasi</button>
      </form>
      <div class="demo-box">
        <div class="small muted" style="font-weight:700;margin-bottom:4px">Akun demo — klik untuk mengisi otomatis</div>
        <button type="button" data-fill="admin|admin123"><span><strong>Admin / Pemilik</strong></span><span class="mono">admin · admin123</span></button>
        <button type="button" data-fill="kasir|kasir123"><span><strong>Kasir</strong></span><span class="mono">kasir · kasir123</span></button>
      </div>
      <div style="margin-top:18px;text-align:center"><button type="button" class="btn btn-ghost btn-sm" id="themeBtn2">Ganti tema terang / gelap</button></div>
    </div>
  </section>
</div>
<script>
document.getElementById('pwToggle').addEventListener('click', function () {
  var p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';
});
document.querySelectorAll('[data-fill]').forEach(function (b) {
  b.addEventListener('click', function () {
    var v = b.dataset.fill.split('|');
    document.getElementById('username').value = v[0]; document.getElementById('password').value = v[1];
    document.getElementById('password').focus();
  });
});
document.getElementById('themeBtn2').addEventListener('click', function () {
  var r = document.documentElement, n = r.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  r.setAttribute('data-theme', n); try { localStorage.setItem('mt_theme', n); } catch (e) {}
});
</script>
</body>
</html>
