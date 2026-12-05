<?php
require_once __DIR__ . '/includes/auth.php';

if (pengguna_login()) {
    arahkan_setelah_login();
}

$galat = '';
$infoKeluar = isset($_GET['keluar']) && $_GET['keluar'] === '1' ? 'Anda telah berhasil keluar dari sistem.' : '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {                       // FR-01: isian kosong
        $galat = 'Email atau NIM/NIP dan kata sandi wajib diisi.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ? OR nim_nidn = ? LIMIT 1');
        $st->execute([$email, $email]);
        $user = $st->fetch();

        if (!$user) {                                              // FR-01: akun tidak ditemukan
            $galat = 'Akun tidak ditemukan.';
        } elseif (!$user['aktif']) {
            $galat = 'Akun Anda dinonaktifkan. Hubungi Admin.';
        } elseif (!password_verify($password, $user['password_hash'])) {   // FR-01: kredensial salah
            $galat = 'Kredensial atau kata sandi salah.';
        } else {
            $st = db()->prepare("SELECT role FROM user_roles WHERE user_id = ?
                                 ORDER BY FIELD(role, 'mahasiswa', 'dosen', 'admin')");
            $st->execute([$user['id']]);
            $peran = $st->fetchAll(PDO::FETCH_COLUMN);

            if (!$peran) {
                $galat = 'Akun belum memiliki peran. Hubungi Admin.';
            } else {
                proses_login($user, $peran);
                audit_log((int) $user['id'], 'LOGIN', 'Masuk ke sistem');
                arahkan_setelah_login();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | <?= e(APP_NAME) ?></title>
  <script>
    (function () {
      try {
        var t = localStorage.getItem('sitas-theme');
        if (t === 'light' || t === 'dark') document.documentElement.setAttribute('data-theme', t);
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="login-backdrop">
  <button type="button" class="icon-btn-circle login-theme-float" data-toggle-theme aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">dark_mode</span>
  </button>

  <main class="login-modal-card">
    <!-- Panel Kiri: Informasi & Pengumuman Akademik -->
    <section class="login-info-pane">
      <div style="display:flex; flex-direction:column; gap:20px;">
        <span class="login-info-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">campaign</span>
          <span>Pengumuman Akademik SITAS</span>
        </span>

        <div class="login-info-body">
          <h2>Alur Tugas Akhir Terpadu!</h2>
          <p>
            Kepada seluruh mahasiswa tingkat akhir, dosen pembimbing, dan penguji, gunakan <?= e(APP_NAME) ?> untuk pengajuan judul, pencatatan logbook bimbingan (minimal <?= MIN_BIMBINGAN ?> sesi tervalidasi), serta verifikasi berkas sidang.
          </p>
          <p>
            Pastikan setiap tahapan bimbingan dan unggahan dokumen Bab 1–5 tercatat secara berkala sebelum mendaftar sidang proposal maupun sidang akhir.
          </p>
        </div>
      </div>

      <div class="login-quote-card">
        <p style="font-style:italic;">
          <span style="color:var(--primary); font-weight:700;">&ldquo;</span>
          Transparansi bimbingan untuk kelulusan tepat waktu.
        </p>
        <strong><?= e(APP_FULL_NAME) ?> · Semester <?= date('Y') ?>/<?= date('Y') + 1 ?></strong>
      </div>
    </section>

    <!-- Panel Kanan: Form Autentikasi -->
    <section class="login-form-pane">
      <header class="login-form-header">
        <div class="login-brand-emblem">S</div>
        <span class="login-module-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">school</span>
          <span><?= e(APP_NAME) ?> · Tugas Akhir</span>
        </span>
        <h1>Selamat Datang</h1>
        <p>Silakan masuk menggunakan akun SITAS Anda (Email atau NIM/NIP)</p>
      </header>

      <?php if ($galat): ?>
        <div class="alert alert-galat login-dismiss-alert" role="alert">
          <span style="display:flex; align-items:center; gap:8px;">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">error</span>
            <span><?= e($galat) ?></span>
          </span>
          <button type="button" class="login-dismiss-close" aria-label="Tutup pesan" onclick="this.parentElement.remove()">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">close</span>
          </button>
        </div>
      <?php elseif ($infoKeluar): ?>
        <div class="alert alert-info login-dismiss-alert" role="status">
          <span style="display:flex; align-items:center; gap:8px;">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">info</span>
            <span><?= e($infoKeluar) ?></span>
          </span>
          <button type="button" class="login-dismiss-close" aria-label="Tutup pesan" onclick="this.parentElement.remove()">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">close</span>
          </button>
        </div>
      <?php endif; ?>

      <?php if (APP_DEBUG): ?>
        <div role="tablist" aria-label="Peran Demo Cepat" class="role-switcher">
          <button type="button" role="tab" aria-selected="true" data-email="257411001" class="role-tab aktif">Mahasiswa</button>
          <button type="button" role="tab" aria-selected="false" data-email="198501012010" class="role-tab">Dosen</button>
          <button type="button" role="tab" aria-selected="false" data-email="admin@sitas.test" class="role-tab">Admin</button>
        </div>
      <?php endif; ?>

      <form method="post" novalidate style="display:flex; flex-direction:column; gap:14px;">
        <?= csrf_field() ?>
        <div>
          <label for="email" style="margin-top:0;">Email atau NIM / NIP</label>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">person</span>
            <input type="text" id="email" name="email" class="login-input" value="<?= e($email !== '' ? $email : (APP_DEBUG ? '257411001' : '')) ?>" autocomplete="username" autofocus placeholder="Contoh: 257411001 atau nama@sitas.test" style="padding-right:16px;">
          </div>
        </div>

        <div>
          <div class="auth-label-row">
            <label for="password">Kata Sandi</label>
            <a href="<?= e(url('lupa-sandi.php')) ?>" class="auth-forgot-link">Lupa kata sandi?</a>
          </div>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">key</span>
            <input type="password" id="password" name="password" class="login-input" autocomplete="current-password" placeholder="Masukkan kata sandi">
            <button type="button" id="togglePw" class="toggle-pw-btn" aria-label="Tampilkan kata sandi">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">visibility</span>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-utama btn-penuh login-btn-rounded" style="margin-top:4px; padding:12px 20px;">
          <span class="material-symbols-outlined" aria-hidden="true">login</span>
          <span>Masuk ke Sistem</span>
        </button>

        <a href="<?= e(url('lupa-sandi.php')) ?>" class="btn btn-garis btn-penuh login-btn-rounded" style="padding:11px 20px; justify-content:space-between;">
          <span style="display:inline-flex; align-items:center; gap:8px;">
            <span class="material-symbols-outlined" aria-hidden="true" style="color:var(--primary); font-size:18px;">lock_reset</span>
            <span>Pemulihan Kata Sandi &amp; Bantuan Akun</span>
          </span>
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px; color:var(--outline);">open_in_new</span>
        </a>
      </form>

      <?php if (APP_DEBUG): ?>
        <p class="redup" style="font-size:12px; text-align:center;">
          Sandi akun demo: <code>sitas123</code> · Multi-peran: <code>kaprodi@sitas.test</code>
        </p>
      <?php endif; ?>
    </section>
  </main>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
