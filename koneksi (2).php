<?php
/**
 * koneksi.php
 * -----------------------------------------------------------------
 * Koneksi database menggunakan PDO (PHP Data Objects).
 * Disiapkan untuk Laragon (juga kompatibel dengan XAMPP) — MySQL
 * default: host localhost, user root, tanpa password.
 *
 * Cara pakai di halaman lain:
 *   require_once __DIR__ . '/koneksi.php';
 *   $stmt = $koneksi->prepare("SELECT * FROM permohonan WHERE status = :status");
 *   $stmt->execute(['status' => 'selesai']);
 *   $data = $stmt->fetchAll();
 * -----------------------------------------------------------------
 */

// ==== MODE DEVELOPMENT: tampilkan semua error PHP ====
// PENTING: kalau layar jadi PUTIH KOSONG tanpa pesan apa pun, itu tandanya
// ada fatal error tapi disembunyikan. Baris di bawah ini memaksa error
// selalu ditampilkan supaya mudah di-debug. Non-aktifkan (hapus/comment)
// baris ini kalau nanti aplikasi sudah jadi/di-deploy ke server publik.
error_reporting(E_ALL);
ini_set('display_errors', '1');

// ==== KONFIGURASI DATABASE (sesuaikan jika perlu) ====
$db_host    = 'localhost';   // di Laragon, jika 'localhost' bermasalah, coba ganti ke '127.0.0.1'
$db_name    = 'kecamatan_pajarakan';
$db_user    = 'root';
$db_pass    = '';            // default Laragon/XAMPP: password kosong
$db_charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $koneksi = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die(
        '<div style="font-family: sans-serif; max-width: 640px; margin: 60px auto; padding: 24px; ' .
        'background: #FEF2F2; border: 1px solid #FECACA; border-radius: 12px; color: #991B1B;">' .
        '<h2 style="margin-top:0;">Koneksi Database Gagal</h2>' .
        '<p><b>Pesan error:</b> ' . htmlspecialchars($e->getMessage()) . '</p>' .
        '<p style="margin-bottom:0;"><b>Coba cek:</b></p>' .
        '<ol>' .
        '<li>Service <b>MySQL</b> di Laragon sudah menyala (klik "Start All")?</li>' .
        '<li>Database <b>kecamatan_pajarakan</b> sudah di-import lewat phpMyAdmin (database.sql)?</li>' .
        '<li>Kalau host "localhost" error, coba ganti <code>$db_host</code> di koneksi.php jadi <code>127.0.0.1</code>.</li>' .
        '<li>Cek ulang user/password MySQL kamu (default Laragon: root, tanpa password).</li>' .
        '</ol>' .
        '</div>'
    );
}