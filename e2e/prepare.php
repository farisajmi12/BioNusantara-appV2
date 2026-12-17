<?php

/**
 * Menyiapkan berkas basis data SQLite untuk pengujian browser (Playwright).
 *
 * Laravel menolak berjalan bila berkas basis data SQLite belum ada, dan
 * pembuatan otomatisnya bersifat interaktif, jadi berkasnya disiapkan di sini
 * supaya perintahnya aman dijalankan di lokal maupun di CI.
 *
 * Pemakaian: php e2e/prepare.php
 */
$path = __DIR__.'/../database/e2e.sqlite';

if (! file_exists($path)) {
    touch($path);
    echo "Dibuat: {$path}\n";
} else {
    echo "Sudah ada: {$path}\n";
}
