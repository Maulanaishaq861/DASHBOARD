<?php
/**
 * informasi.php
 * Halaman dilindungi login - lihat components/auth_check.php
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php'; // Digunakan untuk query data dinamis

$pageTitle    = 'Informasi Layanan';
$pageSubtitle = 'Pengumuman dan informasi publik';

// --- CONTOH LOGIKA FETCH DATA DARI DATABASE ---
// Adjust query & nama tabel sesuai struktur DB Anda (misal: tabel `informasi`)

// 1. Ambil ringkasan/counter
// $totalInfo = $koneksi->query("SELECT COUNT(*) AS total FROM informasi")->fetch_assoc()['total'] ?? 0;
// $totalPublished = $koneksi->query("SELECT COUNT(*) AS total FROM informasi WHERE status = 'published'")->fetch_assoc()['total'] ?? 0;
// $totalDraft = $koneksi->query("SELECT COUNT(*) AS total FROM informasi WHERE status = 'draft'")->fetch_assoc()['total'] ?? 0;

$totalInfo = 0;
$totalPublished = 0;
$totalDraft = 0;

// 2. Ambil list data pengumuman
// $queryInfo = $koneksi->query("SELECT * FROM informasi ORDER BY created_at DESC LIMIT 6");
// $listInformasi = $queryInfo ? $queryInfo->fetch_all(MYSQLI_ASSOC) : [];

$listInformasi = []; // Inisialisasi array kosong
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Informasi Layanan - Kecamatan Pajarakan</title>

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

  .skeleton-fade { animation: fadein .4s ease both; }
  @keyframes fadein { from { opacity:0; transform: translateY(4px);} to {opacity:1; transform: translateY(0);} }

  #sidebar { transition: transform .25s ease; }
  @media (max-width: 1023px) {
    #sidebar { position: fixed; z-index: 40; height: 100vh; transform: translateX(-100%); }
    #sidebar.open { transform: translateX(0); }
    #overlay { transition: opacity .25s ease; }
  }

  /* Badge status */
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

  /* Tab navigasi */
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

  /* Filter pill */
  .filter-pill {
    font-size: 12.5px; font-weight: 600; color: #64748B;
    background: #fff; border: 1px solid #E2E8F0;
    padding: 0.5rem 1rem; border-radius: 999px;
    transition: background-color .15s ease, color .15s ease, border-color .15s ease;
  }
  .filter-pill:hover { border-color: #CBD5E1; color: #334155; }
  .filter-pill.active { background: #2563EB; border-color: #2563EB; color: #fff; }

  /* Rating bintang */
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
          <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pageTitle) ?></h2>
          <p class="text-[13px] text-slate-500"><?= htmlspecialchars($pageSubtitle) ?></p>
        </div>
        <a href="tambah_informasi.php" class="flex items-center justify-center gap-2 bg-accent hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-card shrink-0 transition-colors">
          <i data-lucide="plus" class="w-4 h-4"></i> Tambah Informasi Baru
        </a>
      </div>

      <!-- ============ RINGKASAN MINI ============ -->
      <section class="grid grid-cols-3 gap-4">
        <div class="card p-4 shadow-card">
          <p class="text-[11px] font-medium text-slate-500">Total Informasi</p>
          <p class="text-xl font-extrabold text-slate-900 mt-1 mono"><?= number_format($totalInfo) ?></p>
        </div>
        <div class="card p-4 shadow-card">
          <p class="text-[11px] font-medium text-slate-500">Published</p>
          <p class="text-xl font-extrabold text-status-selesai mt-1 mono"><?= number_format($totalPublished) ?></p>
        </div>
        <div class="card p-4 shadow-card">
          <p class="text-[11px] font-medium text-slate-500">Draft</p>
          <p class="text-xl font-extrabold text-slate-500 mt-1 mono"><?= number_format($totalDraft) ?></p>
        </div>
      </section>

      <!-- ============ GRID CARD PENGUMUMAN ============ -->
      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php if (!empty($listInformasi)): ?>
          <?php foreach ($listInformasi as $info): ?>
            <?php 
              $isPublished = ($info['status'] ?? '') === 'published';
              $badgeClass  = $isPublished ? 'badge-aktif' : 'badge-nonaktif';
              $badgeStatus = $isPublished ? 'Published' : 'Draft';
              $iconName    = htmlspecialchars($info['icon'] ?? 'megaphone');
            ?>
            <div class="card shadow-card overflow-hidden flex flex-col">
              <div class="h-32 bg-gradient-to-br from-navy to-slate-700 flex items-center justify-center relative">
                <i data-lucide="<?= $iconName ?>" class="w-10 h-10 text-white/70"></i>
                <span class="absolute top-3 right-3 badge <?= $badgeClass ?>">
                  <span class="badge-dot"></span> <?= $badgeStatus ?>
                </span>
              </div>
              <div class="p-4 flex-1 flex flex-col">
                <h3 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2">
                  <?= htmlspecialchars($info['judul'] ?? '-') ?>
                </h3>
                <div class="flex items-center gap-1.5 text-[12px] text-slate-500 mt-2.5">
                  <i data-lucide="calendar" class="w-3.5 h-3.5"></i> 
                  <?= isset($info['created_at']) ? date('d M Y', strtotime($info['created_at'])) : '-' ?>
                </div>
                <div class="flex items-center gap-1.5 text-[12px] text-slate-500 mt-1">
                  <i data-lucide="users" class="w-3.5 h-3.5"></i> 
                  <?= htmlspecialchars($info['sasaran'] ?? 'Umum') ?>
                </div>

                <div class="flex items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                  <a href="edit_informasi.php?id=<?= $info['id'] ?? 0 ?>" class="flex-1 flex items-center justify-center gap-1.5 text-[12px] font-semibold text-accent bg-blue-50 hover:bg-blue-100 py-2 rounded-lg transition-colors">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                  </a>
                  <a href="hapus_informasi.php?id=<?= $info['id'] ?? 0 ?>" onclick="return confirm('Yakin ingin menghapus informasi ini?');" class="flex items-center justify-center text-slate-400 hover:text-status-ditolak hover:bg-red-50 w-8 h-8 rounded-lg transition-colors shrink-0">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- State jika data kosong -->
          <div class="col-span-full card p-8 text-center text-slate-500 shadow-card">
            <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 text-slate-400"></i>
            <p class="text-sm font-semibold text-slate-700">Belum Ada Informasi</p>
            <p class="text-xs text-slate-400 mt-1">Silakan tambahkan informasi atau pengumuman baru.</p>
          </div>
        <?php endif; ?>
      </section>

      <!-- Footer pagination -->
      <?php if (!empty($listInformasi)): ?>
      <div class="flex items-center justify-center gap-1.5 pt-2">
        <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-slate-50" disabled>
          <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </button>
        <button class="w-8 h-8 flex items-center justify-center rounded-lg bg-accent text-white text-[12px] font-semibold">1</button>
        <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
          <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </button>
      </div>
      <?php endif; ?>

    </main>

    <!-- ============ [E] FOOTER ============ -->
    <footer class="px-5 lg:px-8 py-5 border-t border-slate-200 bg-bgmain">
      <p class="text-center text-[12px] text-slate-500">
        &copy; <?= date('Y') ?> Kecamatan Pajarakan. Semua Hak Dilindungi.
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
</script>

</body>
</html>