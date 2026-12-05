<?php
require_once __DIR__ . '/includes/auth.php';

if (pengguna_login()) {
    arahkan_setelah_login();
}

$galat = '';
$terkirim = false;
$email = APP_DEBUG ? 'aisyah@sitas.test' : '';
$tujuanEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($email === '') {
        $galat = 'Email akademik atau NIM/NIP wajib diisi.';
    } else {
        $st = db()->prepare('SELECT id, email FROM users WHERE email = ? OR nim_nidn = ? LIMIT 1');
        $st->execute([$email, $email]);
        $user = $st->fetch();

        if ($user) {
            audit_log((int) $user['id'], 'PEMULIHAN_SANDI', 'Permintaan tautan pemulihan kata sandi untuk ' . $user['email']);
            $tujuanEmail = (string) $user['email'];
        } else {
            $tujuanEmail = $email;
        }
        $terkirim = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(APP_NAME) ?> — Pemulihan Kata Sandi</title>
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
    <!-- Panel Kiri: Informasi Pemulihan Akun -->
    <section class="login-info-pane">
      <div style="display:flex; flex-direction:column; gap:20px;">
        <span class="login-info-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">verified_user</span>
          <span>Keamanan Akun Akademik</span>
        </span>

        <div class="login-info-body">
          <h2>Pulihkan akses akun akademik Anda dengan aman.</h2>
          <p>
            Kami akan mengirimkan tautan pengaturan ulang kata sandi ke email institusi yang terdaftar pada sistem <?= e(APP_NAME) ?>.
          </p>
          <p>
            Anda juga dapat memasukkan NIM atau NIP untuk mencocokkan alamat email resmi yang terhubung dengan akun Anda.
          </p>
        </div>
      </div>

      <div class="login-quote-card">
        <p style="font-style:italic;">
          <span style="color:var(--primary); font-weight:700;">&ldquo;</span>
          Lindungi kredensial akun akademik Anda dan jangan bagikan tautan verifikasi kepada pihak lain.
        </p>
        <strong>Semester Aktif <?= date('Y') ?>/<?= date('Y') + 1 ?> · SSO Kampus Terintegrasi</strong>
      </div>
    </section>

    <!-- Panel Kanan: Kartu Pemulihan Kata Sandi -->
    <section class="login-form-pane">
      <div style="display:flex; justify-content:flex-start;">
        <a href="<?= e(url('login.php')) ?>" class="auth-back-link" style="margin-bottom:0;">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">arrow_back</span>
          <span>Kembali ke halaman masuk</span>
        </a>
      </div>

      <header class="login-form-header">
        <div class="login-brand-emblem">S</div>
        <span class="login-module-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">lock_reset</span>
          <span>Pemulihan Kata Sandi</span>
        </span>
        <h1>Lupa Kata Sandi</h1>
        <p>Masukkan email akademik atau NIM/NIP Anda untuk menerima tautan verifikasi.</p>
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
      <?php endif; ?>

      <form id="reset-form" method="post" novalidate style="display:flex; flex-direction:column; gap:14px;">
        <?= csrf_field() ?>
        <div>
          <label for="reset-email" style="margin-top:0;">Email Akademik atau NIM / NIP</label>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">mail</span>
            <input id="reset-email" name="email" type="text" class="login-input" value="<?= e($email) ?>" placeholder="nama@sitas.test atau NIM/NIP" autocomplete="email" style="padding-right:16px;" required>
          </div>
        </div>

        <button id="send-reset-btn" type="submit" class="btn btn-utama btn-penuh login-btn-rounded" style="margin-top:4px; padding:12px 20px;">
          <span class="material-symbols-outlined" aria-hidden="true">send</span>
          <span>Kirim Tautan Pemulihan</span>
        </button>
      </form>

      <?php if ($terkirim): ?>
        <div id="reset-status" class="alert alert-sukses">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px; flex-shrink:0;">check_circle</span>
          <div>
            <strong style="display:block; font-size:13px; margin-bottom:2px;">Tautan Pemulihan Terkirim</strong>
            <span style="font-size:13px;">Periksa kotak masuk <?= e($tujuanEmail ?: 'email Anda') ?> dalam 5 menit ke depan.</span>
          </div>
        </div>
      <?php else: ?>
        <div id="reset-status" class="alert alert-info">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px; flex-shrink:0;">info</span>
          <div>
            <strong style="display:block; font-size:13px; margin-bottom:2px;">Catatan Akun SSO Universitas</strong>
            <span style="font-size:13px;">
              Jika Anda masuk menggunakan SSO Universitas, penggantian kata sandi dilakukan melalui portal identitas kampus.
            </span>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
