<?php
/**
 * tambah_layanan.php
 * Halaman penambahan data jenis layanan baru
 */
require_once __DIR__ . '/components/auth_check.php';
require_once __DIR__ . '/koneksi.php';

$pageTitle    = 'Tambah Jenis Layanan';
$pageSubtitle = 'Buat dan publikasikan layanan publik baru';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_layanan = trim($_POST['nama_layanan'] ?? '');
    $syarat       = trim($_POST['syarat'] ?? '');
    $status       = $_POST['status'] ?? 'aktif';

    if (empty($nama_layanan) || empty($syarat)) {
        $error = 'Nama layanan dan persyaratan wajib diisi.';
    } else {
        try {
            $stmt = $koneksi->prepare("INSERT INTO layanan (nama_layanan, syarat, status) VALUES (:nama, :syarat, :status)");
            $stmt->execute([
                'nama'   => $nama_layanan,
                'syarat' => $syarat,
                'status' => $status
            ]);
            $success = 'Layanan baru berhasil ditambahkan!';
        } catch (PDOException $e) {
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Layanan - Kecamatan Pajarakan</title>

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
          accent: '#2563EB',
        },
        boxShadow: {
          card: '0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 1px 3px 0 rgba(15, 23, 42, 0.06)',
        }
      }
    }
  }
</script>

<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; }
  .card { background: #fff; border: 1px solid #EEF2F7; border-radius: 0.875rem; }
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

      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pageTitle) ?></h2>
          <p class="text-[13px] text-slate-500"><?= htmlspecialchars($pageSubtitle) ?></p>
        </div>
        <a href="layanan.php" class="flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900 transition-colors">
          <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
      </div>

      <?php if ($error): ?>
      <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i> <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div class="p-4 bg-green-50 border border-green-200 text-green-700 text-sm rounded-lg flex items-center gap-2">
        <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i> <?= htmlspecialchars($success) ?>
      </div>
      <?php endif; ?>

      <div class="card p-6 shadow-card max-w-2xl">
        <form action="" method="POST" class="space-y-4">
          <div>
            <label for="nama_layanan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Nama Layanan</label>
            <input type="text" id="nama_layanan" name="nama_layanan" required placeholder="Contoh: Surat Keterangan Usaha" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-accent focus:bg-white transition-all">
          </div>

          <div>
            <label for="syarat" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Persyaratan Dokumen</label>
            <textarea id="syarat" name="syarat" rows="3" required placeholder="Contoh: KTP, KK, Surat Pengantar RT/RW" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-accent focus:bg-white transition-all"></textarea>
          </div>

          <div>
            <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status Layanan</label>
            <select id="status" name="status" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-accent focus:bg-white transition-all">
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
          </div>

          <div class="pt-4 flex items-center justify-end gap-3">
            <a href="layanan.php" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Batal</a>
            <button type="submit" class="px-5 py-2.5 text-sm font-semibold bg-accent hover:bg-blue-700 text-white rounded-lg shadow-card transition-colors">Simpan Layanan</button>
          </div>
        </form>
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
</script>

</body>
</html>