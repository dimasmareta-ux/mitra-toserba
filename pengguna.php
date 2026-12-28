<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();
$me = current_user();

if (is_post()) {
    csrf_require();
    try {
        $act = $_POST['action'] ?? '';
        if ($act === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = post_str('nama', 100);
            $username = strtolower(post_str('username', 50));
            $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'kasir';
            $pass = (string)($_POST['password'] ?? '');
            if ($nama === '' || $username === '') throw new DomainException('Nama dan username wajib diisi.');
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) throw new DomainException('Username 3–50 karakter: huruf kecil, angka, titik, strip.');
            if (!$id && strlen($pass) < 6) throw new DomainException('Password minimal 6 karakter.');
            if ($id && $pass !== '' && strlen($pass) < 6) throw new DomainException('Password baru minimal 6 karakter.');
            if ($id === (int)$me['id'] && $role !== 'admin') throw new DomainException('Anda tidak bisa menurunkan peran akun Anda sendiri.');
            if ($id) {
                $pdo->prepare('UPDATE users SET nama=?, username=?, role=? WHERE id=?')->execute([$nama, $username, $role, $id]);
                if ($pass !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
                flash('ok', 'Pengguna diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO users (nama, username, password_hash, role) VALUES (?,?,?,?)')->execute([$nama, $username, password_hash($pass, PASSWORD_DEFAULT), $role]);
                flash('ok', "Pengguna $nama ditambahkan.");
            }
        } elseif ($act === 'toggle') {
            $id = (int)$_POST['id'];
            if ($id === (int)$me['id']) throw new DomainException('Anda tidak bisa menonaktifkan akun sendiri.');
            $pdo->prepare('UPDATE users SET aktif = 1 - aktif WHERE id = ?')->execute([$id]);
            flash('ok', 'Status akun diubah.');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    } catch (PDOException $e) {
        flash('error', $e->getCode() === '23000' ? 'Username sudah dipakai.' : 'Terjadi kesalahan database.');
    }
    redirect('pengguna.php');
}

$users = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM transaksi t WHERE t.user_id = u.id) trx FROM users u ORDER BY u.role, u.nama')->fetchAll();
page_start('Pengguna', 'pengguna');
?>
<div class="row wrap" style="margin-bottom:18px">
  <p class="muted">Dua peran: <strong>Admin / Pemilik</strong> (akses penuh) dan <strong>Kasir</strong> (kasir, riwayat sendiri, cek stok).</p>
  <div class="grow"></div>
  <button class="btn btn-primary" id="addUser"><?= icon('plus') ?> Tambah Pengguna</button>
</div>
<section class="card"><div class="table-wrap">
  <table class="table">
    <thead><tr><th>Pengguna</th><th>Peran</th><th class="right">Transaksi</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
      <tr <?= $u['aktif'] ? '' : 'style="opacity:.55"' ?>>
        <td><div class="cell-main"><span class="avatar" style="background:<?= $u['role'] === 'admin' ? 'var(--navy-700)' : 'var(--green)' ?>"><?= e(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span><div><strong><?= e($u['nama']) ?><?= $self ? ' <span class="pill gray">Anda</span>' : '' ?></strong><small>@<?= e($u['username']) ?></small></div></div></td>
        <td><span class="pill <?= $u['role'] === 'admin' ? 'navy' : 'green' ?>"><?= $u['role'] === 'admin' ? 'Admin / Pemilik' : 'Kasir' ?></span></td>
        <td class="right num"><?= (int)$u['trx'] ?></td>
        <td><?= $u['last_login'] ? e(tgl($u['last_login'], true, true)) : '<span class="muted">Belum pernah</span>' ?></td>
        <td><?= $u['aktif'] ? '<span class="pill green">Aktif</span>' : '<span class="pill gray">Nonaktif</span>' ?></td>
        <td class="right nowrap">
          <button class="btn btn-ghost btn-icon js-edit" data-u="<?= e(json_encode(['id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role'], 'self' => $self], JSON_UNESCAPED_UNICODE)) ?>" title="Ubah"><?= icon('edit') ?></button>
          <?php if (!$self): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <button class="btn btn-ghost btn-icon" title="<?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>" <?= $u['aktif'] ? 'data-confirm="Pengguna ini tidak akan bisa login lagi." data-confirm-title="Nonaktifkan akun?"' : '' ?>><?= icon($u['aktif'] ? 'ban' : 'check') ?></button></form><?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></section>

<div class="modal-root" id="userModal" data-static="1"><div class="modal-back"></div>
  <form class="modal narrow" method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="u_id">
    <div class="modal-head"><h3 id="uTitle">Tambah pengguna</h3><button type="button" class="icon-btn" data-close-modal aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body stack">
      <div class="field"><label for="u_nama">Nama lengkap *</label><input class="input" id="u_nama" name="nama" required maxlength="100"></div>
      <div class="field"><label for="u_user">Username *</label><input class="input" id="u_user" name="username" required maxlength="50" autocapitalize="none"></div>
      <div class="field"><label for="u_role">Peran</label><select class="input" id="u_role" name="role"><option value="kasir">Kasir</option><option value="admin">Admin / Pemilik</option></select></div>
      <div class="field"><label for="u_pass" id="uPassLabel">Password *</label><input class="input" id="u_pass" name="password" type="password" minlength="6" autocomplete="new-password"><span class="hint" id="uPassHint">Minimal 6 karakter.</span></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close-modal>Batal</button><button class="btn btn-primary"><?= icon('check') ?> Simpan</button></div>
  </form></div>
<script>
(function () {
  const { $, openModal } = MT;
  function open(u) {
    $('#uTitle').textContent = u ? 'Ubah pengguna' : 'Tambah pengguna';
    $('#u_id').value = u ? u.id : ''; $('#u_nama').value = u ? u.nama : ''; $('#u_user').value = u ? u.username : ''; $('#u_role').value = u ? u.role : 'kasir';
    $('#u_role').disabled = !!(u && u.self); $('#u_pass').value = ''; $('#u_pass').required = !u;
    $('#uPassLabel').textContent = u ? 'Password baru' : 'Password *'; $('#uPassHint').textContent = u ? 'Kosongkan jika tidak ingin mengganti.' : 'Minimal 6 karakter.';
    openModal('userModal');
  }
  $('#addUser').addEventListener('click', () => open(null));
  document.addEventListener('click', (e) => { const b = e.target.closest('.js-edit'); if (b) open(JSON.parse(b.dataset.u)); });
})();
</script>
<?php page_end(); ?>
