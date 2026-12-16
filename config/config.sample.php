<?php
/**
 * Contoh konfigurasi. Installer akan membuat config/config.php secara otomatis.
 * Salin manual menjadi config.php hanya jika tidak menggunakan installer.
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'nama_database',
        'user' => 'user_database',
        'pass' => 'password_database',
    ],
    // true = tampilkan detail error (hanya untuk pengembangan)
    'debug' => false,
    // true jika mod_rewrite tidak tersedia (URL menjadi /index.php/halaman)
    'index_php' => false,
    'app_key' => 'ganti-dengan-string-acak',
];
