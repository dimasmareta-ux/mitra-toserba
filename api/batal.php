<?php
/** Batalkan transaksi (admin): kembalikan stok, coret catatan kas. */
require dirname(__DIR__) . '/includes/bootstrap.php';
api_guard(true, true);

$in = json_in();
$id = (int)($in['id'] ?? 0);
$alasan = mb_substr(trim((string)($in['alasan'] ?? '')), 0, 200);
$user = current_user();

try {
    in_transaction(function (PDO $pdo) use ($id, $alasan, $user) {
        $st = $pdo->prepare('SELECT * FROM transaksi WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $t = $st->fetch();
        if (!$t) throw new DomainException('Transaksi tidak ditemukan.');
        if ($t['status'] === 'batal') throw new DomainException('Transaksi sudah dibatalkan sebelumnya.');

        $now = date('Y-m-d H:i:s');
        $items = $pdo->prepare('SELECT * FROM transaksi_item WHERE transaksi_id = ? AND barang_id IS NOT NULL ORDER BY barang_id');
        $items->execute([$id]);
        foreach ($items->fetchAll() as $i) {
            $b = $pdo->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
            $b->execute([$i['barang_id']]);
            if ($row = $b->fetch()) {
                apply_stock($pdo, $row, 'batal_jual', (float)$i['qty'], ['transaksi_id' => $id, 'user_id' => $user['id'], 'keterangan' => 'Batal ' . $t['no_transaksi'], 'at' => $now]);
            }
        }
        $pdo->prepare("UPDATE transaksi SET status='batal', batal_oleh=?, batal_at=?, batal_alasan=? WHERE id=?")
            ->execute([$user['id'], $now, $alasan ?: null, $id]);
        $pdo->prepare('UPDATE arus_kas SET dibatalkan = 1 WHERE transaksi_id = ?')->execute([$id]);
    });
    json_out(['ok' => true]);
} catch (DomainException $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('[batal] ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Gagal membatalkan transaksi.'], 500);
}
