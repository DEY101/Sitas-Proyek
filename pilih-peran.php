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

$ikonPeran = [
    'mahasiswa' => ['school', 'Kelola judul, logbook bimbingan, unggah bab, dan jadwal sidang.'],
    'dosen'     => ['supervisor_account', 'Validasi logbook, tinjau draf bab, dan nilai sidang mahasiswa.'],
    'admin'     => ['admin_panel_settings', 'Verifikasi judul, kelengkapan berkas, jadwal penguji, dan surat SK.'],
];

$userLogin = pengguna_login();
$namaBersih = rtrim((string) $userLogin['nama'], '.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pilih Peran | <?= e(APP_NAME) ?></title>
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
    <!-- Panel Kiri: Konteks Multi-Peran -->
    <section class="login-info-pane">
      <div style="display:flex; flex-direction:column; gap:20px;">
        <span class="login-info-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">swap_horiz</span>
          <span>Akses Multi-Peran</span>
        </span>

        <div class="login-info-body">
          <h2>Halo, <?= e($namaBersih) ?>.</h2>
          <p>
            Akun Anda terdaftar dengan lebih dari satu kewenangan peran pada sistem <?= e(APP_NAME) ?>.
          </p>
          <p>
            Pilih ruang kerja peran yang sesuai untuk sesi aktif saat ini. Anda dapat berpindah peran kapan saja melalui menu navigasi di dalam ruang kerja.
          </p>
        </div>
      </div>

      <div class="login-quote-card">
        <p class="mono" style="color:var(--on-surface); font-weight:600; font-style:normal;">
          <?= e($userLogin['email']) ?>
          <?php if (!empty($userLogin['nim_nidn'])): ?>
            · NIP/NIM <?= e($userLogin['nim_nidn']) ?>
          <?php endif; ?>
        </p>
        <strong><?= e(APP_FULL_NAME) ?> · Pemisahan Hak Akses Terproteksi</strong>
      </div>
    </section>

    <!-- Panel Kanan: Pemilih Peran -->
    <section class="login-form-pane">
      <header class="login-form-header">
        <div class="login-brand-emblem">S</div>
        <span class="login-module-pill">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">badge</span>
          <span>Pilih Ruang Kerja</span>
        </span>
        <h1>Masuk sebagai</h1>
        <p>Pilih salah satu peran di bawah untuk melanjutkan ke dashboard.</p>
      </header>

      <?php foreach (ambil_flash() as $f): ?>
        <div class="alert alert-<?= e($f['tipe']) ?> login-dismiss-alert">
          <span><?= e($f['pesan']) ?></span>
          <button type="button" class="login-dismiss-close" aria-label="Tutup pesan" onclick="this.parentElement.remove()">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">close</span>
          </button>
        </div>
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

      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-garis btn-penuh login-btn-rounded" style="padding:11px 20px;">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">logout</span>
          <span>Keluar dari akun</span>
        </button>
      </form>
    </section>
  </main>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
