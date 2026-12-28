<?php
/**
 * Konfigurasi aplikasi Mitra Toserba.
 *
 * Nilai di bawah adalah default. Untuk mengubahnya tanpa mengedit file ini,
 * buat file  config/config.local.php  yang mengembalikan array dengan kunci
 * yang ingin ditimpa (file ini dibuat otomatis oleh install.php).
 */
$config = [
    'app_name' => 'Mitra Toserba',
    'toko' => [
        'nama'   => 'Warung Mitra Toserba',
        'alamat' => 'Desa Banjar Negeri, Kec. Natar, Kab. Lampung Selatan',
        'footer' => 'Terima kasih sudah berbelanja!',
    ],
    'timezone' => 'Asia/Jakarta',
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'mitra_toserba',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}
return $config;
