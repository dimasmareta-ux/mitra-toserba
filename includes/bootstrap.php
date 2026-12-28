<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$GLOBALS['cfg'] = require APP_ROOT . '/config/config.php';
date_default_timezone_set($GLOBALS['cfg']['timezone']);

if (session_status() === PHP_SESSION_NONE) {
    session_name('mitra_toserba_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ------------------------------------------------------------------ */
/*  URL & output helpers                                               */
/* ------------------------------------------------------------------ */
function cfg(string $key, $default = null)
{
    $v = $GLOBALS['cfg'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function base_url(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $doc  = rtrim(str_replace('\\', '/', (string)(realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '')), '/');
    $root = str_replace('\\', '/', APP_ROOT);
    if ($doc !== '' && strpos($root, $doc) === 0) {
        $b = substr($root, strlen($doc));
    } else {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
    return $b = rtrim($b, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/** Angka tanpa nol di belakang koma: 1.5 -> "1,5", 10.00 -> "10" */
function angka($n): string
{
    $s = number_format((float)$n, 2, ',', '.');
    return rtrim(rtrim($s, '0'), ',');
}

const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function tgl(?string $dt, bool $withTime = false, bool $shortMonth = false): string
{
    if (!$dt) return '-';
    $t = strtotime($dt);
    $bln = BULAN[(int)date('n', $t)];
    if ($shortMonth) $bln = mb_substr($bln, 0, 3);
    $s = date('j', $t) . ' ' . $bln . ' ' . date('Y', $t);
    return $withTime ? $s . ', ' . date('H:i', $t) : $s;
}

function hari_tgl(string $date): string
{
    $t = strtotime($date);
    return HARI[(int)date('w', $t)] . ', ' . tgl($date);
}

/** Ambil bilangan bulat dari input uang, mis. "1.250.000" -> 1250000 */
function int_in($v): int
{
    return (int)preg_replace('/\D/', '', (string)$v);
}

/** Ambil desimal dari input, menerima koma maupun titik: "1,5" -> 1.5 */
function dec_in($v): float
{
    $v = trim((string)$v);
    if ($v === '') return 0.0;
    if (strpos($v, ',') !== false) $v = str_replace('.', '', $v);
    return round((float)str_replace(',', '.', $v), 2);
}

function post_str(string $key, int $max = 255): string
{
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}

function valid_date(?string $d): bool
{
    return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
}

function icon(string $name, string $class = ''): string
{
    return '<svg class="ic ' . e($class) . '" aria-hidden="true"><use href="#i-' . e($name) . '"/></svg>';
}

/* ------------------------------------------------------------------ */
/*  Database                                                           */
/* ------------------------------------------------------------------ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
    } catch (PDOException $ex) {
        db_error_page($ex);
    }
    return $pdo;
}

function db_error_page(PDOException $ex): void
{
    $notInstalled = in_array((int)$ex->getCode(), [1049, 1045, 2002], true);
    $isApi = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Tidak dapat terhubung ke database.']);
        exit;
    }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Database belum siap</title><body style="font-family:system-ui;background:#f3f6fb;display:grid;place-items:center;min-height:100vh;margin:0">'
        . '<div style="max-width:520px;background:#fff;border-radius:16px;padding:32px;box-shadow:0 10px 40px rgba(20,40,75,.12)">'
        . '<h1 style="margin:0 0 8px;color:#15294f;font-size:22px">Database belum siap</h1>'
        . '<p style="color:#64708a;line-height:1.6">Aplikasi belum bisa terhubung ke database MySQL. '
        . ($notInstalled ? 'Jalankan installer untuk membuat database dan mengisi data awal.' : 'Periksa pengaturan di <code>config/config.php</code>.') . '</p>'
        . '<a href="' . e(url('install.php')) . '" style="display:inline-block;background:#f39324;color:#fff;text-decoration:none;padding:11px 20px;border-radius:10px;font-weight:600">Buka Installer</a>'
        . '<p style="color:#9aa5bd;font-size:12px;margin-top:20px">Detail: ' . e($ex->getMessage()) . '</p></div></body>';
    exit;
}

/** Jalankan callback di dalam transaksi database. */
function in_transaction(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn($pdo);
        $pdo->commit();
        return $r;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

/* ------------------------------------------------------------------ */
/*  Session, flash, CSRF                                               */
/* ------------------------------------------------------------------ */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function csrf_require(): void
{
    if (!csrf_ok()) {
        http_response_code(419);
        if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) json_out(['ok' => false, 'error' => 'Sesi kedaluwarsa, muat ulang halaman.'], 419);
        flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/* ------------------------------------------------------------------ */
/*  Auth                                                               */
/* ------------------------------------------------------------------ */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function refresh_session_user(): bool
{
    $u = current_user();
    if (!$u) return false;
    $st = db()->prepare('SELECT id, nama, username, role, aktif FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    $row = $st->fetch();
    if (!$row || !(int)$row['aktif']) {
        unset($_SESSION['user']);
        return false;
    }
    $_SESSION['user'] = ['id' => (int)$row['id'], 'nama' => $row['nama'], 'username' => $row['username'], 'role' => $row['role']];
    return true;
}

function require_login(): void
{
    if (!current_user() || !refresh_session_user()) {
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Halaman tersebut hanya untuk Admin / Pemilik.');
        redirect('kasir.php');
    }
}

function home_for_role(): string
{
    return is_admin() ? 'dashboard.php' : 'kasir.php';
}

/* ------------------------------------------------------------------ */
/*  JSON API helpers                                                   */
/* ------------------------------------------------------------------ */
function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '', true);
    return is_array($d) ? $d : [];
}

function api_guard(bool $admin = false, bool $post = false): void
{
    if (!current_user() || !refresh_session_user()) json_out(['ok' => false, 'error' => 'Silakan login kembali.'], 401);
    if ($admin && !is_admin()) json_out(['ok' => false, 'error' => 'Hanya untuk admin.'], 403);
    if ($post) {
        if (!is_post()) json_out(['ok' => false, 'error' => 'Metode tidak valid.'], 405);
        csrf_require();
    }
}

/* ------------------------------------------------------------------ */
/*  Query helpers (dipakai banyak halaman)                             */
/* ------------------------------------------------------------------ */
/** Batas waktu [dari, sampai) untuk rentang tanggal Y-m-d inklusif. */
function date_range(string $from, string $to): array
{
    return [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
}

function low_stock_count(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM barang WHERE aktif = 1 AND stok <= stok_min')->fetchColumn();
}

function low_stock_items(int $limit = 8): array
{
    $limit = max(1, $limit);
    return db()->query("SELECT b.id, b.kode, b.nama, b.satuan, b.stok, b.stok_min, k.ikon
                        FROM barang b LEFT JOIN kategori k ON k.id = b.kategori_id
                        WHERE b.aktif = 1 AND b.stok <= b.stok_min
                        ORDER BY (b.stok <= 0) DESC, b.stok / GREATEST(b.stok_min, 1) ASC, b.nama LIMIT $limit")->fetchAll();
}

function sales_summary(string $from, string $to): array
{
    [$a, $b] = date_range($from, $to);
    $pdo = db();
    $st = $pdo->prepare("SELECT COUNT(*) trx, COALESCE(SUM(total),0) omzet FROM transaksi WHERE status='selesai' AND tanggal >= ? AND tanggal < ?");
    $st->execute([$a, $b]);
    $r = $st->fetch();
    $st = $pdo->prepare("SELECT COALESCE(SUM(i.qty),0) qty, COALESCE(SUM(i.subtotal - i.qty * i.harga_beli),0) laba
                         FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                         WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ?");
    $st->execute([$a, $b]);
    $i = $st->fetch();
    return [
        'trx'   => (int)$r['trx'],
        'omzet' => (int)$r['omzet'],
        'qty'   => (float)$i['qty'],
        'laba'  => (int)round((float)$i['laba']),
        'avg'   => $r['trx'] ? (int)round($r['omzet'] / $r['trx']) : 0,
    ];
}

function cash_summary(string $from, string $to): array
{
    [$a, $b] = date_range($from, $to);
    $st = db()->prepare("SELECT COALESCE(SUM(CASE WHEN tipe='masuk' THEN jumlah END),0) masuk,
                                COALESCE(SUM(CASE WHEN tipe='keluar' THEN jumlah END),0) keluar
                         FROM arus_kas WHERE dibatalkan = 0 AND tanggal >= ? AND tanggal < ?");
    $st->execute([$a, $b]);
    $r = $st->fetch();
    return ['masuk' => (int)$r['masuk'], 'keluar' => (int)$r['keluar'], 'saldo' => (int)$r['masuk'] - (int)$r['keluar']];
}

/** Penjualan per hari untuk rentang tertentu, terisi 0 untuk hari kosong. */
function daily_sales(string $from, string $to): array
{
    [$a, $b] = date_range($from, $to);
    $st = db()->prepare("SELECT DATE(tanggal) d, COUNT(*) trx, SUM(total) omzet FROM transaksi
                         WHERE status='selesai' AND tanggal >= ? AND tanggal < ? GROUP BY DATE(tanggal)");
    $st->execute([$a, $b]);
    $map = [];
    foreach ($st as $r) $map[$r['d']] = $r;
    $laba = db()->prepare("SELECT DATE(t.tanggal) d, SUM(i.subtotal - i.qty * i.harga_beli) laba
                           FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                           WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ? GROUP BY DATE(t.tanggal)");
    $laba->execute([$a, $b]);
    $lm = [];
    foreach ($laba as $r) $lm[$r['d']] = (int)round((float)$r['laba']);
    $out = [];
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
        $d = date('Y-m-d', $t);
        $out[] = [
            'd'     => $d,
            'trx'   => (int)($map[$d]['trx'] ?? 0),
            'omzet' => (int)($map[$d]['omzet'] ?? 0),
            'laba'  => $lm[$d] ?? 0,
        ];
    }
    return $out;
}

function top_products(string $from, string $to, int $limit = 5): array
{
    [$a, $b] = date_range($from, $to);
    $limit = max(1, $limit);
    $st = db()->prepare("SELECT i.nama, i.satuan, SUM(i.qty) qty, SUM(i.subtotal) omzet, SUM(i.subtotal - i.qty * i.harga_beli) laba
                         FROM transaksi_item i JOIN transaksi t ON t.id = i.transaksi_id
                         WHERE t.status='selesai' AND t.tanggal >= ? AND t.tanggal < ?
                         GROUP BY i.nama, i.satuan ORDER BY omzet DESC LIMIT $limit");
    $st->execute([$a, $b]);
    return $st->fetchAll();
}

function next_kode(string $prefix = 'BRG'): string
{
    $n = (int)db()->query('SELECT COALESCE(MAX(id),0)+1 FROM barang')->fetchColumn();
    return $prefix . '-' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
}

/** Tulis mutasi stok + ubah stok barang. Harus dipanggil di dalam transaksi DB dan barang sudah di-lock. */
function apply_stock(PDO $pdo, array $barang, string $tipe, float $qtySigned, array $meta = []): int
{
    $before = (float)$barang['stok'];
    $after  = round($before + $qtySigned, 2);
    if ($after < -0.0001) throw new RuntimeException('Stok ' . $barang['nama'] . ' tidak mencukupi (tersisa ' . angka($before) . ').');
    $pdo->prepare('UPDATE barang SET stok = ? WHERE id = ?')->execute([$after, $barang['id']]);
    $pdo->prepare('INSERT INTO stok_mutasi (barang_id, tipe, qty, stok_sebelum, stok_sesudah, harga_beli, supplier, keterangan, transaksi_id, user_id, created_at)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $barang['id'], $tipe, $qtySigned, $before, $after,
            $meta['harga_beli'] ?? null, $meta['supplier'] ?? null, $meta['keterangan'] ?? null,
            $meta['transaksi_id'] ?? null, $meta['user_id'] ?? null, $meta['at'] ?? date('Y-m-d H:i:s'),
        ]);
    return (int)$pdo->lastInsertId();
}

const MUTASI_LABEL = [
    'masuk' => 'Stok masuk', 'jual' => 'Terjual', 'batal_jual' => 'Batal jual',
    'rusak' => 'Rusak / kedaluwarsa', 'koreksi_tambah' => 'Koreksi (+)', 'koreksi_kurang' => 'Koreksi (−)',
];
const KAS_LABEL = [
    'penjualan' => 'Penjualan', 'pembelian_stok' => 'Pembelian stok', 'operasional' => 'Operasional', 'lainnya' => 'Lainnya',
];
