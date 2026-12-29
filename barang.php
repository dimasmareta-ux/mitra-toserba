<?php
// Modul Data Barang - Mengelola daftar barang, kategori, harga beli/jual,
// perhitungan margin keuntungan otomatis, satuan, serta status stok (aman/menipis/habis).
// Dokumentasi diperbarui oleh: tomasalvaadison
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();

if (is_post()) {
    csrf_require();
    $act = $_POST['action'] ?? '';$user = current_user();
    try {
        if ($act === 'save_barang') {
            $id = (int)($_POST['id'] ?? 0);
            $kode = strtoupper(preg_replace('/\s+/', '', post_str('kode', 30)));$nama = post_str('nama', 150);
            $kat = (int)($_POST['kategori_id'] ?? 0) ?: null;
            $satuan = post_str('satuan', 20) ?: 'pcs';
            $beli = int_in($_POST['harga_beli'] ?? 0);
            $jual = int_in($_POST['harga_jual'] ?? 0);
            $min = max(0, dec_in($_POST['stok_min'] ?? 0));
            $desimal = !empty($_POST['desimal']) ? 1 : 0;
            if ($nama === '') throw new DomainException('Nama barang wajib diisi.');
            if ($kode === '')$kode = next_kode();
            if ($jual <= 0) throw new DomainException('Harga jual harus lebih dari 0.');
            $dup =$pdo->prepare('SELECT id FROM barang WHERE kode = ? AND id <> ?');
            $dup->execute([$kode,$id]);
            if ($dup->fetch()) throw new DomainException("Kode $kode sudah dipakai barang lain.");

            if ($id) {$pdo->prepare('UPDATE barang SET kode=?, nama=?, kategori_id=?, satuan=?, harga_beli=?, harga_jual=?, stok_min=?, desimal=? WHERE id=?')
                    ->execute([$kode, $nama,$kat, $satuan,$beli, $jual,$min, $desimal,$id]);
                flash('ok', "Barang \"$nama\" diperbarui.");
            } else {
                $stok = max(0, dec_in($_POST['stok_awal'] ?? 0));
                if (!$desimal && abs($stok - round($stok)) > 0.0001) throw new DomainException('Stok awal harus bilangan bulat untuk barang non-pecahan.');
                in_transaction(function (PDO $pdo) use ($kode, $nama,$kat, $satuan,$beli, $jual,$min, $desimal,$stok, $user) {$pdo->prepare('INSERT INTO barang (kode, nama, kategori_id, satuan, harga_beli, harga_jual, stok, stok_min, desimal) VALUES (?,?,?,?,?,?,0,?,?)')
                        ->execute([$kode,$nama, $kat,$satuan, $beli,$jual, $min,$desimal]);
                    $bid = (int)$pdo->lastInsertId();
                    if ($stok > 0) {
                        $row =$pdo->query("SELECT * FROM barang WHERE id = $bid FOR UPDATE")->fetch();
                        apply_stock($pdo, $row, 'masuk',$stok, ['harga_beli' => $beli, 'keterangan' => 'Stok awal', 'user_id' =>$user['id']]);
                    }
                });
                flash('ok', "Barang \"$nama\" ditambahkan.");
            }
        } elseif ($act === 'toggle') {
            $id = (int)$_POST['id'];
            $pdo->prepare('UPDATE barang SET aktif = 1 - aktif WHERE id = ?')->execute([$id]);
            flash('ok', 'Status barang diubah.');
        } elseif ($act === 'delete') {
            $id = (int)$_POST['id'];
            $c =$pdo->prepare('SELECT COUNT(*) FROM transaksi_item WHERE barang_id = ?');
            $c->execute([$id]);
            if ((int)$c->fetchColumn() > 0) throw new DomainException('Barang sudah pernah terjual, tidak bisa dihapus. Nonaktifkan saja agar riwayat tetap utuh.');
            $pdo->prepare('DELETE FROM barang WHERE id = ?')->execute([$id]);
            flash('ok', 'Barang dihapus.');
        } elseif ($act === 'save_kategori') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = post_str('nama', 80);$ikon = post_str('ikon', 8) ?: '📦';
            if ($nama === '') throw new DomainException('Nama kategori wajib diisi.');
            if ($id) $pdo->prepare('UPDATE kategori SET nama=?, ikon=? WHERE id=?')->execute([$nama, $ikon,$id]);
            else $pdo->prepare('INSERT INTO kategori (nama, ikon) VALUES (?,?)')->execute([$nama,$ikon]);
            flash('ok', 'Kategori disimpan.');
        } elseif ($act === 'delete_kategori') {
            $pdo->prepare('DELETE FROM kategori WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('ok', 'Kategori dihapus. Barang di dalamnya menjadi tanpa kategori.');
        }
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
    } catch (PDOException $e) {
        flash('error', ($e->getCode() === '23000') ? 'Data duplikat (nama atau kode sudah ada).' : 'Terjadi kesalahan database.');
    }
    redirect('barang.php');
}

$kategori =$pdo->query('SELECT k.*, (SELECT COUNT(*) FROM barang b WHERE b.kategori_id = k.id) jml FROM kategori k ORDER BY k.nama')->fetchAll();
$barang =$pdo->query('SELECT b.*, k.nama kat_nama, k.ikon FROM barang b LEFT JOIN kategori