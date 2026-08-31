<?php
/**
 * statistik.php
 * Halaman dilindungi login - lihat components/auth_check.php
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/components/helpers.php';

$pageTitle    = 'Statistik Layanan';
$pageSubtitle = 'Analisis data pelayanan publik';

$tahunIni  = (int) date('Y');
$bulanIni  = (int) date('n');

// ==== TOTAL PEMOHON BULAN INI ====
$stmtBulanIni = $koneksi->prepare(
    "SELECT COUNT(*) FROM permohonan WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan"
);
$stmtBulanIni->execute(['tahun' => $tahunIni, 'bulan' => $bulanIni]);
$totalBulanIni = (int) $stmtBulanIni->fetchColumn();

// ==== PERSENTASE SELESAI (KESELURUHAN) ====
$ringkasanStatus = $koneksi->query(
    "SELECT COUNT(*) AS total, SUM(status = 'selesai') AS selesai FROM permohonan"
)->fetch();
$totalPermohonanAll = (int) ($ringkasanStatus['total'] ?? 0);
$totalSelesaiAll    = (int) ($ringkasanStatus['selesai'] ?? 0);
$persenSelesaiAll   = $totalPermohonanAll > 0 ? round($totalSelesaiAll / $totalPermohonanAll * 100) : 0;

// ==== RATA-RATA WAKTU PELAYANAN ====
// Catatan: tabel `permohonan` belum menyimpan tanggal_selesai, sehingga durasi
// proses belum bisa dihitung. Tambahkan kolom tanggal_selesai untuk mengaktifkan ini.

// ==== IKM ====
$ringkasanSurvey = $koneksi->query(
    "SELECT AVG(nilai_ikm) AS rata_rata FROM survey"
)->fetch();
$rataRataIkm  = (float) ($ringkasanSurvey['rata_rata'] ?? 0);
$totalSurvey  = (int) ($koneksi->query("SELECT COUNT(*) FROM survey")->fetchColumn() ?? 0);
$kategoriIkm  = kategori_ikm($rataRataIkm);

// ==== TREN PERMOHONAN 12 BULAN TAHUN INI ====
$stmtTrenTahunan = $koneksi->prepare(
    "SELECT MONTH(tanggal) AS bulan, COUNT(*) AS jumlah
     FROM permohonan
     WHERE YEAR(tanggal) = :tahun
     GROUP BY MONTH(tanggal)"
);
$stmtTrenTahunan->execute(['tahun' => $tahunIni]);
$trenTahunan = array_fill(1, 12, 0);
foreach ($stmtTrenTahunan->fetchAll() as $row) {
    $trenTahunan[(int) $row['bulan']] = (int) $row['jumlah'];
}
$dataTrenTahunanJson = json_encode(array_values($trenTahunan));

// ==== PROPORSI LAYANAN (TAHUN INI) ====
$stmtProporsi = $koneksi->prepare(
    "SELECT jenis_layanan, COUNT(*) AS jumlah
     FROM permohonan
     WHERE YEAR(tanggal) = :tahun
     GROUP BY jenis_layanan
     ORDER BY jumlah DESC"
);
$stmtProporsi->execute(['tahun' => $tahunIni]);
$proporsiLayanan  = $stmtProporsi->fetchAll();
$totalProporsi    = array_sum(array_column($proporsiLayanan, 'jumlah'));
$warnaProporsi    = ['#2563EB', '#3B82F6', '#60A5FA', '#EAB308', '#22C55E', '#94A3B8'];

$proporsiLabelJson = json_encode(array_column($proporsiLayanan, 'jenis_layanan'));
$proporsiDataJson  = json_encode(array_map('intval', array_column($proporsiLayanan, 'jumlah')));
$proporsiWarnaJson = json_encode(array_map(
    fn($i) => $warnaProporsi[$i % count($warnaProporsi)],
    array_keys($proporsiLayanan)
));
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistik Layanan - Kecamatan Pajarakan</title>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest"></script>
<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: {
          sans: ['Plus Jakarta Sans', 'sans-serif'],
          mono: ['JetBrains Mono', 'monospace'],
        },
        colors: {
          bgmain: '#F8FAFC',
          navy: '#0F172A',
          navyhover: '#1E293B',
          accent: '#2563EB',
          status: {
            total: '#3B82F6',
            selesai: '#22C55E',
            proses: '#EAB308',
            ditolak: '#EF4444',
          }
        },
        boxShadow: {
          card: '0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 1px 3px 0 rgba(15, 23, 42, 0.06)',
          loginCard: '0 20px 40px -12px rgba(15, 23, 42, 0.18)',
        }
      }
    }
  }
</script>

<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; }
  .mono { font-family: 'JetBrains Mono', monospace; }

  ::-webkit-scrollbar { width: 6px; height: 6px; }
  ::-webkit-scrollbar-track { background: transparent; }
  ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 999px; }
  ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }

  .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; }

  .nav-item {
    display: flex; align-items: center; gap: 0.75rem;
    padding: 0.625rem 0.875rem; border-radius: 0.5rem;
    color: #94A3B8; font-size: 0.875rem; font-weight: 500;
    transition: background-color .15s ease, color .15s ease;
  }
  .nav-item:hover { background-color: #1E293B; color: #F1F5F9; }
  .nav-item.active {
    background-color: #2563EB; color: #ffffff;
    box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.45);
  }
  .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }

  .card { background: #fff; border: 1px solid #EEF2F7; border-radius: 0.875rem; }

  .skeleton-fade { animation: fadein .4s ease both; }
  @keyframes fadein { from { opacity:0; transform: translateY(4px);} to {opacity:1; transform: translateY(0);} }

  #sidebar { transition: transform .25s ease; }
  @media (max-width: 1023px) {
    #sidebar { position: fixed; z-index: 40; height: 100vh; transform: translateX(-100%); }
    #sidebar.open { transform: translateX(0); }
    #overlay { transition: opacity .25s ease; }
  }

  /* Badge status (dipakai di tabel permohonan, pengaduan, dll) */
  .badge {
    display: inline-flex; align-items: center; gap: 0.375rem;
    font-size: 11px; font-weight: 700; padding: 0.25rem 0.625rem;
    border-radius: 999px; white-space: nowrap;
  }
  .badge-dot { width: 6px; height: 6px; border-radius: 999px; }
  .badge-selesai { background: #DCFCE7; color: #15803D; }
  .badge-selesai .badge-dot { background: #22C55E; }
  .badge-proses { background: #FEF9C3; color: #A16207; }
  .badge-proses .badge-dot { background: #EAB308; }
  .badge-ditolak { background: #FEE2E2; color: #B91C1C; }
  .badge-ditolak .badge-dot { background: #EF4444; }
  .badge-aktif { background: #DBEAFE; color: #1D4ED8; }
  .badge-aktif .badge-dot { background: #3B82F6; }
  .badge-nonaktif { background: #F1F5F9; color: #64748B; }
  .badge-nonaktif .badge-dot { background: #94A3B8; }

  /* Tab navigasi (dipakai di halaman Pengaturan) */
  .tab-btn {
    display: flex; align-items: center; gap: 0.5rem;
    padding: 0.75rem 0.25rem; margin-right: 1.75rem;
    font-size: 13.5px; font-weight: 600; color: #64748B;
    border-bottom: 2px solid transparent; white-space: nowrap;
    transition: color .15s ease, border-color .15s ease;
  }
  .tab-btn:hover { color: #1E293B; }
  .tab-btn.active { color: #2563EB; border-color: #2563EB; }
  .tab-btn svg { width: 16px; height: 16px; }

  /* Toggle switch */
  .switch-track {
    width: 2.75rem; height: 1.5rem; background: #E2E8F0; border-radius: 999px;
    position: relative; transition: background-color .15s ease; flex-shrink: 0;
  }
  .switch-track::after {
    content: ''; position: absolute; top: 2px; left: 2px;
    width: 1.25rem; height: 1.25rem; background: #fff; border-radius: 999px;
    transition: transform .15s ease; box-shadow: 0 1px 2px rgba(0,0,0,.15);
  }
  input:checked + .switch-track { background: #2563EB; }
  input:checked + .switch-track::after { transform: translateX(1.25rem); }

  /* Filter pill (dipakai di halaman Pengaduan) */
  .filter-pill {
    font-size: 12.5px; font-weight: 600; color: #64748B;
    background: #fff; border: 1px solid #E2E8F0;
    padding: 0.5rem 1rem; border-radius: 999px;
    transition: background-color .15s ease, color .15s ease, border-color .15s ease;
  }
  .filter-pill:hover { border-color: #CBD5E1; color: #334155; }
  .filter-pill.active { background: #2563EB; border-color: #2563EB; color: #fff; }

  /* Rating bintang (dipakai di halaman Survey) */
  .star-filled { color: #EAB308; fill: #EAB308; }
  .star-empty { color: #E2E8F0; fill: #E2E8F0; }
</style>

</head>

<body class="bg-bgmain text-slate-800 antialiased">

<div class="flex min-h-screen">

<?php include __DIR__ . '/components/sidebar.php'; ?>

  <!-- ============ MAIN CONTENT ============ -->
  <div class="flex-1 min-w-0 flex flex-col">

<?php include __DIR__ . '/components/header.php'; ?>

    <!-- ============ MAIN SCROLL AREA ============ -->
    <main class="flex-1 px-5 lg:px-8 py-6 space-y-6">

<!-- ============ PAGE HEADER ============ -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-slate-900">Statistik &amp; Laporan</h2>
          <p class="text-[13px] text-slate-500">Analisis kinerja pelayanan publik Kecamatan Pajarakan</p>
        </div>
        <div class="flex items-center gap-2 text-sm font-medium bg-white border border-slate-200 rounded-lg pl-3 pr-2.5 py-2 shadow-card shrink-0 w-fit">
          <i data-lucide="calendar" class="w-4 h-4 text-accent"></i>
          <span class="text-slate-700">Tahun 2026</span>
          <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
        </div>
      </div>

      <!-- ============ RINGKASAN CARDS ============ -->
      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="card p-5 shadow-card">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Total Pemohon Bulan Ini</p>
              <p class="text-2xl font-extrabold text-slate-900 mt-1.5 mono"><?= format_angka($totalBulanIni) ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center">
              <i data-lucide="users" class="w-5 h-5 text-status-total"></i>
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 text-[12px] font-semibold text-slate-500">
            <span class="text-slate-400 font-normal">Permohonan masuk bulan berjalan</span>
          </div>
        </div>

        <div class="card p-5 shadow-card">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Persentase Selesai</p>
              <p class="text-2xl font-extrabold text-slate-900 mt-1.5 mono"><?= $persenSelesaiAll ?>%</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-green-50 flex items-center justify-center">
              <i data-lucide="check-circle-2" class="w-5 h-5 text-status-selesai"></i>
            </div>
          </div>
          <div class="mt-3.5">
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-status-selesai rounded-full" style="width:<?= $persenSelesaiAll ?>%"></div>
            </div>
          </div>
        </div>

        <div class="card p-5 shadow-card">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Rata-rata Waktu Pelayanan</p>
              <p class="text-2xl font-extrabold text-slate-900 mt-1.5">-</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-yellow-50 flex items-center justify-center">
              <i data-lucide="timer" class="w-5 h-5 text-status-proses"></i>
            </div>
          </div>
          <div class="flex items-center gap-1.5 mt-3 text-[12px] font-semibold text-slate-500">
            Data durasi proses belum tersedia
          </div>
        </div>

        <div class="card p-5 shadow-card bg-navy border-none">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-400">Indeks Kepuasan (IKM)</p>
              <p class="text-2xl font-extrabold text-white mt-1.5 mono"><?= $totalSurvey > 0 ? format_desimal($rataRataIkm) : '-' ?></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center">
              <i data-lucide="smile" class="w-5 h-5 text-blue-400"></i>
            </div>
          </div>
          <div class="flex items-center gap-1.5 mt-3 text-[12px] font-semibold text-slate-300">
            <span class="w-1.5 h-1.5 rounded-full bg-status-selesai"></span>
            <?= $totalSurvey > 0 ? 'Kategori ' . $kategoriIkm['huruf'] . ' &mdash; ' . $kategoriIkm['label'] : 'Belum ada data survey' ?>
          </div>
        </div>

      </section>

      <!-- ============ GRID 2 KOLOM: CHART ============ -->
      <section class="grid grid-cols-1 xl:grid-cols-2 gap-5">

        <!-- Chart 1: Tren Permohonan Bulanan -->
        <div class="card p-5 lg:p-6 shadow-card">
          <div class="flex items-center justify-between mb-1">
            <div>
              <h2 class="font-bold text-slate-900 text-sm lg:text-base">Tren Permohonan Bulanan 2026</h2>
              <p class="text-[12px] text-slate-500">Jumlah permohonan masuk per bulan</p>
            </div>
            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-accent bg-blue-50 px-2.5 py-1 rounded-full shrink-0">
              <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i> 2026
            </div>
          </div>
          <div class="h-72 mt-3">
            <canvas id="chartTrenTahunan"></canvas>
          </div>
        </div>

        <!-- Chart 2: Proporsi Layanan -->
        <div class="card p-5 lg:p-6 shadow-card">
          <div class="flex items-center justify-between mb-1">
            <div>
              <h2 class="font-bold text-slate-900 text-sm lg:text-base">Proporsi Layanan Paling Banyak Diajukan</h2>
              <p class="text-[12px] text-slate-500">Distribusi jenis layanan sepanjang 2026</p>
            </div>
          </div>
          <div class="h-72 mt-3 flex items-center justify-center">
            <canvas id="chartProporsiLayanan"></canvas>
          </div>
          <div class="grid grid-cols-2 gap-x-4 gap-y-2 mt-4">
            <?php if (empty($proporsiLayanan)): ?>
            <p class="col-span-2 text-[12px] text-slate-400 text-center py-2">Belum ada data</p>
            <?php else: ?>
              <?php foreach ($proporsiLayanan as $i => $item): ?>
                <?php $persen = $totalProporsi > 0 ? round($item['jumlah'] / $totalProporsi * 100) : 0; ?>
            <div class="flex items-center gap-2 text-[12px] text-slate-600">
              <span class="w-2.5 h-2.5 rounded-full" style="background-color:<?= $warnaProporsi[$i % count($warnaProporsi)] ?>"></span>
              <?= htmlspecialchars($item['jenis_layanan']) ?> (<?= $persen ?>%)
            </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </section>

    </main>

    <!-- ============ [E] FOOTER ============ -->
    <footer class="px-5 lg:px-8 py-5 border-t border-slate-200 bg-bgmain">
      <p class="text-center text-[12px] text-slate-500">
        &copy; 2026 Kecamatan Pajarakan. Semua Hak Dilindungi.
      </p>
    </footer>

  </div>
</div>

<script>
lucide.createIcons();

  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('hidden');
  }

  // Dropdown menu profil (header kanan atas)
  function toggleProfileMenu() {
    document.getElementById('profileMenuDropdown').classList.toggle('hidden');
  }
  document.addEventListener('click', (e) => {
    const wrap = document.getElementById('profileMenuWrap');
    if (wrap && !wrap.contains(e.target)) {
      document.getElementById('profileMenuDropdown').classList.add('hidden');
    }
  });


  Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
  Chart.defaults.color = '#64748B';

  /* ============ CHART 1: TREN PERMOHONAN BULANAN 2026 ============ */
  const ctxTrenTahunan = document.getElementById('chartTrenTahunan').getContext('2d');
  const gradientBar = ctxTrenTahunan.createLinearGradient(0, 0, 0, 280);
  gradientBar.addColorStop(0, '#2563EB');
  gradientBar.addColorStop(1, '#60A5FA');

  new Chart(ctxTrenTahunan, {
    type: 'bar',
    data: {
      labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
      datasets: [{
        label: 'Permohonan',
        data: <?= $dataTrenTahunanJson ?>,
        backgroundColor: gradientBar,
        borderRadius: 6,
        maxBarThickness: 28,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0F172A',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: (ctx) => ` ${ctx.parsed.y.toLocaleString('id-ID')} permohonan`
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { callback: (v) => v.toLocaleString('id-ID') },
          grid: { color: '#F1F5F9' },
          border: { display: false }
        },
        x: {
          grid: { display: false },
          border: { display: false }
        }
      }
    }
  });

  /* ============ CHART 2: PROPORSI LAYANAN ============ */
  new Chart(document.getElementById('chartProporsiLayanan'), {
    type: 'doughnut',
    data: {
      labels: <?= $proporsiLabelJson ?>,
      datasets: [{
        data: <?= $proporsiDataJson ?>,
        backgroundColor: <?= $proporsiWarnaJson ?>,
        borderWidth: 0,
        hoverOffset: 6,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0F172A',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: (ctx) => {
              const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
              const persen = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
              return ` ${ctx.label}: ${ctx.parsed.toLocaleString('id-ID')} (${persen}%)`;
            }
          }
        }
      }
    }
  });
</script>

</body>
</html>