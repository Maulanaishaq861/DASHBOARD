<?php
/**
 * layanan.php
 * Halaman dilindungi login - lihat components/auth_check.php
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php'; // Siap dipakai untuk query data dinamis dari tabel terkait

$pageTitle    = 'Manajemen Layanan Publik';
$pageSubtitle = 'Kelola daftar, syarat, dan status layanan';
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Layanan Publik - Kecamatan Pajarakan</title>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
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

  #sidebar { transition: transform .25s ease; }
  @media (max-width: 1023px) {
    #sidebar { position: fixed; z-index: 40; height: 100vh; transform: translateX(-100%); }
    #sidebar.open { transform: translateX(0); }
    #overlay { transition: opacity .25s ease; }
  }

  .badge {
    display: inline-flex; align-items: center; gap: 0.375rem;
    font-size: 11px; font-weight: 700; padding: 0.25rem 0.625rem;
    border-radius: 999px; white-space: nowrap;
  }
  .badge-dot { width: 6px; height: 6px; border-radius: 999px; }
  .badge-aktif { background: #DBEAFE; color: #1D4ED8; }
  .badge-aktif .badge-dot { background: #3B82F6; }
  .badge-nonaktif { background: #F1F5F9; color: #64748B; }
  .badge-nonaktif .badge-dot { background: #94A3B8; }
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
          <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pageTitle) ?></h2>
          <p class="text-[13px] text-slate-500"><?= htmlspecialchars($pageSubtitle) ?></p>
        </div>
        <!-- Tombol Tambah Layanan (Diakses ke tambah_layanan.php) -->
        <a href="tambah_layanan.php" class="flex items-center justify-center gap-2 bg-accent hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-card shrink-0 transition-colors">
          <i data-lucide="plus" class="w-4 h-4"></i> Tambah Layanan
        </a>
      </div>

      <!-- ============ TABLE CARD ============ -->
      <div class="card shadow-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200">
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5 w-14">No</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">Nama Layanan</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">Syarat</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5 w-32">Status</th>
                <th class="text-right font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5 w-24">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Surat Keterangan Domisili')">
                <td class="px-5 py-4 text-slate-500 mono">01</td>
                <td class="px-5 py-4 font-medium text-slate-800">Surat Keterangan Domisili</td>
                <td class="px-5 py-4 text-slate-500">KTP, KK, Surat Pengantar RT/RW</td>
                <td class="px-5 py-4"><span class="badge badge-aktif"><span class="badge-dot"></span> Aktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=1" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Surat Keterangan Tidak Mampu')">
                <td class="px-5 py-4 text-slate-500 mono">02</td>
                <td class="px-5 py-4 font-medium text-slate-800">Surat Keterangan Tidak Mampu</td>
                <td class="px-5 py-4 text-slate-500">KTP, KK, Surat Pengantar Desa</td>
                <td class="px-5 py-4"><span class="badge badge-aktif"><span class="badge-dot"></span> Aktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=2" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Surat Keterangan Usaha')">
                <td class="px-5 py-4 text-slate-500 mono">03</td>
                <td class="px-5 py-4 font-medium text-slate-800">Surat Keterangan Usaha</td>
                <td class="px-5 py-4 text-slate-500">KTP, KK, Foto Lokasi Usaha</td>
                <td class="px-5 py-4"><span class="badge badge-aktif"><span class="badge-dot"></span> Aktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=3" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Surat Keterangan Ahli Waris')">
                <td class="px-5 py-4 text-slate-500 mono">04</td>
                <td class="px-5 py-4 font-medium text-slate-800">Surat Keterangan Ahli Waris</td>
                <td class="px-5 py-4 text-slate-500">KTP, KK, Akta Kematian, Silsilah Keluarga</td>
                <td class="px-5 py-4"><span class="badge badge-aktif"><span class="badge-dot"></span> Aktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=4" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Izin Keramaian')">
                <td class="px-5 py-4 text-slate-500 mono">05</td>
                <td class="px-5 py-4 font-medium text-slate-800">Izin Keramaian</td>
                <td class="px-5 py-4 text-slate-500">KTP, Surat Pengantar RT/RW, Denah Lokasi</td>
                <td class="px-5 py-4"><span class="badge badge-aktif"><span class="badge-dot"></span> Aktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=5" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

              <tr class="hover:bg-slate-50/70 transition-colors cursor-pointer" onclick="viewDetail('Surat Pengantar Nikah')">
                <td class="px-5 py-4 text-slate-500 mono">06</td>
                <td class="px-5 py-4 font-medium text-slate-800">Surat Pengantar Nikah</td>
                <td class="px-5 py-4 text-slate-500">KTP, KK, Surat Pengantar Desa</td>
                <td class="px-5 py-4"><span class="badge badge-nonaktif"><span class="badge-dot"></span> Nonaktif</span></td>
                <td class="px-5 py-4 text-right" onclick="event.stopPropagation();">
                  <a href="edit_layanan.php?id=6" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                </td>
              </tr>

            </tbody>
          </table>
        </div>

        <!-- Footer tabel -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-3.5 border-t border-slate-100">
          <p class="text-[12px] text-slate-500">Menampilkan 6 dari 24 jenis layanan</p>
          <div class="flex items-center gap-1.5">
            <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50" disabled>
              <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </button>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg bg-accent text-white text-[12px] font-semibold">1</button>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 text-[12px] font-semibold hover:bg-slate-50">2</button>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 text-[12px] font-semibold hover:bg-slate-50">3</button>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
          </div>
        </div>
      </div>

    </main>

    <!-- ============ FOOTER ============ -->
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

  function toggleProfileMenu() {
    document.getElementById('profileMenuDropdown').classList.toggle('hidden');
  }

  document.addEventListener('click', (e) => {
    const wrap = document.getElementById('profileMenuWrap');
    if (wrap && !wrap.contains(e.target)) {
      document.getElementById('profileMenuDropdown').classList.add('hidden');
    }
  });

  // Handler Event Click Baris Tabel
  function viewDetail(namaLayanan) {
    alert('Menampilkan detail layanan: ' + namaLayanan);
  }
</script>

</body>
</html>