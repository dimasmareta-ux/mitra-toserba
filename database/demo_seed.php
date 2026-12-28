<?php
/**
 * Data demo: ~30 hari transaksi realistis agar dashboard, grafik, dan laporan langsung terisi.
 * Dipanggil oleh install.php. Hanya memakai tabel yang sudah dibuat schema.sql.
 */
function seed_demo(PDO $pdo, int $days = 30): array
{
    mt_srand(2026);
    $pdo->beginTransaction();
    foreach (['arus_kas', 'transaksi_item', 'transaksi', 'stok_mutasi'] as $t) $pdo->exec("DELETE FROM $t");
    $pdo->exec('UPDATE barang SET stok = 0');

    $users = $pdo->query("SELECT id, role FROM users WHERE aktif = 1")->fetchAll();
    $kasirId = 1; $adminId = 1;
    foreach ($users as $u) { if ($u['role'] === 'kasir') $kasirId = (int)$u['id']; else $adminId = (int)$u['id']; }

    $barang = [];
    foreach ($pdo->query('SELECT * FROM barang WHERE aktif = 1')->fetchAll() as $b) {
        $b['stok'] = 0.0;
        $b['w'] = 1 + (int)(8 / max(1, $b['harga_jual'] / 4000)); // barang murah lebih sering laku
        if (preg_match('/^(MIE|MNM|BRS-002|MYK-001|GLA-001|TLR-001)/', $b['kode'])) $b['w'] += 5;
        $barang[(int)$b['id']] = $b;
    }
    $pool = [];
    foreach ($barang as $id => $b) for ($i = 0; $i < $b['w']; $i++) $pool[] = $id;

    $insMut = $pdo->prepare('INSERT INTO stok_mutasi (barang_id,tipe,qty,stok_sebelum,stok_sesudah,harga_beli,supplier,keterangan,transaksi_id,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $insKas = $pdo->prepare('INSERT INTO arus_kas (tanggal,tipe,kategori,jumlah,keterangan,transaksi_id,mutasi_id,user_id) VALUES (?,?,?,?,?,?,?,?)');
    $insTrx = $pdo->prepare('INSERT INTO transaksi (no_transaksi,tanggal,user_id,total,bayar,kembali) VALUES (?,?,?,?,?,?)');
    $insItem = $pdo->prepare('INSERT INTO transaksi_item (transaksi_id,barang_id,kode,nama,satuan,harga_beli,harga_jual,qty,subtotal) VALUES (?,?,?,?,?,?,?,?,?)');
    $suppliers = ['Grosir Natar', 'Toko Sumber Rejeki', 'Agen Sembako Jati Agung', 'Distributor Lampung Jaya'];

    $mutasi = function (int $id, string $tipe, float $qty, string $at, array $m = []) use (&$barang, $insMut): int {
        $b = &$barang[$id];
        $before = $b['stok'];
        $b['stok'] = round($before + $qty, 2);
        $insMut->execute([$id, $tipe, $qty, $before, $b['stok'], $m['beli'] ?? null, $m['sup'] ?? null, $m['ket'] ?? null, $m['trx'] ?? null, $m['user'] ?? null, $at]);
        return 0;
    };
    $restock = function (int $id, string $at, float $target) use (&$barang, $pdo, $mutasi, $insKas, $adminId, $suppliers) {
        $b = $barang[$id];
        $qty = $target - $b['stok'];
        if ($qty <= 0) return;
        if (!$b['desimal']) $qty = ceil($qty);
        $sup = $suppliers[array_rand($suppliers)];
        $mutasi($id, 'masuk', $qty, $at, ['beli' => $b['harga_beli'], 'sup' => $sup, 'user' => $adminId, 'ket' => $b['stok'] == 0 ? 'Stok awal' : 'Restock']);
        $mid = (int)$pdo->lastInsertId();
        $insKas->execute([$at, 'keluar', 'pembelian_stok', (int)round($qty * $b['harga_beli']), 'Beli ' . $b['nama'] . ' x' . rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') . ' (' . $sup . ')', null, $mid, $adminId]);
    };

    $start = strtotime("-" . ($days - 1) . " days 06:00:00");
    foreach ($barang as $id => $b) $restock($id, date('Y-m-d 06:00:00', $start), max($b['stok_min'] * 6, 40));

    $now = time();
    $seq = [];
    for ($d = 0; $d < $days; $d++) {
        $day = strtotime(date('Y-m-d', $start) . " +$d days");
        $dow = (int)date('w', $day);
        $nTrx = mt_rand(14, 26) + (in_array($dow, [0, 6], true) ? 8 : 0) + (int)($d / 6);
        // jam ramai: pagi & sore
        $hours = [6, 6, 7, 7, 7, 8, 8, 9, 10, 11, 12, 13, 14, 15, 16, 16, 17, 17, 17, 18, 18, 19, 20, 21];
        $times = [];
        for ($i = 0; $i < $nTrx; $i++) $times[] = $day + $hours[array_rand($hours)] * 3600 + mt_rand(0, 3599);
        sort($times);

        foreach ($times as $ts) {
            if ($ts > $now - 60) continue;
            $at = date('Y-m-d H:i:s', $ts);
            $lines = [];
            $nItems = mt_rand(1, 5);
            for ($k = 0; $k < $nItems; $k++) {
                $id = $pool[array_rand($pool)];
                if (isset($lines[$id])) continue;
                $b = $barang[$id];
                $qty = $b['desimal'] ? [0.5, 1, 1, 1.5, 2][mt_rand(0, 4)] : (mt_rand(1, 10) > 7 ? mt_rand(2, 4) : 1);
                if ($b['stok'] < $qty) $restock($id, date('Y-m-d H:i:s', $ts - 1800), max($b['stok_min'] * 6, 40));
                $lines[$id] = $qty;
            }
            $total = 0;
            foreach ($lines as $id => $q) $total += (int)round($q * $barang[$id]['harga_jual']);
            $bayar = $total;
            foreach ([1000, 5000, 10000, 20000, 50000, 100000] as $den) { $c = (int)(ceil($total / $den) * $den); if (mt_rand(0, 2) > 0 || $den === 100000) { $bayar = $c; break; } }
            $ymd = date('ymd', $ts);
            $seq[$ymd] = ($seq[$ymd] ?? 0) + 1;
            $no = 'TRX' . $ymd . '-' . str_pad((string)$seq[$ymd], 4, '0', STR_PAD_LEFT);
            $uid = mt_rand(1, 10) > 2 ? $kasirId : $adminId;
            $insTrx->execute([$no, $at, $uid, $total, $bayar, $bayar - $total]);
            $tid = (int)$pdo->lastInsertId();
            foreach ($lines as $id => $q) {
                $b = $barang[$id];
                $insItem->execute([$tid, $id, $b['kode'], $b['nama'], $b['satuan'], $b['harga_beli'], $b['harga_jual'], $q, (int)round($q * $b['harga_jual'])]);
                $mutasi($id, 'jual', -$q, $at, ['trx' => $tid, 'user' => $uid, 'ket' => $no]);
            }
            $insKas->execute([$at, 'masuk', 'penjualan', $total, 'Penjualan ' . $no, $tid, null, $uid]);
        }
        // biaya operasional sesekali
        if ($d % 9 === 3) {
            $items = [['Bayar listrik & air', 185000], ['Beli plastik kresek', 45000], ['Uang kebersihan & keamanan', 30000], ['Bensin angkut barang', 60000]];
            $o = $items[intdiv($d, 9) % 4];
            $insKas->execute([date('Y-m-d 15:00:00', $day), 'keluar', 'operasional', $o[1], $o[0], null, null, $adminId]);
        }
    }

    // Buat contoh stok menipis / habis agar notifikasi terlihat hidup
    $nowStr = date('Y-m-d H:i:s');
    $demoLow = ['MIE-003' => 'menipis', 'BMB-004' => 'menipis', 'MNM-004' => 'menipis', 'KBS-004' => 'habis'];
    foreach ($barang as $id => $b) {
        if (!isset($demoLow[$b['kode']])) continue;
        $target = $demoLow[$b['kode']] === 'habis' ? 0 : max(0, $b['stok_min'] - ($b['desimal'] ? 1 : 1));
        $diff = round($b['stok'] - $target, 2);
        if ($diff > 0) $mutasi($id, 'rusak', -$diff, $nowStr, ['ket' => 'Hasil stok opname / kemasan rusak', 'user' => $adminId]);
    }

    foreach ($barang as $id => $b) $pdo->prepare('UPDATE barang SET stok = ? WHERE id = ?')->execute([$b['stok'], $id]);
    $pdo->commit();
    return [
        'transaksi' => (int)$pdo->query('SELECT COUNT(*) FROM transaksi')->fetchColumn(),
        'omzet' => (int)$pdo->query('SELECT COALESCE(SUM(total),0) FROM transaksi')->fetchColumn(),
    ];
}
