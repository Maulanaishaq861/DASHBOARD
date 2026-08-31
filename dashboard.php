<?php
/**
 * dashboard.php
 * Halaman dilindungi login - lihat components/auth_check.php
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php'; // siap dipakai untuk query data dinamis dari tabel terkait

$pageTitle    = 'Dashboard Pelayanan';
$pageSubtitle = 'Kecamatan Pajarakan &mdash; Ringkasan kinerja layanan publik';
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Pelayanan - Kecamatan Pajarakan</title>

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

<!-- ============ [B] FILTER TANGGAL & REAL-TIME ============ -->
      <section class="card p-4 lg:p-5 shadow-card skeleton-fade">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

          <!-- Tanggal & Jam Real-Time -->
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
              <i data-lucide="calendar-clock" class="w-5 h-5 text-accent"></i>
            </div>
            <div>
              <p id="jamRealTime" class="text-lg font-extrabold text-slate-900 mono leading-none">--:--:--</p>
              <p id="tanggalRealTime" class="text-[12.5px] font-medium text-slate-500 mt-1">Memuat tanggal...</p>
            </div>
          </div>

          <!-- Filter Rentang Tanggal -->
          <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 lg:gap-3">
            <select id="filterPreset" onchange="terapkanPreset()"
              class="text-[13px] font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent/40 focus:border-accent cursor-pointer">
              <option value="hari_ini">Hari Ini</option>
              <option value="7_hari">7 Hari Terakhir</option>
              <option value="bulan_ini" selected>Bulan Ini</option>
              <option value="tahun_ini">Tahun Ini</option>
              <option value="semua">Semua Data</option>
              <option value="kustom">Kustom...</option>
            </select>

            <div class="flex items-center gap-2">
              <input type="date" id="tanggalMulai" onchange="document.getElementById('filterPreset').value='kustom'"
                class="text-[13px] font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-accent/40 focus:border-accent">
              <span class="text-slate-400 text-[12px]">s/d</span>
              <input type="date" id="tanggalSelesai" onchange="document.getElementById('filterPreset').value='kustom'"
                class="text-[13px] font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-accent/40 focus:border-accent">
            </div>

            <button id="btnTerapkanFilter" onclick="terapkanFilterTanggal()"
              class="flex items-center justify-center gap-1.5 bg-accent hover:bg-blue-700 text-white text-[13px] font-semibold px-4 py-2 rounded-lg transition-colors shadow-sm">
              <i data-lucide="filter" class="w-3.5 h-3.5"></i> Terapkan
            </button>
          </div>

        </div>
      </section>

<!-- ============ [C] METRIC CARDS ============ -->
      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

        <!-- Total Permohonan -->
        <div class="card p-5 shadow-card skeleton-fade">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Total Permohonan</p>
              <p id="metricTotalPermohonan" class="text-2xl font-extrabold text-slate-900 mt-1.5 mono">-</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center">
              <i data-lucide="inbox" class="w-5 h-5 text-status-total"></i>
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 text-[12px] font-semibold text-slate-500">
            <span id="metricTotalPermohonanTren" class="text-slate-400 font-normal">Periode terpilih</span>
          </div>
        </div>

        <!-- Selesai -->
        <div class="card p-5 shadow-card skeleton-fade">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Selesai</p>
              <p id="metricSelesai" class="text-2xl font-extrabold text-slate-900 mt-1.5 mono">-</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-green-50 flex items-center justify-center">
              <i data-lucide="check-circle-2" class="w-5 h-5 text-status-selesai"></i>
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 text-[12px] font-semibold text-slate-500">
            <span id="metricSelesaiTren" class="text-slate-400 font-normal">Periode terpilih</span>
          </div>
        </div>

        <!-- Proses -->
        <div class="card p-5 shadow-card skeleton-fade">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Proses</p>
              <p id="metricProses" class="text-2xl font-extrabold text-slate-900 mt-1.5 mono">-</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-yellow-50 flex items-center justify-center">
              <i data-lucide="clock" class="w-5 h-5 text-status-proses"></i>
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 text-[12px] font-semibold text-slate-500">
            <span id="metricProsesTren" class="text-slate-400 font-normal">Periode terpilih</span>
          </div>
        </div>

        <!-- Ditolak -->
        <div class="card p-5 shadow-card skeleton-fade">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-500">Ditolak</p>
              <p id="metricDitolak" class="text-2xl font-extrabold text-slate-900 mt-1.5 mono">-</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-red-50 flex items-center justify-center">
              <i data-lucide="x-circle" class="w-5 h-5 text-status-ditolak"></i>
            </div>
          </div>
          <div class="flex items-center gap-1 mt-3 text-[12px] font-semibold text-slate-500">
            <span id="metricDitolakTren" class="text-slate-400 font-normal">Periode terpilih</span>
          </div>
        </div>

        <!-- Total Jenis Layanan -->
        <div class="card p-5 shadow-card skeleton-fade bg-navy border-none">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-[12px] font-medium text-slate-400">Jenis Layanan</p>
              <p id="metricJenisLayanan" class="text-2xl font-extrabold text-white mt-1.5 mono">- <span class="text-sm font-semibold text-slate-400">Jenis</span></p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center">
              <i data-lucide="layers" class="w-5 h-5 text-blue-400"></i>
            </div>
          </div>
          <div class="flex items-center gap-1.5 mt-3 text-[12px] font-semibold text-slate-300">
            <span class="w-1.5 h-1.5 rounded-full bg-status-selesai"></span> Status: Aktif
          </div>
        </div>

      </section>

      <!-- ============ [D] ROW 1: TREN + DONUT ============ -->
      <section class="grid grid-cols-1 xl:grid-cols-3 gap-5">

        <!-- Grafik Permohonan per Bulan -->
        <div class="card p-5 lg:p-6 shadow-card xl:col-span-2">
          <div class="flex items-center justify-between mb-1">
            <div>
              <h2 class="font-bold text-slate-900 text-sm lg:text-base">Grafik Permohonan per Bulan</h2>
              <p class="text-[12px] text-slate-500">Tren permohonan masuk</p>
            </div>
            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-accent bg-blue-50 px-2.5 py-1 rounded-full">
              <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i> Tahun Ini
            </div>
          </div>
          <div class="h-72 mt-3">
            <canvas id="chartTren"></canvas>
          </div>
        </div>

        <!-- Donut Chart -->
        <div class="card p-5 lg:p-6 shadow-card flex flex-col">
          <h2 class="font-bold text-slate-900 text-sm lg:text-base">Permohonan per Status</h2>
          <p class="text-[12px] text-slate-500 mb-3">Distribusi status permohonan</p>

          <div class="relative flex-1 flex items-center justify-center min-h-[190px]">
            <canvas id="chartDonut"></canvas>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
              <p id="donutTotalCenter" class="text-2xl font-extrabold text-slate-900 mono">-</p>
              <p class="text-[11px] text-slate-500 font-medium">Total</p>
            </div>
          </div>

          <div class="space-y-2.5 mt-4">
            <div class="flex items-center justify-between text-[13px]">
              <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-status-selesai"></span> Selesai</span>
              <span id="donutSelesaiVal" class="font-semibold text-slate-800">- <span class="text-slate-400 font-normal">(-%)</span></span>
            </div>
            <div class="flex items-center justify-between text-[13px]">
              <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-status-proses"></span> Proses</span>
              <span id="donutProsesVal" class="font-semibold text-slate-800">- <span class="text-slate-400 font-normal">(-%)</span></span>
            </div>
            <div class="flex items-center justify-between text-[13px]">
              <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-status-ditolak"></span> Ditolak</span>
              <span id="donutDitolakVal" class="font-semibold text-slate-800">- <span class="text-slate-400 font-normal">(-%)</span></span>
            </div>
          </div>
        </div>

      </section>

      <!-- ============ [D] ROW 2: TOP 5 LIST + HORIZONTAL BAR ============ -->
      <section class="grid grid-cols-1 xl:grid-cols-5 gap-5">

        <!-- Layanan Terpopuler (List Top 5) -->
        <div class="card p-5 lg:p-6 shadow-card xl:col-span-2">
          <h2 class="font-bold text-slate-900 text-sm lg:text-base">Layanan Terpopuler</h2>
          <p class="text-[12px] text-slate-500 mb-4">Top 5 jenis layanan</p>

          <ol id="top5LayananList" class="space-y-3.5">
            <li class="text-[13px] text-slate-400 text-center py-4">Belum ada data</li>
          </ol>
        </div>

        <!-- Permohonan per Jenis Layanan (Horizontal Bar) -->
        <div class="card p-5 lg:p-6 shadow-card xl:col-span-3">
          <h2 class="font-bold text-slate-900 text-sm lg:text-base">Permohonan per Jenis Layanan</h2>
          <p class="text-[12px] text-slate-500 mb-2">Jumlah permohonan per jenis layanan</p>
          <div class="h-72">
            <canvas id="chartBar"></canvas>
          </div>
        </div>

      </section>

      <!-- ============ [D] ROW 3: GAUGE IKM + PENGADUAN ============ -->
      <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- IKM Gauge -->
        <div class="card p-5 lg:p-6 shadow-card">
          <h2 class="font-bold text-slate-900 text-sm lg:text-base">Tingkat Kepuasan Masyarakat (IKM)</h2>
          <p class="text-[12px] text-slate-500 mb-2">Indeks Kepuasan Masyarakat</p>

          <div class="relative h-48 flex items-end justify-center">
            <canvas id="chartGauge" class="max-h-full"></canvas>
            <div class="absolute inset-x-0 bottom-2 flex flex-col items-center pointer-events-none">
              <p id="ikmScore" class="text-3xl font-extrabold text-slate-900 mono">-</p>
              <span id="ikmBintang" class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-status-selesai bg-green-50 px-2.5 py-0.5 rounded-full">
                <i data-lucide="star" class="w-3 h-3"></i> -
              </span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 mt-5 pt-4 border-t border-slate-100">
            <div class="text-center">
              <p class="text-[11px] text-slate-500 font-medium">Total Responden</p>
              <p id="ikmTotalResponden" class="text-base font-bold text-slate-900 mono">-</p>
            </div>
            <div class="text-center border-l border-slate-100">
              <p class="text-[11px] text-slate-500 font-medium">Periode</p>
              <p id="ikmPeriode" class="text-base font-bold text-slate-900">-</p>
            </div>
          </div>
        </div>

        <!-- Pengaduan Masyarakat -->
        <div class="card p-5 lg:p-6 shadow-card">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="font-bold text-slate-900 text-sm lg:text-base">Pengaduan Masyarakat</h2>
              <p class="text-[12px] text-slate-500">Ringkasan pengaduan</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-red-50 flex items-center justify-center shrink-0">
              <i data-lucide="megaphone" class="w-5 h-5 text-status-ditolak"></i>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-4 text-center">
              <p id="pengaduanTotal" class="text-2xl font-extrabold text-slate-900 mono">-</p>
              <p class="text-[11px] font-medium text-slate-500 mt-1">Total Pengaduan</p>
            </div>
            <div class="rounded-xl bg-yellow-50 border border-yellow-100 p-4 text-center">
              <p id="pengaduanProses" class="text-2xl font-extrabold text-status-proses mono">-</p>
              <p class="text-[11px] font-medium text-slate-500 mt-1">Dalam Proses</p>
            </div>
            <div class="rounded-xl bg-green-50 border border-green-100 p-4 text-center">
              <p id="pengaduanSelesai" class="text-2xl font-extrabold text-status-selesai mono">-</p>
              <p class="text-[11px] font-medium text-slate-500 mt-1">Selesai</p>
            </div>
          </div>

          <!-- Progress bar penyelesaian -->
          <div class="mt-5">
            <div class="flex items-center justify-between text-[12px] mb-1.5">
              <span class="text-slate-500 font-medium">Tingkat Penyelesaian</span>
              <span id="pengaduanProgressPercent" class="font-bold text-slate-800">0%</span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div id="pengaduanProgressBar" class="h-full bg-status-selesai rounded-full" style="width:0%"></div>
            </div>
          </div>
        </div>

      </section>

    </main>

    <!-- ============ [E] FOOTER ============ -->
    <footer class="px-5 lg:px-8 py-5 border-t border-slate-200 bg-bgmain">
      <p class="text-center text-[12px] text-slate-500">
        &copy; <?php echo date('Y'); ?> Kecamatan Pajarakan. Semua Hak Dilindungi.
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


  // Shared font
  Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
  Chart.defaults.color = '#64748B';

  /* ============ 1. LINE / AREA CHART - TREN BULANAN ============ */
  const ctxTren = document.getElementById('chartTren').getContext('2d');
  const gradient = ctxTren.createLinearGradient(0, 0, 0, 280);
  gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)');
  gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

  const bulanLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  const dataTren = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

  let chartTrenInstance = new Chart(ctxTren, {
    type: 'line',
    data: {
      labels: bulanLabels,
      datasets: [{
        label: 'Permohonan',
        data: dataTren,
        borderColor: '#2563EB',
        backgroundColor: gradient,
        fill: true,
        tension: 0.4,
        borderWidth: 2.5,
        pointRadius: 0,
        pointHoverRadius: 6,
        pointBackgroundColor: '#2563EB',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        spanGaps: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0F172A',
          padding: 10,
          cornerRadius: 8,
          titleFont: { weight: '600' },
          callbacks: {
            label: (ctx) => ` ${ctx.parsed.y?.toLocaleString('id-ID')} permohonan`
          }
        }
      },
      scales: {
        y: {
          min: 0,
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

  /* ============ 2. DONUT CHART - STATUS ============ */
  let chartDonutInstance = new Chart(document.getElementById('chartDonut'), {
    type: 'doughnut',
    data: {
      labels: ['Selesai', 'Proses', 'Ditolak'],
      datasets: [{
        data: [0, 0, 0],
        backgroundColor: ['#22C55E', '#EAB308', '#EF4444'],
        borderWidth: 0,
        hoverOffset: 6,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0F172A',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: (ctx) => ` ${ctx.label}: ${ctx.parsed.toLocaleString('id-ID')}`
          }
        }
      }
    }
  });

  /* ============ 3. HORIZONTAL BAR CHART ============ */
  let chartBarInstance = new Chart(document.getElementById('chartBar'), {
    type: 'bar',
    data: {
      labels: [],
      datasets: [{
        data: [],
        backgroundColor: '#2563EB',
        borderRadius: 6,
        maxBarThickness: 22,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#0F172A',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: (ctx) => ` ${ctx.parsed.x.toLocaleString('id-ID')} permohonan`
          }
        }
      },
      scales: {
        x: {
          grid: { color: '#F1F5F9' },
          border: { display: false },
          ticks: { callback: (v) => v.toLocaleString('id-ID') }
        },
        y: {
          grid: { display: false },
          border: { display: false },
          ticks: { font: { size: 11 } }
        }
      }
    }
  });

  /* ============ 4. SEMI-CIRCLE GAUGE - IKM ============ */
  let chartGaugeInstance = new Chart(document.getElementById('chartGauge'), {
    type: 'doughnut',
    data: {
      labels: ['Skor IKM', 'Sisa'],
      datasets: [{
        data: [0, 100],
        backgroundColor: ['#22C55E', '#E2E8F0'],
        borderWidth: 0,
        circumference: 180,
        rotation: 270,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '78%',
      plugins: {
        legend: { display: false },
        tooltip: { enabled: false }
      }
    }
  });

  /* ================================================================
     5. TANGGAL REAL-TIME
  ================================================================ */
  const namaHari  = ['Minggu','Senin','Selasa','Rabu','Kamis',"Jum'at",'Sabtu'];
  const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli',
                      'Agustus','September','Oktober','November','Desember'];

  function updateJamTanggal() {
    const now   = new Date();
    const jam   = String(now.getHours()).padStart(2, '0');
    const menit = String(now.getMinutes()).padStart(2, '0');
    const detik = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('jamRealTime').textContent = `${jam}:${menit}:${detik}`;
    document.getElementById('tanggalRealTime').textContent =
      `${namaHari[now.getDay()]}, ${now.getDate()} ${namaBulan[now.getMonth()]} ${now.getFullYear()}`;
  }
  updateJamTanggal();
  setInterval(updateJamTanggal, 1000);

  /* ================================================================
     6. FILTER RENTANG TANGGAL (preset + kustom + tombol Terapkan)
  ================================================================ */
  function formatTglInput(d) {
    const y  = d.getFullYear();
    const m  = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${dd}`;
  }

  function terapkanPreset() {
    const preset = document.getElementById('filterPreset').value;
    if (preset === 'kustom') return; // biarkan user pilih tanggal manual lalu klik Terapkan

    const today = new Date();
    let mulai = new Date(today);
    let selesai = new Date(today);

    switch (preset) {
      case 'hari_ini':
        break; // mulai = selesai = hari ini
      case '7_hari':
        mulai.setDate(today.getDate() - 6);
        break;
      case 'bulan_ini':
        mulai = new Date(today.getFullYear(), today.getMonth(), 1);
        break;
      case 'tahun_ini':
        mulai = new Date(today.getFullYear(), 0, 1);
        break;
      case 'semua':
        mulai = new Date(2000, 0, 1);
        break;
    }
    document.getElementById('tanggalMulai').value   = formatTglInput(mulai);
    document.getElementById('tanggalSelesai').value = formatTglInput(selesai);
    terapkanFilterTanggal();
  }

  async function terapkanFilterTanggal() {
    const mulai   = document.getElementById('tanggalMulai').value;
    const selesai = document.getElementById('tanggalSelesai').value;

    if (!mulai || !selesai) return;
    if (mulai > selesai) {
      alert('Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
      return;
    }

    const btn = document.getElementById('btnTerapkanFilter');
    const labelAsli = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Memuat...';
    lucide.createIcons();

    try {
      const res = await fetch(`ajax_dashboard_filter.php?mulai=${mulai}&selesai=${selesai}`);
      if (!res.ok) throw new Error('Gagal mengambil data dari server');
      const data = await res.json();
      if (data.error) throw new Error(data.error);
      renderDataDashboard(data, mulai, selesai);
    } catch (err) {
      console.error(err);
      alert('Terjadi kesalahan saat memuat data dashboard: ' + err.message);
    } finally {
      btn.disabled = false;
      btn.innerHTML = labelAsli;
      lucide.createIcons();
    }
  }

  function setDonutLegend(id, value, total) {
    const persen = total > 0 ? Math.round((value / total) * 100) : 0;
    document.getElementById(id).innerHTML =
      `${value.toLocaleString('id-ID')} <span class="text-slate-400 font-normal">(${persen}%)</span>`;
  }

  function renderDataDashboard(data, mulai, selesai) {
    const labelPeriode = `${mulai} s/d ${selesai}`;

    // --- kartu metrik ---
    document.getElementById('metricTotalPermohonan').textContent = (data.total_permohonan ?? 0).toLocaleString('id-ID');
    document.getElementById('metricSelesai').textContent         = (data.selesai ?? 0).toLocaleString('id-ID');
    document.getElementById('metricProses').textContent          = (data.proses ?? 0).toLocaleString('id-ID');
    document.getElementById('metricDitolak').textContent         = (data.ditolak ?? 0).toLocaleString('id-ID');
    document.getElementById('metricTotalPermohonanTren').textContent = labelPeriode;
    document.getElementById('metricSelesaiTren').textContent         = labelPeriode;
    document.getElementById('metricProsesTren').textContent          = labelPeriode;
    document.getElementById('metricDitolakTren').textContent         = labelPeriode;
    document.getElementById('metricJenisLayanan').innerHTML =
      `${data.jenis_layanan ?? 0} <span class="text-sm font-semibold text-slate-400">Jenis</span>`;

    // --- donut status ---
    const totalDonut = (data.selesai ?? 0) + (data.proses ?? 0) + (data.ditolak ?? 0);
    document.getElementById('donutTotalCenter').textContent = totalDonut.toLocaleString('id-ID');
    chartDonutInstance.data.datasets[0].data = [data.selesai ?? 0, data.proses ?? 0, data.ditolak ?? 0];
    chartDonutInstance.update();
    setDonutLegend('donutSelesaiVal', data.selesai ?? 0, totalDonut);
    setDonutLegend('donutProsesVal', data.proses ?? 0, totalDonut);
    setDonutLegend('donutDitolakVal', data.ditolak ?? 0, totalDonut);

    // --- tren (harian/bulanan menyesuaikan panjang rentang) ---
    chartTrenInstance.data.labels = data.tren?.labels ?? [];
    chartTrenInstance.data.datasets[0].data = data.tren?.data ?? [];
    chartTrenInstance.update();

    // --- top 5 layanan + bar chart ---
    const topLayanan = data.top_layanan ?? [];
    chartBarInstance.data.labels = topLayanan.map(x => x.nama);
    chartBarInstance.data.datasets[0].data = topLayanan.map(x => x.jumlah);
    chartBarInstance.update();

    const listEl = document.getElementById('top5LayananList');
    if (topLayanan.length === 0) {
      listEl.innerHTML = '<li class="text-[13px] text-slate-400 text-center py-4">Belum ada data pada periode ini</li>';
    } else {
      listEl.innerHTML = topLayanan.map((item, i) => `
        <li class="flex items-center gap-3">
          <span class="w-6 h-6 rounded-full bg-blue-50 text-accent text-[11px] font-bold flex items-center justify-center shrink-0">${i + 1}</span>
          <span class="flex-1 text-[13px] font-medium text-slate-700 truncate">${item.nama}</span>
          <span class="text-[13px] font-bold text-slate-900 mono">${item.jumlah.toLocaleString('id-ID')}</span>
        </li>
      `).join('');
    }

    // --- IKM gauge ---
    const ikmSkor = data.ikm_skor ?? 0;
    chartGaugeInstance.data.datasets[0].data = [ikmSkor, Math.max(0, 100 - ikmSkor)];
    chartGaugeInstance.update();
    document.getElementById('ikmScore').textContent = ikmSkor.toFixed(1);
    document.getElementById('ikmBintang').innerHTML = `<i data-lucide="star" class="w-3 h-3"></i> ${data.ikm_predikat ?? '-'}`;
    document.getElementById('ikmTotalResponden').textContent = (data.ikm_responden ?? 0).toLocaleString('id-ID');
    document.getElementById('ikmPeriode').textContent = data.periode_label ?? labelPeriode;

    // --- ringkasan pengaduan ---
    const pengaduan = data.pengaduan ?? { total: 0, proses: 0, selesai: 0 };
    document.getElementById('pengaduanTotal').textContent   = (pengaduan.total ?? 0).toLocaleString('id-ID');
    document.getElementById('pengaduanProses').textContent  = (pengaduan.proses ?? 0).toLocaleString('id-ID');
    document.getElementById('pengaduanSelesai').textContent = (pengaduan.selesai ?? 0).toLocaleString('id-ID');
    const persenSelesai = pengaduan.total > 0 ? Math.round((pengaduan.selesai / pengaduan.total) * 100) : 0;
    document.getElementById('pengaduanProgressBar').style.width = persenSelesai + '%';
    document.getElementById('pengaduanProgressPercent').textContent = persenSelesai + '%';

    lucide.createIcons();
  }

  // Muat data pertama kali begitu halaman dibuka (default: Bulan Ini)
  document.addEventListener('DOMContentLoaded', terapkanPreset);
</script>

</body>
</html>