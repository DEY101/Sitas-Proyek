<?php
// Halaman "Masuk sebagai" (FR-02): untuk akun dengan lebih dari satu peran.
require_once __DIR__ . '/includes/auth.php';
wajib_login();

$punyaPeran = daftar_peran();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pilihan = $_POST['peran'] ?? '';

    if (in_array($pilihan, $punyaPeran, true)) {
        $_SESSION['peran_aktif'] = $pilihan;
        audit_log(pengguna_login()['id'], 'GANTI_PERAN', 'Masuk sebagai ' . NAMA_PERAN[$pilihan]);
        redirect(url_beranda_peran($pilihan));
    }
    flash('galat', 'Peran tidak valid.');
    redirect('pilih-peran.php');
}
<<<<<<< HEAD

$ikonPeran = [
    'mahasiswa' => ['school', 'Kelola judul, logbook bimbingan, unggah bab, dan jadwal sidang.'],
    'dosen'     => ['supervisor_account', 'Validasi logbook, tinjau draf bab, dan nilai sidang mahasiswa.'],
    'admin'     => ['admin_panel_settings', 'Verifikasi judul, kelengkapan berkas, jadwal penguji, dan surat SK.'],
];
=======
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pilih Peran | <?= e(APP_NAME) ?></title>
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
    <section class="auth-brand-panel">
      <header class="auth-brand-top">
        <div class="auth-brand-logo">S</div>
        <div>
          <strong><?= e(APP_NAME) ?></strong>
          <small><?= e(APP_FULL_NAME) ?></small>
        </div>
      </header>

      <div class="auth-hero">
        <h1>Halo, <?= e(pengguna_login()['nama']) ?>.</h1>
        <p>
          Akun Anda memiliki akses multi-peran. Pilih ruang kerja peran yang ingin digunakan pada sesi kali ini.
        </p>
      </div>

      <footer class="auth-brand-footer">
        <span><?= e(pengguna_login()['email']) ?></span>
        <span class="mono">Akses Multi-Peran</span>
      </footer>
    </section>

    <section class="auth-form-panel">
      <button type="button" class="icon-btn-circle auth-theme-toggle" data-toggle-theme aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">dark_mode</span>
      </button>
      <div class="auth-card">
        <header class="auth-card-header">
          <h2>Masuk sebagai</h2>
          <p>Pilih salah satu peran di bawah untuk melanjutkan ke dashboard.</p>
        </header>

        <?php foreach (ambil_flash() as $f): ?>
          <div class="alert alert-<?= e($f['tipe']) ?>"><?= e($f['pesan']) ?></div>
        <?php endforeach; ?>

        <form method="post" class="daftar-peran">
          <?= csrf_field() ?>
          <?php foreach ($punyaPeran as $p):
              [$ikon, $ket] = $ikonPeran[$p] ?? ['person', 'Masuk ke ruang kerja peran ini.'];
          ?>
            <button type="submit" name="peran" value="<?= e($p) ?>" class="btn-peran-card">
              <span style="display:flex; align-items:center; gap:14px;">
                <span style="width:42px; height:42px; border-radius:9999px; background:var(--primary-fixed); color:var(--primary); display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                  <span class="material-symbols-outlined" aria-hidden="true"><?= e($ikon) ?></span>
                </span>
                <span>
                  <strong style="display:block; font-size:15px; color:var(--on-surface);"><?= e(NAMA_PERAN[$p]) ?></strong>
                  <small style="display:block; font-size:12.5px; color:var(--on-surface-variant); margin-top:2px;"><?= e($ket) ?></small>
                </span>
              </span>
              <span class="material-symbols-outlined" aria-hidden="true" style="color:var(--on-surface-variant);">arrow_forward</span>
            </button>
          <?php endforeach; ?>
        </form>

        <form method="post" action="<?= e(url('logout.php')) ?>" style="text-align:center;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-garis btn-sm">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">logout</span>
            <span>Keluar dari akun</span>
          </button>
        </form>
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
      <div><strong><?= e(APP_NAME) ?></strong><small>Halo, <?= e(pengguna_login()['nama']) ?></small></div>
    </div>

    <h2>Masuk sebagai</h2>
    <p class="redup">Akun Anda memiliki lebih dari satu peran. Pilih peran yang ingin dipakai sekarang.</p>

    <?php foreach (ambil_flash() as $f): ?>
      <div class="alert alert-<?= e($f['tipe']) ?>"><?= e($f['pesan']) ?></div>
    <?php endforeach; ?>

    <form method="post" class="daftar-peran">
      <?= csrf_field() ?>
      <?php foreach ($punyaPeran as $p): ?>
        <button type="submit" name="peran" value="<?= e($p) ?>" class="btn btn-garis btn-penuh btn-peran">
          <?= e(NAMA_PERAN[$p]) ?>
        </button>
      <?php endforeach; ?>
    </form>
  </div>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
</body>
</html>
