<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();
$me = current_user();

if (is_post()) {
    csrf_require();
    $nama = post_str('nama', 100);
    $old = (string)($_POST['old'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    try {
        if ($nama === '') throw new DomainException('Nama tidak boleh kosong.');
        db()->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, $me['id']]);
        if ($new !== '') {
            $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $st->execute([$me['id']]);
            if (!password_verify($old, (string)$st->fetchColumn())) throw new DomainException('Password lama salah.');
            if (strlen($new) < 6) throw new DomainException('Password baru minimal 6 karakter.');
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        }
        flash('ok', 'Profil diperbarui.');
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    }
    redirect('profil.php');
}

page_start('Profil Saya', '');
?>
<section class="card" style="max-width:560px">
  <div class="card-head"><h2>Akun saya</h2></div>
  <form class="card-body stack" method="post" autocomplete="off"><?= csrf_field() ?>
    <div class="field"><label>Username</label><input class="input" value="<?= e($me['username']) ?>" disabled></div>
    <div class="field"><label for="nama">Nama</label><input class="input" id="nama" name="nama" value="<?= e($me['nama']) ?>" required maxlength="100"></div>
    <hr style="border:0;border-top:1px dashed var(--border);width:100%">
    <div class="field"><label for="old">Password lama</label><input class="input" id="old" name="old" type="password" autocomplete="current-password"></div>
    <div class="field"><label for="new">Password baru</label><input class="input" id="new" name="new" type="password" minlength="6" autocomplete="new-password"><span class="hint">Kosongkan jika tidak ingin mengganti password.</span></div>
    <div><button class="btn btn-primary"><?= icon('check') ?> Simpan perubahan</button></div>
  </form>
</section>
<?php page_end(); ?>
