<?php
<<<<<<< HEAD
// Kerangka halaman setelah login (SITAS Academic Pulse).
// Set $judulHalaman sebelum require file ini. Opsional: $subjudulHalaman, $aksiHeaderHtml, $sembunyikanHeader.
=======
// Kerangka halaman setelah login. Set $judulHalaman sebelum require file ini.
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/menu.php';

wajib_login();
$pengguna = pengguna_login();
<<<<<<< HEAD
$peran    = (string) peran_aktif();
$menu     = menu_untuk($peran);
$judulHalaman    = $judulHalaman ?? 'Dashboard';
$subjudulHalaman = $subjudulHalaman ?? '';
$aksiHeaderHtml  = $aksiHeaderHtml ?? '';
$sembunyikanHeader = $sembunyikanHeader ?? false;

$notifTopbar = notifikasi_terbaru((int) $pengguna['id'], 5);
$inisial     = inisial_nama((string) $pengguna['nama']);
$berandaUrl  = url(url_beranda_peran($peran));
=======
$peran    = peran_aktif();
$menu     = menu_untuk((string) $peran);
$judulHalaman = $judulHalaman ?? 'Dashboard';
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judulHalaman) ?> | <?= e(APP_NAME) ?></title>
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
<body>
<div class="app-shell">

  <!-- Fixed Left Icon Rail (Desktop) -->
  <aside class="icon-rail" aria-label="Navigasi cepat">
    <div class="rail-group">
      <a href="<?= e($berandaUrl) ?>" aria-label="SITAS Beranda" class="rail-brand" title="<?= e(APP_NAME) ?>">S</a>
      <nav aria-label="Navigasi samping" class="rail-nav">
        <?php foreach ($menu as $item):
            [$label, $path, $tahap] = $item;
            $ikon  = $item[3] ?? 'circle';
            $siap  = $tahap <= TAHAP_SELESAI;
            $aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $path);
        ?>
          <?php if ($siap): ?>
            <a href="<?= e(url($path)) ?>" class="rail-link <?= $aktif ? 'aktif' : '' ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" <?= $aktif ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true"><?= e($ikon) ?></span>
            </a>
          <?php else: ?>
            <span class="rail-link nonaktif" title="<?= e($label) ?> (Tahap <?= (int) $tahap ?>)" aria-label="<?= e($label) ?>">
              <span class="material-symbols-outlined" aria-hidden="true"><?= e($ikon) ?></span>
            </span>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>

    <div class="rail-bottom">
      <?php if (count(daftar_peran()) > 1): ?>
        <a href="<?= e(url('pilih-peran.php')) ?>" class="rail-link" title="Ganti Peran" aria-label="Ganti Peran">
          <span class="material-symbols-outlined" aria-hidden="true">swap_horiz</span>
        </a>
      <?php endif; ?>
      <button type="button" class="rail-link" data-open-logout title="Keluar" aria-label="Keluar">
        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
      </button>
    </div>
  </aside>

  <!-- Mobile / Tablet Slide Drawer -->
  <div class="drawer-backdrop" id="drawerBackdrop"></div>
  <aside class="mobile-drawer" id="mobileDrawer" aria-label="Menu Navigasi">
    <div class="drawer-head">
      <div class="brand-inline">
        <span class="rail-brand" style="width:36px; height:36px; font-size:15px;">S</span>
        <div>
          <strong style="display:block; font-size:15px;"><?= e(APP_NAME) ?></strong>
          <small class="redup" style="font-size:11px;"><?= e(NAMA_PERAN[$peran] ?? '-') ?></small>
        </div>
      </div>
      <button type="button" class="icon-btn-circle" id="btnCloseDrawer" aria-label="Tutup menu" style="width:34px; height:34px;">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">close</span>
      </button>
    </div>

    <nav class="drawer-nav">
      <?php foreach ($menu as $item):
          [$label, $path, $tahap] = $item;
          $ikon  = $item[3] ?? 'circle';
=======
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="layout">

  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <span class="brand-logo">S</span>
      <div><strong><?= e(APP_NAME) ?></strong><small>Tugas Akhir & Skripsi</small></div>
    </div>

    <div class="peran-aktif">
      <small>Masuk sebagai</small>
      <strong><?= e(NAMA_PERAN[$peran] ?? '-') ?></strong>
      <?php if (count(daftar_peran()) > 1): ?>
        <a href="<?= e(url('pilih-peran.php')) ?>">Ganti peran</a>
      <?php endif; ?>
    </div>

    <nav class="menu">
      <?php foreach ($menu as [$label, $path, $tahap]):
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
          $siap  = $tahap <= TAHAP_SELESAI;
          $aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $path);
      ?>
        <?php if ($siap): ?>
<<<<<<< HEAD
          <a href="<?= e(url($path)) ?>" class="<?= $aktif ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= e($ikon) ?></span>
            <span><?= e($label) ?></span>
          </a>
        <?php else: ?>
          <span class="nonaktif">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= e($ikon) ?></span>
            <span><?= e($label) ?></span>
          </span>
=======
          <a href="<?= e(url($path)) ?>" class="<?= $aktif ? 'aktif' : '' ?>"><?= e($label) ?></a>
        <?php else: ?>
          <span class="nonaktif" title="Dibuat pada Tahap <?= (int) $tahap ?>"><?= e($label) ?><em>Tahap <?= (int) $tahap ?></em></span>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

<<<<<<< HEAD
    <div style="border-top:1px solid var(--outline-variant); padding-top:12px; display:flex; flex-direction:column; gap:8px;">
      <div class="user-chip">
        <div class="avatar-circle <?= $peran !== 'mahasiswa' ? 'avatar-dark' : '' ?>"><?= e($inisial) ?></div>
        <div class="user-meta" style="display:flex;">
          <strong><?= e($pengguna['nama']) ?></strong>
          <small><?= e($pengguna['email']) ?></small>
        </div>
      </div>
      <?php if (count(daftar_peran()) > 1): ?>
        <a href="<?= e(url('pilih-peran.php')) ?>" class="btn btn-garis btn-penuh btn-sm">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">swap_horiz</span>
          <span>Ganti Peran</span>
        </a>
      <?php endif; ?>
      <button type="button" class="btn btn-bahaya btn-penuh btn-sm" data-open-logout>
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">logout</span>
        <span>Keluar</span>
      </button>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="workspace">
    <header class="top-shell">
      <div class="top-shell-inner">
        <div class="top-left">
          <button type="button" class="btn-menu" id="btnMenu" aria-label="Buka menu">
            <span class="material-symbols-outlined" aria-hidden="true">menu</span>
          </button>

          <a href="<?= e($berandaUrl) ?>" class="brand-inline" style="text-decoration:none;">
            <span class="brand-inline-title"><?= e(APP_NAME) ?></span>
            <span class="role-pill-badge"><?= e(NAMA_PERAN[$peran] ?? '-') ?></span>
          </a>

          <!-- Segmented Pill Navigation (Auto-Slide Horizontal) -->
          <div class="pill-nav-wrap" id="pillNavWrap">
            <button type="button" class="pill-scroll-btn pill-scroll-prev" id="pillScrollPrev" aria-label="Geser menu ke kiri">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
            </button>
            <nav aria-label="Menu utama <?= e(APP_NAME) ?>" class="pill-tabs" id="pillTabs">
              <?php foreach ($menu as $item):
                  [$label, $path, $tahap] = $item;
                  $siap  = $tahap <= TAHAP_SELESAI;
                  $aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $path);
              ?>
                <?php if ($siap): ?>
                  <a href="<?= e(url($path)) ?>" class="pill-tab <?= $aktif ? 'aktif' : '' ?>" <?= $aktif ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php else: ?>
                  <span class="pill-tab nonaktif" title="Tahap <?= (int) $tahap ?>"><?= e($label) ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </nav>
            <button type="button" class="pill-scroll-btn pill-scroll-next" id="pillScrollNext" aria-label="Geser menu ke kanan">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </button>
          </div>
        </div>

        <div class="top-right">
          <div class="top-search">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            <input type="search" id="globalSearch" placeholder="Cari di tabel..." aria-label="Cari di halaman">
          </div>

          <button type="button" class="icon-btn-circle" data-toggle-theme aria-label="Ganti mode terang atau gelap" title="Ganti mode terang atau gelap">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">dark_mode</span>
          </button>

          <div class="notif-wrap">
            <button type="button" class="icon-btn-circle" id="btnNotif" aria-label="Notifikasi">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">notifications</span>
              <?php if ($notifTopbar): ?>
                <span class="notif-dot" aria-hidden="true"></span>
              <?php endif; ?>
            </button>
            <div class="notif-popover" id="notifPopover" role="region" aria-label="Notifikasi terbaru">
              <div style="display:flex; align-items:center; justify-content:space-between;">
                <strong style="font-size:14px;">Notifikasi Terbaru</strong>
                <span class="lencana lencana-coral"><?= count($notifTopbar) ?></span>
              </div>
              <?php if ($notifTopbar): ?>
                <ul class="daftar-notif">
                  <?php foreach ($notifTopbar as $n): ?>
                    <li>
                      <?php if (!empty($n['tautan'])): ?>
                        <a href="<?= e(url($n['tautan'])) ?>" style="color:var(--on-surface); font-weight:500;"><?= e($n['pesan']) ?></a>
                      <?php else: ?>
                        <span><?= e($n['pesan']) ?></span>
                      <?php endif; ?>
                      <small><?= e(tanggal_id($n['created_at'], true)) ?></small>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p class="redup" style="font-size:13px;">Belum ada notifikasi baru.</p>
              <?php endif; ?>
            </div>
          </div>

          <div class="user-chip">
            <div class="avatar-circle <?= $peran !== 'mahasiswa' ? 'avatar-dark' : '' ?>"><?= e($inisial) ?></div>
            <div class="user-meta">
              <strong><?= e($pengguna['nama']) ?></strong>
              <small>
                <?= e(NAMA_PERAN[$peran] ?? '-') ?>
                <?php if (count(daftar_peran()) > 1): ?>
                  · <a href="<?= e(url('pilih-peran.php')) ?>">Ganti</a>
                <?php endif; ?>
              </small>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main class="isi">
      <?php if (!$sembunyikanHeader): ?>
        <header class="page-header">
          <div>
            <h1><?= e($judulHalaman) ?></h1>
            <?php if ($subjudulHalaman !== ''): ?>
              <p class="page-subtitle"><?= e($subjudulHalaman) ?></p>
            <?php endif; ?>
          </div>
          <?php if ($aksiHeaderHtml !== ''): ?>
            <div class="page-actions"><?= $aksiHeaderHtml ?></div>
          <?php endif; ?>
        </header>
      <?php endif; ?>

      <?php foreach (ambil_flash() as $f):
          $ikonFlash = $f['tipe'] === 'sukses' ? 'check_circle' : ($f['tipe'] === 'galat' ? 'error' : 'info');
      ?>
        <div class="alert alert-<?= e($f['tipe']) ?>">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $ikonFlash ?></span>
          <span><?= e($f['pesan']) ?></span>
        </div>
=======
    <div class="sidebar-bawah">
      <div class="akun">
        <strong><?= e($pengguna['nama']) ?></strong>
        <small><?= e($pengguna['email']) ?></small>
      </div>
      <button type="button" class="btn btn-garis btn-penuh" id="btnKeluar">Keluar</button>
    </div>
  </aside>

  <div class="konten">
    <header class="topbar">
      <button type="button" class="btn-menu" id="btnMenu" aria-label="Buka menu">&#9776;</button>
      <h1><?= e($judulHalaman) ?></h1>
    </header>

    <main class="isi">
      <?php foreach (ambil_flash() as $f): ?>
        <div class="alert alert-<?= e($f['tipe']) ?>"><?= e($f['pesan']) ?></div>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
      <?php endforeach; ?>
