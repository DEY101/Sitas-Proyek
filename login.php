<?php
require_once __DIR__ . '/includes/auth.php';

if (pengguna_login()) {
    arahkan_setelah_login();
}

$galat = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {                       // FR-01: isian kosong
        $galat = 'Email dan kata sandi wajib diisi.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $user = $st->fetch();

        if (!$user) {                                              // FR-01: akun tidak ditemukan
            $galat = 'Akun tidak ditemukan.';
        } elseif (!$user['aktif']) {
            $galat = 'Akun Anda dinonaktifkan. Hubungi Admin.';
        } elseif (!password_verify($password, $user['password_hash'])) {   // FR-01: kredensial salah
            $galat = 'Email atau kata sandi salah.';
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
<<<<<<< HEAD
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
<body class="halaman-tamu">
  <main class="auth-split">
    <!-- Panel Kiri: Konteks Akademik Obsidian -->
    <section class="auth-brand-panel">
      <header class="auth-brand-top">
        <div class="auth-brand-logo">S</div>
        <div>
          <strong><?= e(APP_NAME) ?></strong>
          <small><?= e(APP_FULL_NAME) ?></small>
        </div>
      </header>

      <div class="auth-hero">
        <h1>Satu ruang terpadu untuk bimbingan hingga sidang akhir.</h1>
        <p>
          Kelola pengajuan judul, logbook bimbingan, verifikasi naskah, dan penerbitan SK yudisium dengan alur yang transparan bagi mahasiswa, dosen, dan program studi.
        </p>
      </div>

      <footer class="auth-brand-footer">
        <span>Semester Aktif <?= date('Y') ?>/<?= date('Y') + 1 ?></span>
        <span class="mono">SSO Kampus Terintegrasi</span>
      </footer>
    </section>

    <!-- Panel Kanan: Kartu Autentikasi -->
    <section class="auth-form-panel">
      <button type="button" class="icon-btn-circle auth-theme-toggle" data-toggle-theme aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">dark_mode</span>
      </button>
      <div class="auth-card">
        <header class="auth-card-header">
          <h2>Masuk ke <?= e(APP_NAME) ?></h2>
          <p>Gunakan akun terdaftar atau pilih peran demo untuk meninjau alur kerja.</p>
        </header>

        <?php if (APP_DEBUG): ?>
          <div>
            <span style="display:block; margin-bottom:8px; font-family:'Inter',sans-serif; font-size:12px; font-weight:600; color:var(--on-surface-variant);">Pilih Peran Demo Cepat</span>
            <div role="tablist" aria-label="Peran SITAS" class="role-switcher">
              <button type="button" role="tab" aria-selected="true" data-email="aisyah@sitas.test" class="role-tab aktif">Mahasiswa</button>
              <button type="button" role="tab" aria-selected="false" data-email="siti@sitas.test" class="role-tab">Dosen</button>
              <button type="button" role="tab" aria-selected="false" data-email="admin@sitas.test" class="role-tab">Admin / Prodi</button>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($galat): ?>
          <div class="alert alert-galat">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px">error</span>
            <span><?= e($galat) ?></span>
          </div>
        <?php endif; ?>

        <form method="post" novalidate style="display:flex; flex-direction:column; gap:14px;">
          <?= csrf_field() ?>
          <div>
            <label for="email" style="margin-top:0;">Email Akademik</label>
            <div class="input-icon-wrap">
              <span class="material-symbols-outlined leading-icon" aria-hidden="true">mail</span>
              <input type="email" id="email" name="email" value="<?= e($email !== '' ? $email : (APP_DEBUG ? 'aisyah@sitas.test' : '')) ?>" autocomplete="username" autofocus placeholder="nama@sitas.test">
            </div>
          </div>

          <div>
            <label for="password" style="margin-top:0;">Kata Sandi</label>
            <div class="input-icon-wrap">
              <span class="material-symbols-outlined leading-icon" aria-hidden="true">lock</span>
              <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi">
              <button type="button" id="togglePw" class="toggle-pw-btn" aria-label="Tampilkan kata sandi">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">visibility</span>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-utama btn-penuh" style="margin-top:6px; padding:12px 20px;">
            <span class="material-symbols-outlined" aria-hidden="true">login</span>
            <span>Masuk ke Ruang Kerja</span>
          </button>
        </form>

        <?php if (APP_DEBUG): ?>
          <div class="demo-akun">
            <strong>Akun demo</strong> (kata sandi semua: <code>sitas123</code>)
            <ul>
              <li>Mahasiswa: <code>aisyah@sitas.test</code></li>
              <li>Dosen: <code>siti@sitas.test</code></li>
              <li>Admin: <code>admin@sitas.test</code></li>
              <li>Dosen + Admin (Multi-peran): <code>kaprodi@sitas.test</code></li>
            </ul>
          </div>
        <?php endif; ?>

        <p class="redup" style="font-size:12.5px; text-align:center;">
          Multi-peran (seperti Kaprodi &amp; Dosen) akan diarahkan ke pemilih peran setelah autentikasi.
        </p>
      </div>
    </section>
  </main>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
=======
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="halaman-tamu">
  <div class="kotak-tamu">
    <div class="brand brand-besar">
      <span class="brand-logo">S</span>
      <div><strong><?= e(APP_NAME) ?></strong><small><?= e(APP_FULL_NAME) ?></small></div>
    </div>

    <h2>Masuk ke akun</h2>

    <?php if ($galat): ?>
      <div class="alert alert-galat"><?= e($galat) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" autofocus>

      <label for="password">Kata sandi</label>
      <input type="password" id="password" name="password" autocomplete="current-password">

      <button type="submit" class="btn btn-utama btn-penuh">Masuk</button>
    </form>

    <?php if (APP_DEBUG): ?>
      <div class="demo-akun">
        <strong>Akun demo</strong> (kata sandi semua: <code>sitas123</code>)
        <ul>
          <li>Mahasiswa: <code>aisyah@sitas.test</code></li>
          <li>Dosen: <code>siti@sitas.test</code></li>
          <li>Admin: <code>admin@sitas.test</code></li>
          <li>Dosen + Admin: <code>kaprodi@sitas.test</code></li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
</body>
</html>
