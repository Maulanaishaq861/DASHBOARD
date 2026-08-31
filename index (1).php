<?php
/**
 * index.php
 * -----------------------------------------------------------------
 * Entry point aplikasi. Ini file PERTAMA yang diakses browser saat
 * membuka folder project (mis. http://localhost/pajarakan_dashboard/
 * atau http://pajarakan-dashboard.test/ kalau pakai Laragon Auto Virtual Host).
 *
 * Logika:
 *   - Sudah login  -> redirect ke dashboard.php
 *   - Belum login  -> redirect ke login.php
 * -----------------------------------------------------------------
 */

// Tampilkan error kalau ada masalah, supaya tidak jadi layar putih kosong
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect harus terjadi SEBELUM ada output apa pun (termasuk spasi/baris kosong
// sebelum tag <?php di atas). Kalau muncul warning "headers already sent",
// itu tandanya ada karakter/spasi tersembunyi sebelum tag <?php file ini.
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;