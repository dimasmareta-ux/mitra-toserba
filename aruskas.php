<?php
// Modul Arus Kas - Mengelola buku kas masuk/keluar (otomatis dari penjualan/stok
// maupun pencatatan manual operasional/lainnya), ringkasan saldo periode, serta
// grafik perbandingan kas masuk dan keluar per hari.
// Dokumentasi diperbarui oleh: allenaufal
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();
$pdo = db();$user = current_user();

if (is_post()) {
    csrf_require();
    try {
        $act =$_POST['action'] ?? '';
        if ($act === 'add') {$tipe = ($_POST['tipe'] ?? '') === 'masuk' ? 'masuk' : 'keluar';$kat = in_array($_POST['kategori'] ?? '', ['operasional', 'lainnya'], true) ?$_POST['kategori'] : 'lainnya';
            $jml = int_in($_POST['jumlah'] ?? 0);
            $ket = post_str('keterangan', 255);$tgl = valid_date($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : date('Y-m-d');
            if ($jml <= 0) throw new DomainException('Jumlah harus lebih dari 0.');
            if ($ket === '') throw new DomainException('Keterangan wajib diisi.');
            $when =$tgl === date('Y-m-d') ? date('Y-m-d H:i:s') : $tgl . ' 12:00:00';$pdo->prepare('INSERT INTO arus_kas (tanggal, tipe, kategori, jumlah, keterangan, user_id) VALUES (?,?,?,?,?,?)')
                ->execute([$when,$tipe, $kat,$jml, $ket,$user['id']]);
            flash('ok', 'Catatan kas ' . ($tipe === 'masuk' ? 'pemasukan' : 'pengeluaran') . ' ditambahkan.');
        } elseif ($act === 'delete') {
            $st =$pdo->prepare('DELETE FROM arus_kas WHERE id = ? AND transaksi_id IS NULL AND mutasi_id IS NULL');
            $st->execute([(int)$_POST['id']]);
            flash($st->rowCount() ? 'ok' : 'error',$st->rowCount() ? 'Catatan dihapus.' : 'Catatan otomatis dari penjualan / stok tidak bisa dihapus.');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    }
    redirect('aruskas.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' .$_SERVER['QUERY_STRING'] : ''));
}

$today = date('Y-m-d');$from = valid_date($_GET['dari'] ?? null) ? $_GET['dari'] : date('Y-m-01');
$to   = valid_date($_GET['sampai'] ?? null) ? $_GET['sampai'] :$today;
if ($from >$to) [$from,$to] = [$to,$from];
$jenis = in_array($_GET['jenis'] ?? '', ['masuk', 'keluar'], true) ? $_GET['jenis'] : '';$page = max(1, (int)($_GET['hal'] ?? 1));$per = 20;
[$a,$b] = date_range($from,$to);

$sum = cash_summary($from,$to);
$st =$pdo->prepare("SELECT kategori, tipe, SUM(jumlah) j FROM arus_kas WHERE dibatalkan = 0 AND tanggal >= ? AND tanggal < ? GROUP BY kategori, tipe");
$st->execute([$a, $b]);$byKat = [];
foreach ($st as$r) $byKat[$r['tipe']][$r['kategori']] = (int)$r['j'];

// harian
$st =$pdo->prepare("SELECT DATE(tanggal) d, SUM(CASE WHEN tipe='masuk' THEN jumlah ELSE 0 END) masuk, SUM(CASE WHEN tipe='keluar' THEN jumlah ELSE 0 END) keluar
                     FROM arus_kas WHERE dibatalkan = 0 AND tanggal >= ? AND tanggal < ? GROUP BY DATE(tanggal)");
$st->execute([$a, $b]);$map = [];
foreach ($st as $r)$map[$r['d']] =$r;
$days = [];$nDays = (int)((strtotime($to) - strtotime($from)) / 86400) + 1;
if ($nDays <= 62) {
    for ($t = strtotime($from);$t <= strtotime($to);$t += 86400) {
        $d = date('Y-m-d',$t);
        $days[] = ['d' =>$d, 'masuk' => (int)($map[$d]['masuk'] ?? 0), 'keluar' => (int)($map[$d]['keluar'] ?? 0)];
    }
}

$where = 'dibatalkan = 0 AND tanggal >= ? AND tanggal < ?';
$args = [$a,$b];
if ($jenis) {$where .= ' AND