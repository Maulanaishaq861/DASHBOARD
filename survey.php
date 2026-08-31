<?php
/**
 * survey.php
 * Halaman dilindungi login - lihat components/auth_check.php
 * Skor IKM & ulasan diambil langsung dari tabel `survey` di database.
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/components/helpers.php';

$pageTitle    = 'Survey Kepuasan Masyarakat';
$pageSubtitle = 'Hasil IKM dan survei layanan';

// ==== SKOR IKM UTAMA (rata-rata seluruh responden) ====
$ringkasan = $koneksi->query(
    "SELECT AVG(nilai_ikm) AS rata_rata, COUNT(*) AS total_responden,
            MAX(tanggal) AS periode_terakhir
     FROM survey"
)->fetch();

$rataRata      = (float) ($ringkasan['rata_rata'] ?? 0);
$totalResponden = (int) ($ringkasan['total_responden'] ?? 0);
$kategori      = kategori_ikm($rataRata);

// ==== ULASAN TERBARU (6 terakhir) ====
$stmtUlasan = $koneksi->query(
    "SELECT * FROM survey ORDER BY tanggal DESC, id DESC LIMIT 6"
);
$ulasanList = $stmtUlasan->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Survey Kepuasan Masyarakat - Kecamatan Pajarakan</title>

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
      <div>
        <h2 class="text-lg font-bold text-slate-900">Survey Kepuasan Masyarakat (IKM)</h2>
        <p class="text-[13px] text-slate-500">Hasil pengukuran kepuasan warga terhadap layanan Kecamatan Pajarakan</p>
      </div>

      <!-- ============ HERO CARD: SKOR UTAMA IKM ============ -->
      <div class="card shadow-card overflow-hidden">
        <div class="bg-navy p-6 lg:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
          <div>
            <p class="text-slate-400 text-[12px] font-semibold uppercase tracking-wide">Skor Indeks Kepuasan Masyarakat</p>
            <div class="flex items-baseline gap-2.5 mt-2">
              <p class="text-4xl lg:text-5xl font-extrabold text-white mono"><?= format_desimal($rataRata) ?></p>
              <span class="inline-flex items-center gap-1.5 text-[13px] font-bold text-status-selesai bg-green-500/15 px-3 py-1 rounded-full">
                <i data-lucide="badge-check" class="w-3.5 h-3.5"></i> Kategori <?= $kategori['huruf'] ?> &mdash; <?= $kategori['label'] ?>
              </span>
            </div>
            <p class="text-slate-400 text-[12px] mt-3">
              Berdasarkan <?= format_angka($totalResponden) ?> responden
              <?php if ($ringkasan['periode_terakhir']): ?>
                &mdash; Data terakhir <?= format_tanggal_indo($ringkasan['periode_terakhir']) ?>
              <?php endif; ?>
            </p>
          </div>
          <div class="w-16 h-16 rounded-2xl bg-white/10 flex items-center justify-center shrink-0">
            <i data-lucide="smile" class="w-8 h-8 text-blue-400"></i>
          </div>
        </div>
      </div>

      <!-- ============ BREAKDOWN NILAI MUTU LAYANAN ============ -->
      <!--
        Catatan: tabel `survey` hanya menyimpan 1 nilai IKM keseluruhan per
        responden (kolom nilai_ikm), belum ada kolom terpisah per unsur
        (kecepatan/kemudahan/dst). Kalau nanti ingin dinamis penuh, tabel
        `survey` perlu ditambah kolom seperti nilai_kecepatan, nilai_kemudahan,
        dst, lalu bagian ini tinggal diganti jadi AVG() per kolom.
      -->
      <div class="card shadow-card p-5 lg:p-6">
        <h3 class="font-bold text-slate-900 text-sm lg:text-base">Rincian Nilai per Unsur Layanan</h3>
        <p class="text-[12px] text-slate-500 mb-5">Skor tiap unsur berdasarkan Permenpan RB No. 14 Tahun 2017</p>

        <?php
          $unsurLayanan = [
              ['icon' => 'zap',                  'label' => 'Kecepatan Pelayanan'],
              ['icon' => 'mouse-pointer-click',   'label' => 'Kemudahan Prosedur'],
              ['icon' => 'shield-check',          'label' => 'Kedisiplinan Petugas'],
              ['icon' => 'building',              'label' => 'Fasilitas & Sarana'],
          ];
        ?>
        <div class="space-y-5">
          <?php foreach ($unsurLayanan as $unsur): ?>
          <div>
            <div class="flex items-center justify-between mb-1.5">
              <span class="flex items-center gap-2 text-[13px] font-semibold text-slate-700">
                <i data-lucide="<?= $unsur['icon'] ?>" class="w-4 h-4 text-accent"></i> <?= htmlspecialchars($unsur['label']) ?>
              </span>
              <span class="text-[13px] font-bold text-slate-800 mono">-</span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-accent rounded-full" style="width:0%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="text-[11px] text-slate-400 mt-4">Data per unsur belum tersedia. Tambahkan kolom penilaian per unsur pada tabel survey untuk mengaktifkan rincian ini.</p>
      </div>

      <!-- ============ ULASAN & SARAN TERBARU ============ -->
      <div class="card shadow-card p-5 lg:p-6">
        <h3 class="font-bold text-slate-900 text-sm lg:text-base">Ulasan &amp; Saran Terbaru dari Warga</h3>
        <p class="text-[12px] text-slate-500 mb-5"><?= count($ulasanList) ?> ulasan terbaru dari survei kepuasan</p>

        <div class="divide-y divide-slate-100">

          <?php if (empty($ulasanList)): ?>
          <div class="py-10 text-center">
            <p class="text-sm font-semibold text-slate-500">Belum ada data ulasan survey.</p>
          </div>
          <?php else: ?>
            <?php foreach ($ulasanList as $ulasan): ?>
          <div class="py-4 first:pt-0 last:pb-0">
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-accent to-blue-700 flex items-center justify-center text-white text-xs font-bold shrink-0"><?= inisial_nama($ulasan['nama_responden']) ?></div>
                <div>
                  <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($ulasan['nama_responden']) ?></p>
                  <p class="text-[11px] text-slate-400 mono"><?= format_tanggal_indo($ulasan['tanggal']) ?></p>
                </div>
              </div>
              <div class="flex items-center gap-0.5 shrink-0"><?= render_bintang((float) $ulasan['nilai_ikm']) ?></div>
            </div>
            <?php if (!empty($ulasan['ulasan'])): ?>
            <p class="text-[13px] text-slate-600 mt-2.5 ml-12"><?= htmlspecialchars($ulasan['ulasan']) ?></p>
            <?php endif; ?>
          </div>
            <?php endforeach; ?>
          <?php endif; ?>

        </div>
      </div>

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
</script>

</body>
</html>