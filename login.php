<?php
/**
 * login.php
 * -----------------------------------------------------------------
 * Memproses form login: validasi username & password ke tabel
 * `users` (password di-hash dengan bcrypt via password_hash()),
 * lalu menyimpan data user ke session bila berhasil.
 * -----------------------------------------------------------------
 */

session_start();

// Jika sudah login, tidak perlu ke halaman login lagi
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/koneksi.php';

$error   = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $password      = $_POST['password'] ?? '';

    if ($usernameInput === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare(
            'SELECT id, username, password, nama_lengkap, role
             FROM users
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute(['username' => $usernameInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Login berhasil - simpan data user ke session
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role']         = $user['role'];

            // "Ingat Saya" - perpanjang umur session cookie jadi 30 hari
            if (!empty($_POST['remember'])) {
                setcookie(session_name(), session_id(), time() + (30 * 24 * 60 * 60), '/');
            }

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Dashboard Pelayanan Kecamatan Pajarakan</title>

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
          navy: '#0F172A',
          navyhover: '#1E293B',
          accent: '#2563EB',
        },
        boxShadow: {
          card: '0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 1px 3px 0 rgba(15, 23, 42, 0.06)',
          loginCard: '0 25px 50px -12px rgba(0, 0, 0, 0.35)',
        }
      }
    }
  }
</script>

<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; }
  .mono { font-family: 'JetBrains Mono', monospace; }

  .auth-bg {
    background-color: #0F172A;
    background-image:
      radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.25), transparent 40%),
      radial-gradient(circle at 85% 85%, rgba(37, 99, 235, 0.18), transparent 45%),
      radial-gradient(circle at 85% 15%, rgba(255, 255, 255, 0.04), transparent 35%);
  }

  .grid-pattern {
    background-image: linear-gradient(rgba(255,255,255,0.035) 1px, transparent 1px),
                       linear-gradient(90deg, rgba(255,255,255,0.035) 1px, transparent 1px);
    background-size: 44px 44px;
  }

  .input-field {
    width: 100%; padding: 0.75rem 1rem 0.75rem 2.75rem;
    font-size: 0.875rem; background: #F8FAFC; border: 1px solid #E2E8F0;
    border-radius: 0.625rem; color: #0F172A; transition: border-color .15s ease, box-shadow .15s ease;
  }
  .input-field:focus {
    outline: none; border-color: #2563EB; background: #fff;
    box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.12);
  }
  .input-field::placeholder { color: #94A3B8; }

  .icon-slot {
    position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%);
    color: #94A3B8; pointer-events: none; transition: color .15s ease;
  }
  .input-field:focus ~ .icon-slot,
  .input-wrap:focus-within .icon-slot { color: #2563EB; }

  input[type="checkbox"].chk {
    appearance: none; width: 1.05rem; height: 1.05rem; border-radius: 0.35rem;
    border: 1.5px solid #CBD5E1; background: #fff; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    transition: background-color .15s ease, border-color .15s ease;
  }
  input[type="checkbox"].chk:checked {
    background-color: #2563EB; border-color: #2563EB;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'%3E%3C/polyline%3E%3C/svg%3E");
    background-size: 0.7rem; background-repeat: no-repeat; background-position: center;
  }

  #togglePassword { color: #94A3B8; transition: color .15s ease; }
  #togglePassword:hover { color: #475569; }
</style>
</head>

<body class="auth-bg grid-pattern min-h-screen flex items-center justify-center px-4 py-10 antialiased">

<div class="w-full max-w-sm">

  <!-- ============ LOGIN CARD ============ -->
  <div class="bg-white rounded-2xl shadow-loginCard p-7 sm:p-8">

    <!-- Header: Logo + Judul -->
    <div class="flex flex-col items-center text-center mb-7">
      <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg shadow-blue-900/30 mb-4">
        <i data-lucide="landmark" class="w-8 h-8 text-white"></i>
      </div>
      <h1 class="text-lg font-extrabold text-slate-900 leading-snug">Dashboard Pelayanan Publik</h1>
      <p class="text-[13px] font-medium text-slate-500 mt-0.5">Kecamatan Pajarakan</p>
    </div>

    <?php if ($error): ?>
    <!-- ============ PESAN ERROR ============ -->
    <div class="flex items-start gap-2.5 bg-red-50 border border-red-100 text-status-ditolak text-[13px] font-medium rounded-lg px-3.5 py-3 mb-5">
      <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <!-- ============ FORM LOGIN ============ -->
    <form action="login.php" method="POST" class="space-y-4">

      <!-- Username / NIP -->
      <div>
        <label for="username" class="block text-[13px] font-semibold text-slate-700 mb-1.5">Username / NIP</label>
        <div class="input-wrap relative">
          <input type="text" id="username" name="username" required
            value="<?= htmlspecialchars($usernameInput) ?>"
            placeholder="Masukkan username atau NIP"
            class="input-field">
          <span class="icon-slot">
            <i data-lucide="user" class="w-4 h-4"></i>
          </span>
        </div>
      </div>

      <!-- Password -->
      <div>
        <label for="password" class="block text-[13px] font-semibold text-slate-700 mb-1.5">Password</label>
        <div class="input-wrap relative">
          <input type="password" id="password" name="password" required
            placeholder="Masukkan password"
            class="input-field pr-11">
          <span class="icon-slot">
            <i data-lucide="lock" class="w-4 h-4"></i>
          </span>
          <button type="button" id="togglePassword" aria-label="Tampilkan password"
            class="absolute right-3.5 top-1/2 -translate-y-1/2">
            <i data-lucide="eye" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <!-- Ingat Saya + Lupa Password -->
      <div class="flex items-center justify-between pt-1">
        <label class="flex items-center gap-2 cursor-pointer select-none">
          <input type="checkbox" name="remember" class="chk">
          <span class="text-[13px] font-medium text-slate-600">Ingat Saya</span>
        </label>
        <a href="#" class="text-[13px] font-semibold text-accent hover:text-blue-700 transition-colors">
          Lupa Password?
        </a>
      </div>

      <!-- Tombol Masuk -->
      <button type="submit"
        class="w-full flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 active:bg-blue-800
               text-white text-sm font-bold py-3 rounded-lg shadow-card transition-colors mt-2">
        <i data-lucide="log-in" class="w-4 h-4"></i> Masuk ke Dashboard
      </button>

    </form>

    <!-- Kredensial sampel untuk uji coba (hapus di production) -->
    <div class="mt-6 pt-5 border-t border-slate-100 text-center">
      <p class="text-[11px] text-slate-400">Akun uji coba: <span class="mono font-semibold text-slate-500">admin</span> / <span class="mono font-semibold text-slate-500">admin123</span></p>
    </div>
  </div>

  <!-- ============ FOOTER ============ -->
  <p class="text-center text-[12px] text-slate-400 font-medium mt-6">
    &copy; 2026 Pemerintah Kabupaten Probolinggo
  </p>

</div>

<script>
  lucide.createIcons();

  // Toggle show/hide password
  const pwInput = document.getElementById('password');
  const pwToggle = document.getElementById('togglePassword');

  pwToggle.addEventListener('click', () => {
    const isHidden = pwInput.type === 'password';
    pwInput.type = isHidden ? 'text' : 'password';
    pwToggle.innerHTML = isHidden
      ? '<i data-lucide="eye-off" class="w-4 h-4"></i>'
      : '<i data-lucide="eye" class="w-4 h-4"></i>';
    lucide.createIcons();
  });
</script>

</body>
</html>