<?php
/**
 * Installer: membuat database, tabel, data awal, (opsional) data demo, dan config/config.local.php.
 * HAPUS file ini setelah aplikasi terpasang.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap_light.php';

$lock = __DIR__ . '/config/installed.lock';
$installed = is_file($lock);
$msg = null; $err = null; $done = null;
$v = ['host' => '127.0.0.1', 'port' => '3306', 'user' => 'root', 'pass' => '', 'name' => 'mitra_toserba', 'demo' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$installed || !empty($_POST['force']))) {
    foreach (['host', 'port', 'user', 'pass', 'name'] as $k) $v[$k] = trim((string)($_POST[$k] ?? $v[$k]));
    $v['demo'] = !empty($_POST['demo']) ? '1' : '0';
    try {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $v['name'])) throw new RuntimeException('Nama database hanya boleh huruf, angka, dan underscore.');
        $pdo = new PDO("mysql:host={$v['host']};port={$v['port']};charset=utf8mb4", $v['user'], $v['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$v['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$v['name']}`");
        $pdo->exec("SET time_zone = '" . (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('P') . "'");

        // jalankan schema.sql per pernyataan
        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) $pdo->exec($stmt);

        $info = null;
        if ($v['demo'] === '1') {
            require __DIR__ . '/database/demo_seed.php';
            date_default_timezone_set('Asia/Jakarta');
            $info = seed_demo($pdo, 30);
        }
        $cfg = "<?php\nreturn " . var_export(['db' => ['host' => $v['host'], 'port' => (int)$v['port'], 'name' => $v['name'], 'user' => $v['user'], 'pass' => $v['pass']]], true) . ";\n";
        if (@file_put_contents(__DIR__ . '/config/config.local.php', $cfg) === false) throw new RuntimeException('Database siap, tetapi gagal menulis config/config.local.php. Salin pengaturan database ke config/config.php secara manual.');
        @file_put_contents($lock, date('c'));
        $done = $info ?: ['transaksi' => 0, 'omzet' => 0];
    } catch (Throwable $t) {
        $err = $t->getMessage();
    }
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalasi · Mitra Toserba</title>
<link rel="stylesheet" href="assets/css/app.css"></head>
<body style="background:var(--bg)">
<div class="install-wrap">
  <div class="brand" style="color:var(--text);padding:0 0 10px"><span class="brand-mark"><svg class="ic"><use href="#i-store"/></svg></span>
    <span class="brand-text"><strong style="color:var(--text)">Mitra Toserba</strong><small>Installer aplikasi</small></span></div>
  <svg width="0" height="0" style="position:absolute"><symbol id="i-store" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/></symbol></svg>

  <?php if ($done): ?>
    <div class="card card-pad" style="margin-top:20px">
      <h2 style="font-size:26px">Instalasi berhasil 🎉</h2>
      <p class="muted" style="margin:8px 0 16px">Database <code><?= $h($v['name']) ?></code> sudah siap<?= $done['transaksi'] ? ' dengan ' . (int)$done['transaksi'] . ' transaksi demo' : '' ?>.</p>
      <div class="stat-line"><span>Admin / Pemilik</span><span class="mono">admin · admin123</span></div>
      <div class="stat-line"><span>Kasir</span><span class="mono">kasir · kasir123</span></div>
      <div class="alert warn" style="margin:16px 0"><span><strong>Penting:</strong> hapus file <code>install.php</code> dari folder aplikasi dan ganti password bawaan setelah login.</span></div>
      <a class="btn btn-primary btn-lg" href="login.php">Buka aplikasi →</a>
    </div>
  <?php elseif ($installed && empty($_POST['force'])): ?>
    <div class="card card-pad" style="margin-top:20px">
      <h2 style="font-size:24px">Aplikasi sudah terpasang</h2>
      <p class="muted" style="margin:8px 0 16px">Menjalankan ulang installer akan <strong>menghapus semua data</strong> dan membuat ulang database.</p>
      <a class="btn btn-primary" href="login.php">Ke halaman login</a>
      <form method="post" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus semua data dan memasang ulang?')"><input type="hidden" name="force" value="1"><button class="btn btn-danger">Pasang ulang (hapus data)</button></form>
    </div>
  <?php else: ?>
    <div class="card card-pad" style="margin-top:20px">
      <h2 style="font-size:26px">Pasang database</h2>
      <p class="muted" style="margin:6px 0 18px">Pastikan MySQL / MariaDB (mis. XAMPP) sudah berjalan, lalu isi koneksi di bawah.</p>
      <?php if ($err): ?><div class="alert error" style="margin-bottom:14px"><span><?= $h($err) ?></span></div><?php endif; ?>
      <form method="post" class="stack">
        <?php if ($installed): ?><input type="hidden" name="force" value="1"><?php endif; ?>
        <div class="form-grid">
          <div class="field"><label>Host</label><input class="input" name="host" value="<?= $h($v['host']) ?>" required></div>
          <div class="field"><label>Port</label><input class="input" name="port" value="<?= $h($v['port']) ?>" required></div>
          <div class="field"><label>User MySQL</label><input class="input" name="user" value="<?= $h($v['user']) ?>" required></div>
          <div class="field"><label>Password MySQL</label><input class="input" name="pass" type="password" value="<?= $h($v['pass']) ?>"><span class="hint">XAMPP biasanya kosong.</span></div>
          <div class="field full"><label>Nama database</label><input class="input" name="name" value="<?= $h($v['name']) ?>" required></div>
        </div>
        <label class="check"><input type="checkbox" name="demo" value="1" <?= $v['demo'] === '1' ? 'checked' : '' ?>> Isi dengan data demo (30 hari transaksi agar dashboard &amp; laporan langsung terlihat)</label>
        <button class="btn btn-primary btn-lg" type="submit">Pasang sekarang</button>
      </form>
    </div>
  <?php endif; ?>
</div>
</body></html>
