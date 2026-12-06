<?php
// Kerangka halaman setelah login (SITAS Academic Pulse).
// Set $judulHalaman sebelum require file ini. Opsional: $subjudulHalaman, $aksiHeaderHtml, $sembunyikanHeader.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/profil-helper.php';

wajib_login();
$pengguna = pengguna_login();
$peran    = (string) peran_aktif();
$menu     = menu_untuk($peran);
$judulHalaman    = $judulHalaman ?? 'Dashboard';
$subjudulHalaman = $subjudulHalaman ?? '';
$aksiHeaderHtml  = $aksiHeaderHtml ?? '';
$sembunyikanHeader = $sembunyikanHeader ?? false;

$notifTopbar = notifikasi_terbaru((int) $pengguna['id'], 5);
$inisial     = inisial_nama((string) $pengguna['nama']);
$berandaUrl  = url(url_beranda_peran($peran));
$_fotoUser   = !empty($pengguna['foto_path']) ? url_berkas((string) $pengguna['foto_path']) : '';
$_avatarHtml = $_fotoUser !== ''
    ? '<img src="' . e($_fotoUser) . '" alt="' . e($pengguna['nama']) . '" class="avatar-photo">'
    : e($inisial);
$_nimNidn    = trim((string) ($pengguna['nim_nidn'] ?? ''));
$_identitasUser = match ($peran) {
    'mahasiswa' => $_nimNidn !== '' ? 'NIM ' . $_nimNidn : 'Mahasiswa',
    'dosen'     => $_nimNidn !== '' ? 'NIP ' . $_nimNidn : 'Dosen',
    default     => $_nimNidn !== '' ? 'NIP ' . $_nimNidn : ((string) ($pengguna['email'] ?? 'Admin')),
};
$_profilMenu = menu_profil_items();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judulHalaman) ?> | <?= e(APP_NAME) ?></title>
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
        <?php foreach ($menu as $_item):
            [$_label, $_path, $_tahapMenu] = $_item;
            $_ikon  = $_item[3] ?? 'circle';
            $_siap  = $_tahapMenu <= TAHAP_SELESAI;
            $_aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $_path);
        ?>
          <?php if ($_siap): ?>
            <a href="<?= e(url($_path)) ?>" class="rail-link <?= $_aktif ? 'aktif' : '' ?>" title="<?= e($_label) ?>" aria-label="<?= e($_label) ?>" <?= $_aktif ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true"><?= e($_ikon) ?></span>
            </a>
          <?php else: ?>
            <span class="rail-link nonaktif" title="<?= e($_label) ?> (Tahap <?= (int) $_tahapMenu ?>)" aria-label="<?= e($_label) ?>">
              <span class="material-symbols-outlined" aria-hidden="true"><?= e($_ikon) ?></span>
            </span>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>

    <div class="rail-bottom">
      <span class="rail-divider" aria-hidden="true"></span>
      <?php
      $_sedangDiPengaturan = str_ends_with($_SERVER['SCRIPT_NAME'], '/pengaturan.php');
      $_tabAktif = $_sedangDiPengaturan ? (string) ($_GET['tab'] ?? 'pribadi') : '';
      ?>
      <a href="<?= e(url('pengaturan.php')) ?>" class="rail-link <?= $_sedangDiPengaturan ? 'aktif' : '' ?>" title="Pengaturan" aria-label="Pengaturan" <?= $_sedangDiPengaturan ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined" aria-hidden="true">settings</span>
      </a>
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
      <?php foreach ($menu as $_item):
          [$_label, $_path, $_tahapMenu] = $_item;
          $_ikon  = $_item[3] ?? 'circle';
          $_siap  = $_tahapMenu <= TAHAP_SELESAI;
          $_aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $_path);
      ?>
        <?php if ($_siap): ?>
          <a href="<?= e(url($_path)) ?>" class="<?= $_aktif ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= e($_ikon) ?></span>
            <span><?= e($_label) ?></span>
          </a>
        <?php else: ?>
          <span class="nonaktif">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= e($_ikon) ?></span>
            <span><?= e($_label) ?></span>
          </span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="drawer-section-label">Profil &amp; Pengaturan</div>
    <nav class="drawer-nav" style="flex:0 0 auto;">
      <?php foreach ($_profilMenu as [$_pPath, $_pLabel, $_pIkon, $_pKet, $_pTab]):
          $_pAktif = $_tabAktif === $_pTab;
      ?>
        <a href="<?= e(url($_pPath)) ?>" class="<?= $_pAktif ? 'aktif' : '' ?>">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= e($_pIkon) ?></span>
          <span><?= e($_pLabel) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div style="border-top:1px solid var(--outline-variant); padding-top:12px; display:flex; flex-direction:column; gap:8px;">
      <div class="user-chip">
        <div class="avatar-circle <?= $peran !== 'mahasiswa' ? 'avatar-dark' : '' ?>"><?= $_avatarHtml ?></div>
        <div class="user-meta" style="display:flex;">
          <strong><?= e($pengguna['nama']) ?></strong>
          <small class="mono"><?= e($_identitasUser) ?></small>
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

          <!-- Segmented Pill Navigation -->
          <div class="pill-nav-wrap" id="pillNavWrap">
            <nav aria-label="Menu utama <?= e(APP_NAME) ?>" class="pill-tabs" id="pillTabs">
              <?php foreach ($menu as $_item):
                  [$_label, $_path, $_tahapMenu] = $_item;
                  $_siap  = $_tahapMenu <= TAHAP_SELESAI;
                  $_aktif = str_ends_with($_SERVER['SCRIPT_NAME'], '/' . $_path);
              ?>
                <?php if ($_siap): ?>
                  <a href="<?= e(url($_path)) ?>" class="pill-tab <?= $_aktif ? 'aktif' : '' ?>" <?= $_aktif ? 'aria-current="page"' : '' ?>><?= e($_label) ?></a>
                <?php else: ?>
                  <span class="pill-tab nonaktif" title="Tahap <?= (int) $_tahapMenu ?>"><?= e($_label) ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </nav>
          </div>
        </div>

        <div class="top-right">
          <div class="semester-chip" title="Semester Akademik Aktif">
            <span class="material-symbols-outlined" aria-hidden="true">verified</span>
            <span><?= date('Y') ?>/<?= date('Y') + 1 ?></span>
          </div>

          <div class="top-search">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            <input type="search" id="globalSearch" placeholder="Cari di tabel..." aria-label="Cari di halaman">
            <kbd class="search-kbd"></search></kbd>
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
                  <?php foreach ($notifTopbar as $_n): ?>
                    <li>
                      <?php if (!empty($_n['tautan'])): ?>
                        <a href="<?= e(url($_n['tautan'])) ?>" style="color:var(--on-surface); font-weight:500;"><?= e($_n['pesan']) ?></a>
                      <?php else: ?>
                        <span><?= e($_n['pesan']) ?></span>
                      <?php endif; ?>
                      <small><?= e(tanggal_id($_n['created_at'], true)) ?></small>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p class="redup" style="font-size:13px;">Belum ada notifikasi baru.</p>
              <?php endif; ?>
            </div>
          </div>

          <div class="user-menu-wrap">
            <button type="button" class="user-chip user-chip-btn" id="btnUserMenu" aria-haspopup="true" aria-expanded="false">
              <div class="avatar-circle <?= $peran !== 'mahasiswa' ? 'avatar-dark' : '' ?>"><?= $_avatarHtml ?></div>
              <div class="user-meta">
                <strong><?= e($pengguna['nama']) ?></strong>
                <small class="mono tabular-nums"><?= e($_identitasUser) ?></small>
              </div>
              <span class="material-symbols-outlined user-chip-caret" aria-hidden="true">expand_more</span>
            </button>

            <div class="user-popover" id="userPopover" role="menu" aria-label="Menu Profil Pengguna">
              <div class="user-popover-head">
                <strong><?= e($pengguna['nama']) ?></strong>
                <small class="mono redup"><?= e($_identitasUser) ?></small>
              </div>
              <div class="user-popover-nav">
                <?php foreach ($_profilMenu as [$_pPath, $_pLabel, $_pIkon]): ?>
                  <a href="<?= e(url($_pPath)) ?>" role="menuitem">
                    <span class="material-symbols-outlined" aria-hidden="true"><?= e($_pIkon) ?></span>
                    <span><?= e($_pLabel) ?></span>
                  </a>
                <?php endforeach; ?>
                <?php if (count(daftar_peran()) > 1): ?>
                  <a href="<?= e(url('pilih-peran.php')) ?>" role="menuitem">
                    <span class="material-symbols-outlined" aria-hidden="true">swap_horiz</span>
                    <span>Ganti Peran</span>
                  </a>
                <?php endif; ?>
                <button type="button" class="user-popover-logout" data-open-logout role="menuitem">
                  <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                  <span>Keluar</span>
                </button>
              </div>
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

      <?php foreach (ambil_flash() as $_f):
          $_ikonFlash = $_f['tipe'] === 'sukses' ? 'check_circle' : ($_f['tipe'] === 'galat' ? 'error' : 'info');
      ?>
        <div class="alert alert-<?= e($_f['tipe']) ?>">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $_ikonFlash ?></span>
          <span><?= e($_f['pesan']) ?></span>
        </div>
      <?php endforeach; ?>
