<?php
/**
 * permohonan.php
 * Halaman dilindungi login - lihat components/auth_check.php
 * Data diambil langsung dari tabel `permohonan` di database.
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/components/helpers.php';

$pageTitle    = 'Daftar Permohonan Masuk';
$pageSubtitle = 'Pantau dan proses permohonan masyarakat';

// ==== FILTER (search + status) via query string ====
$search       = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$statusValid  = ['selesai', 'proses', 'ditolak'];
if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = '';
}

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(nama_pemohon LIKE :search OR no_tiket LIKE :search)';
    $params['search'] = "%{$search}%";
}
if ($statusFilter !== '') {
    $where[] = 'status = :status';
    $params['status'] = $statusFilter;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// ==== PAGINASI ====
$perPage    = 6;
$page       = max(1, (int) ($_GET['page'] ?? 1));

$countStmt = $koneksi->prepare("SELECT COUNT(*) FROM permohonan {$whereSql}");
$countStmt->execute($params);
$totalData  = (int) $countStmt->fetchColumn();
$totalPage  = max(1, (int) ceil($totalData / $perPage));
$page       = min($page, $totalPage);
$offset     = ($page - 1) * $perPage;

// ==== AMBIL DATA HALAMAN INI ====
$stmt = $koneksi->prepare(
    "SELECT * FROM permohonan {$whereSql}
     ORDER BY tanggal DESC, id DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue('offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$permohonanList = $stmt->fetchAll();

// Helper untuk membangun query string saat pindah halaman (mempertahankan filter aktif)
function buildQuery(array $override = []): string
{
    $current = ['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '', 'page' => $_GET['page'] ?? 1];
    $merged  = array_merge($current, $override);
    return http_build_query(array_filter($merged, fn($v) => $v !== ''));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> - Kecamatan Pajarakan</title>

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

  .filter-pill {
    font-size: 12.5px; font-weight: 600; color: #64748B;
    background: #fff; border: 1px solid #E2E8F0;
    padding: 0.5rem 1rem; border-radius: 999px;
    transition: background-color .15s ease, color .15s ease, border-color .15s ease;
  }
  .filter-pill:hover { border-color: #CBD5E1; color: #334155; }
  .filter-pill.active { background: #2563EB; border-color: #2563EB; color: #fff; }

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
      <div>
        <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pageTitle) ?></h2>
        <p class="text-[13px] text-slate-500"><?= htmlspecialchars($pageSubtitle) ?></p>
      </div>

      <!-- ============ FILTER / SEARCH BAR ============ -->
      <form method="GET" action="permohonan.php" class="card shadow-card p-4">
        <div class="flex flex-col md:flex-row gap-3">

          <!-- Search -->
          <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari pemohon atau ID tiket..."
              class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg
                     focus:outline-none focus:ring-2 focus:ring-accent/30 focus:border-accent placeholder:text-slate-400">
          </div>

          <!-- Dropdown Status -->
          <div class="relative w-full md:w-56">
            <select name="status" class="w-full appearance-none pl-4 pr-9 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg
                           focus:outline-none focus:ring-2 focus:ring-accent/30 focus:border-accent text-slate-700 font-medium">
              <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua Status</option>
              <option value="selesai" <?= $statusFilter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
              <option value="proses" <?= $statusFilter === 'proses' ? 'selected' : '' ?>>Proses</option>
              <option value="ditolak" <?= $statusFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
            </select>
            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          </div>

          <!-- Tombol Filter -->
          <button type="submit" class="flex items-center justify-center gap-2 bg-accent hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 rounded-lg shadow-card shrink-0 transition-colors">
            <i data-lucide="filter" class="w-4 h-4"></i> Terapkan
          </button>

          <?php if ($search !== '' || $statusFilter !== ''): ?>
          <a href="permohonan.php" class="flex items-center justify-center gap-2 text-slate-500 hover:text-slate-700 text-sm font-semibold px-3 py-2.5 rounded-lg shrink-0 transition-colors">
            <i data-lucide="x" class="w-4 h-4"></i> Reset
          </a>
          <?php endif; ?>
        </div>
      </form>

      <!-- ============ TABLE CARD ============ -->
      <div class="card shadow-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200">
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">ID Tiket</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">Nama Pemohon</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">Layanan</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5">Tanggal</th>
                <th class="text-left font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5 w-32">Status</th>
                <th class="text-right font-semibold text-slate-500 text-[12px] uppercase tracking-wide px-5 py-3.5 w-24">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">

              <?php if (empty($permohonanList)): ?>
              <tr>
                <td colspan="6" class="px-5 py-14 text-center">
                  <div class="flex flex-col items-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-slate-50 flex items-center justify-center">
                      <i data-lucide="inbox" class="w-7 h-7 text-slate-300"></i>
                    </div>
                    <p class="text-sm font-semibold text-slate-600">Tidak ada data permohonan yang ditemukan</p>
                  </div>
                </td>
              </tr>
              <?php else: ?>
                <?php foreach ($permohonanList as $row): $badge = badge_status_permohonan($row['status'] ?? ''); ?>
              <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-5 py-4 font-semibold text-slate-800 mono"><?= htmlspecialchars($row['no_tiket'] ?? '-') ?></td>
                <td class="px-5 py-4 text-slate-700"><?= htmlspecialchars($row['nama_pemohon'] ?? '-') ?></td>
                <td class="px-5 py-4 text-slate-500"><?= htmlspecialchars($row['jenis_layanan'] ?? '-') ?></td>
                <td class="px-5 py-4 text-slate-500 mono"><?= format_tanggal_indo($row['tanggal'] ?? '') ?></td>
                <td class="px-5 py-4"><span class="badge <?= $badge['class'] ?>"><span class="badge-dot"></span> <?= $badge['label'] ?></span></td>
                <td class="px-5 py-4 text-right">
                  <a href="detail_permohonan.php?id=<?= $row['id'] ?? '' ?>" class="text-accent hover:text-blue-700 font-semibold text-[13px] inline-flex items-center gap-1">
                    Detail <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                  </a>
                </td>
              </tr>
                <?php endforeach; ?>
              <?php endif; ?>

            </tbody>
          </table>
        </div>

        <!-- Footer tabel -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-3.5 border-t border-slate-100">
          <p class="text-[12px] text-slate-500">
            Menampilkan <?= count($permohonanList) ?> dari <?= format_angka($totalData) ?> permohonan
          </p>
          <div class="flex items-center gap-1.5">
            <a href="?<?= buildQuery(['page' => max(1, $page - 1)]) ?>"
               class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 <?= $page <= 1 ? 'text-slate-300 pointer-events-none' : 'text-slate-600 hover:bg-slate-50' ?>">
              <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <?php for ($p = 1; $p <= $totalPage; $p++): ?>
            <a href="?<?= buildQuery(['page' => $p]) ?>"
               class="w-8 h-8 flex items-center justify-center rounded-lg text-[12px] font-semibold <?= $p === $page ? 'bg-accent text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
              <?= $p ?>
            </a>
            <?php endfor; ?>
            <a href="?<?= buildQuery(['page' => min($totalPage, $page + 1)]) ?>"
               class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 <?= $page >= $totalPage ? 'text-slate-300 pointer-events-none' : 'text-slate-600 hover:bg-slate-50' ?>">
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
          </div>
        </div>
      </div>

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