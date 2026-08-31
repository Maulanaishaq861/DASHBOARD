<?php
/**
 * ajax_dashboard_filter.php
 * ------------------------------------------------------------------
 * Endpoint AJAX untuk mengambil data dashboard sesuai rentang tanggal.
 * Dipanggil dari dashboard.php lewat fetch():
 *   ajax_dashboard_filter.php?mulai=YYYY-MM-DD&selesai=YYYY-MM-DD
 *
 * PENTING — SESUAIKAN DENGAN STRUKTUR DATABASE ANDA:
 * File ini ditulis dengan ASUMSI struktur tabel berikut (karena file
 * koneksi.php / skema database tidak ikut diupload). Periksa & ganti
 * nama tabel/kolom pada query di bawah (ditandai komentar SESUAIKAN)
 * agar cocok dengan database "kecamatn_pajarakan" milik Anda:
 *
 *   permohonan (id, jenis_layanan_id, tanggal_pengajuan, status)
 *              status berisi: 'proses' | 'selesai' | 'ditolak'
 *   layanan    (id, nama_layanan, status)  status: 'aktif' | 'nonaktif'
 *   survey     (id, rating, tanggal)       rating skala 1-5
 *   pengaduan  (id, tanggal, status)       status: 'belum_dibaca' | 'diproses' | 'selesai'
 *
 * Jika nama tabel/kolom Anda berbeda, cukup ubah string SQL di bawah —
 * struktur JSON yang dikembalikan (yang dibaca dashboard.php) tidak
 * perlu diubah.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

// Deteksi otomatis nama variabel koneksi mysqli yang umum dipakai.
// SESUAIKAN jika koneksi.php Anda memakai nama variabel lain.
$koneksi = $koneksi ?? $conn ?? $mysqli ?? $db ?? null;
if (!$koneksi) {
    echo json_encode(['error' => 'Variabel koneksi database tidak ditemukan. Buka ajax_dashboard_filter.php dan sesuaikan nama variabel koneksi (baris setelah require koneksi.php).']);
    exit;
}

// -------- Ambil & validasi parameter tanggal --------
function validasiTanggal($tgl) {
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

$mulai   = $_GET['mulai']   ?? date('Y-m-01');
$selesai = $_GET['selesai'] ?? date('Y-m-d');
if (!validasiTanggal($mulai))   { $mulai   = date('Y-m-01'); }
if (!validasiTanggal($selesai)) { $selesai = date('Y-m-d'); }
if ($mulai > $selesai) { [$mulai, $selesai] = [$selesai, $mulai]; }

// Karena sudah divalidasi format Y-m-d secara ketat di atas, aman
// disisipkan langsung ke SQL (tidak mengandung karakter selain angka/-).
$mulaiFull   = $mulai . ' 00:00:00';
$selesaiFull = $selesai . ' 23:59:59';

/** Jalankan query dengan aman — kembalikan [] bila tabel/kolom belum ada
 *  (supaya endpoint tidak fatal error walau skema sedikit berbeda). */
function amanQuery($koneksi, $sql) {
    $hasil = @mysqli_query($koneksi, $sql);
    if ($hasil === false) return [];
    $rows = [];
    while ($row = mysqli_fetch_assoc($hasil)) { $rows[] = $row; }
    return $rows;
}

$response = [
    'total_permohonan' => 0, 'selesai' => 0, 'proses' => 0, 'ditolak' => 0,
    'jenis_layanan'    => 0,
    'tren'             => ['labels' => [], 'data' => []],
    'top_layanan'      => [],
    'ikm_skor'         => 0, 'ikm_predikat' => '-', 'ikm_responden' => 0,
    'periode_label'    => date('d M Y', strtotime($mulai)) . ' - ' . date('d M Y', strtotime($selesai)),
    'pengaduan'        => ['total' => 0, 'proses' => 0, 'selesai' => 0],
];

// -------- 1. Ringkasan status permohonan (kartu + donut) --------
// SESUAIKAN nama tabel/kolom: permohonan.tanggal_pengajuan, permohonan.status
$rows = amanQuery($koneksi, "SELECT status, COUNT(*) AS jumlah FROM permohonan
    WHERE tanggal_pengajuan BETWEEN '$mulaiFull' AND '$selesaiFull' GROUP BY status");
foreach ($rows as $r) {
    $status = strtolower(trim($r['status']));
    if (in_array($status, ['selesai', 'proses', 'ditolak'])) {
        $response[$status] = (int) $r['jumlah'];
    }
    $response['total_permohonan'] += (int) $r['jumlah'];
}

// -------- 2. Jenis layanan aktif (snapshot saat ini, tidak difilter tanggal) --------
// SESUAIKAN nama tabel/kolom: layanan.status
$rows = amanQuery($koneksi, "SELECT COUNT(*) AS jumlah FROM layanan WHERE status = 'aktif'");
$response['jenis_layanan'] = (int) ($rows[0]['jumlah'] ?? 0);

// -------- 3. Tren permohonan: harian jika rentang <= 31 hari, bulanan jika lebih panjang --------
$jumlahHari = (strtotime($selesai) - strtotime($mulai)) / 86400;

if ($jumlahHari <= 31) {
    $rows = amanQuery($koneksi, "SELECT DATE(tanggal_pengajuan) AS periode, COUNT(*) AS jumlah
        FROM permohonan WHERE tanggal_pengajuan BETWEEN '$mulaiFull' AND '$selesaiFull'
        GROUP BY periode ORDER BY periode ASC");
    $peta = [];
    foreach ($rows as $r) { $peta[$r['periode']] = (int) $r['jumlah']; }

    $cursor = strtotime($mulai);
    $batas  = strtotime($selesai);
    while ($cursor <= $batas) {
        $key = date('Y-m-d', $cursor);
        $response['tren']['labels'][] = date('d/m', $cursor);
        $response['tren']['data'][]   = $peta[$key] ?? 0;
        $cursor = strtotime('+1 day', $cursor);
    }
} else {
    $rows = amanQuery($koneksi, "SELECT DATE_FORMAT(tanggal_pengajuan, '%Y-%m') AS periode, COUNT(*) AS jumlah
        FROM permohonan WHERE tanggal_pengajuan BETWEEN '$mulaiFull' AND '$selesaiFull'
        GROUP BY periode ORDER BY periode ASC");
    $peta = [];
    foreach ($rows as $r) { $peta[$r['periode']] = (int) $r['jumlah']; }

    $namaBulanSingkat = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
                          '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $cursor = strtotime(date('Y-m-01', strtotime($mulai)));
    $batas  = strtotime(date('Y-m-01', strtotime($selesai)));
    while ($cursor <= $batas) {
        $key = date('Y-m', $cursor);
        $response['tren']['labels'][] = $namaBulanSingkat[date('m', $cursor)] . ' ' . date('y', $cursor);
        $response['tren']['data'][]   = $peta[$key] ?? 0;
        $cursor = strtotime('+1 month', $cursor);
    }
}

// -------- 4. Top 5 layanan terpopuler pada periode ini --------
// SESUAIKAN nama tabel/kolom: permohonan.jenis_layanan_id -> layanan.id, layanan.nama_layanan
$rows = amanQuery($koneksi, "SELECT l.nama_layanan AS nama, COUNT(p.id) AS jumlah
    FROM permohonan p JOIN layanan l ON p.jenis_layanan_id = l.id
    WHERE p.tanggal_pengajuan BETWEEN '$mulaiFull' AND '$selesaiFull'
    GROUP BY l.id, l.nama_layanan ORDER BY jumlah DESC LIMIT 5");
foreach ($rows as $r) {
    $response['top_layanan'][] = ['nama' => $r['nama'], 'jumlah' => (int) $r['jumlah']];
}

// -------- 5. IKM / survey kepuasan pada periode ini --------
// SESUAIKAN nama tabel/kolom: survey.rating (1-5), survey.tanggal
$rows = amanQuery($koneksi, "SELECT AVG(rating) AS rata, COUNT(*) AS total FROM survey
    WHERE tanggal BETWEEN '$mulaiFull' AND '$selesaiFull'");
if (!empty($rows) && $rows[0]['rata'] !== null) {
    $rata = (float) $rows[0]['rata'];
    $skor = round($rata / 5 * 100, 1); // ubah skala 1-5 menjadi persentase 0-100
    $response['ikm_skor']      = $skor;
    $response['ikm_responden'] = (int) ($rows[0]['total'] ?? 0);
    $response['ikm_predikat']  = $skor >= 88 ? 'Sangat Baik'
                               : ($skor >= 76 ? 'Baik'
                               : ($skor >= 65 ? 'Cukup' : 'Kurang'));
}

// -------- 6. Ringkasan pengaduan pada periode ini --------
// SESUAIKAN nama tabel/kolom: pengaduan.tanggal, pengaduan.status
$rows = amanQuery($koneksi, "SELECT status, COUNT(*) AS jumlah FROM pengaduan
    WHERE tanggal BETWEEN '$mulaiFull' AND '$selesaiFull' GROUP BY status");
foreach ($rows as $r) {
    $status = strtolower(trim($r['status']));
    $response['pengaduan']['total'] += (int) $r['jumlah'];
    if ($status === 'selesai')  $response['pengaduan']['selesai'] = (int) $r['jumlah'];
    if ($status === 'diproses') $response['pengaduan']['proses']  = (int) $r['jumlah'];
}

echo json_encode($response);