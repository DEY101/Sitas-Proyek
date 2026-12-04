<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('admin');

$pdo = db();
$hitung = fn(string $sql): int => (int) $pdo->query($sql)->fetchColumn();

$judulMenunggu  = $hitung("SELECT COUNT(*) FROM judul_skripsi WHERE status = 'menunggu'");
$berkasMenunggu = $hitung("SELECT COUNT(*) FROM sidang WHERE status = 'didaftarkan'");
$butuhPenguji   = $hitung("SELECT COUNT(*) FROM sidang WHERE status = 'berkas_lengkap'");
$suratMenunggu  = $hitung("SELECT COUNT(*) FROM surat WHERE status = 'menunggu'");
$naskahMasuk    = $hitung("SELECT COUNT(*) FROM naskah_final WHERE status = 'terkirim_admin'");
$totalMhs       = $hitung("SELECT COUNT(*) FROM user_roles WHERE role = 'mahasiswa'");

$aktivitas = $pdo->query("SELECT a.waktu, a.aksi, a.keterangan, u.nama
                          FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
<<<<<<< HEAD
                          ORDER BY a.id DESC LIMIT 8")->fetchAll();

$judulHalaman = 'Rekap Prodi & Penjadwalan';
$subjudulHalaman = 'Pantau mahasiswa aktif, antrean verifikasi judul, berkas sidang, plot penguji, serta penerbitan surat.';
$aksiHeaderHtml = '<a class="btn btn-garis" href="' . e(url('admin/rekap.php')) . '">'
    . '<span class="material-symbols-outlined" aria-hidden="true">monitoring</span><span>Rekap Mahasiswa</span></a>'
    . '<a class="btn btn-utama" href="' . e(url('admin/judul.php')) . '">'
    . '<span class="material-symbols-outlined" aria-hidden="true">rule</span><span>Verifikasi Judul (' . $judulMenunggu . ')</span></a>';
require __DIR__ . '/../includes/header.php';
?>

<!-- Cohort KPI Row -->
<section class="grid-stat">
  <?= kartu_statistik('Total Mahasiswa', $totalMhs, 'Terdaftar di sistem', 'school', 'secondary') ?>
  <?= kartu_statistik('Judul Menunggu', $judulMenunggu, 'Antrean verifikasi judul', 'rule', 'primary') ?>
  <?= kartu_statistik('Berkas Sidang', $berkasMenunggu, 'Perlu diperiksa admin', 'folder_check') ?>
  <?= kartu_statistik('Menunggu Penguji', $butuhPenguji, 'Berkas sudah lengkap', 'calendar_month') ?>
  <?= kartu_statistik('Antrean Surat', $suratMenunggu, 'Menunggu penerbitan', 'qr_code_2') ?>
  <?= kartu_statistik('Naskah Final', $naskahMasuk, 'Menunggu pengarsipan', 'inventory_2') ?>
</section>

<!-- Attention Queue & Audit Log -->
<section class="bento-grid" style="align-items:start;">
  <article class="kartu col-8">
    <div class="toolbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu">Aktivitas Terbaru (Audit Log)</h2>
        <span class="lencana lencana-biru">Real-time</span>
      </div>
      <a href="<?= e(url('admin/audit-log.php')) ?>" class="btn btn-garis btn-sm">Semua Log</a>
    </div>

    <?php if ($aktivitas): ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Pelaku</th>
              <th>Aksi</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($aktivitas as $a): ?>
            <tr>
              <td class="mono tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($a['waktu'], true)) ?></td>
              <td><strong><?= e($a['nama'] ?? 'Sistem') ?></strong></td>
              <td><?= lencana($a['aksi'], 'biru') ?></td>
              <td class="redup"><?= e($a['keterangan']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="redup">Belum ada aktivitas tercatat.</p>
    <?php endif; ?>
  </article>

  <article class="kartu col-4" style="display:flex; flex-direction:column; gap:12px;">
    <h2 class="judul-kartu" style="margin:0;">Antrean Prioritas Prodi</h2>
    <a href="<?= e(url('admin/judul.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
      <span><strong style="display:block; font-size:13.5px;">Verifikasi Judul</strong><small class="redup">Penetapan pembimbing</small></span>
      <?= lencana($judulMenunggu . ' antrean', $judulMenunggu > 0 ? 'kuning' : 'hijau') ?>
    </a>
    <a href="<?= e(url('admin/berkas.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
      <span><strong style="display:block; font-size:13.5px;">Berkas &amp; Bebas Pustaka</strong><small class="redup">Checklist kelengkapan</small></span>
      <?= lencana($berkasMenunggu . ' antrean', $berkasMenunggu > 0 ? 'kuning' : 'hijau') ?>
    </a>
    <a href="<?= e(url('admin/jadwal.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
      <span><strong style="display:block; font-size:13.5px;">Plot Penguji &amp; Jadwal</strong><small class="redup">Penentuan ruang sidang</small></span>
      <?= lencana($butuhPenguji . ' antrean', $butuhPenguji > 0 ? 'coral' : 'hijau') ?>
    </a>
    <a href="<?= e(url('admin/surat.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
      <span><strong style="display:block; font-size:13.5px;">Antrean Surat &amp; SK</strong><small class="redup">Penerbitan dokumen resmi</small></span>
      <?= lencana($suratMenunggu . ' antrean', $suratMenunggu > 0 ? 'kuning' : 'hijau') ?>
    </a>
    <a href="<?= e(url('admin/naskah.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
      <span><strong style="display:block; font-size:13.5px;">Arsip Naskah Final</strong><small class="redup">Verifikasi pengumpulan</small></span>
      <?= lencana($naskahMasuk . ' antrean', $naskahMasuk > 0 ? 'biru' : 'hijau') ?>
    </a>
  </article>
=======
                          ORDER BY a.id DESC LIMIT 6")->fetchAll();

$judulHalaman = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Judul menunggu verifikasi', $judulMenunggu, 'Antrean Verifikasi Judul') ?>
  <?= kartu_statistik('Berkas sidang menunggu', $berkasMenunggu, 'Perlu diperiksa') ?>
  <?= kartu_statistik('Sidang menunggu penguji', $butuhPenguji, 'Berkas sudah lengkap') ?>
  <?= kartu_statistik('Surat menunggu terbit', $suratMenunggu, 'Antrean Surat') ?>
  <?= kartu_statistik('Naskah final masuk', $naskahMasuk, 'Menunggu pengarsipan') ?>
  <?= kartu_statistik('Total mahasiswa', $totalMhs, 'Terdaftar di sistem') ?>
</section>

<section class="kartu">
  <h2 class="judul-kartu">Aktivitas terbaru</h2>
  <?php if ($aktivitas): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($aktivitas as $a): ?>
          <tr>
            <td><?= e(tanggal_id($a['waktu'], true)) ?></td>
            <td><?= e($a['nama'] ?? 'Sistem') ?></td>
            <td><?= lencana($a['aksi'], 'biru') ?></td>
            <td><?= e($a['keterangan']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Belum ada aktivitas.</p>
  <?php endif; ?>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
