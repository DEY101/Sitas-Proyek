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
$totalDosen     = $hitung("SELECT COUNT(*) FROM user_roles WHERE role = 'dosen'");
$judulAktif     = $hitung("SELECT COUNT(*) FROM judul_skripsi WHERE status = 'disetujui'");
$periodeAktif   = $pdo->query("SELECT nama, tgl_mulai, tgl_selesai FROM master_periode ORDER BY id DESC LIMIT 1")->fetch();

$jadwalSidang = $pdo->query("SELECT s.jenis, s.status, s.jadwal, u.nama AS nama_mahasiswa, r.nama AS nama_ruang, p.nama AS nama_penguji
                             FROM sidang s
                             JOIN judul_skripsi j ON j.id = s.judul_id
                             JOIN users u ON u.id = j.mahasiswa_id
                             LEFT JOIN master_ruang r ON r.id = s.ruang_id
                             LEFT JOIN users p ON p.id = s.penguji_id
                             WHERE s.status IN ('berkas_lengkap', 'terjadwal')
                             ORDER BY s.jadwal IS NULL, s.jadwal ASC LIMIT 5")->fetchAll();

$aktivitas = $pdo->query("SELECT a.waktu, a.aksi, a.keterangan, u.nama
                          FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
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
<section class="grid-stat grid-stat-3">
  <?= kartu_statistik('Total Mahasiswa', $totalMhs, 'Terdaftar di sistem', 'school', 'secondary') ?>
  <?= kartu_statistik('Judul Menunggu', $judulMenunggu, 'Antrean verifikasi judul', 'rule', 'primary') ?>
  <?= kartu_statistik('Berkas Sidang', $berkasMenunggu, 'Perlu diperiksa admin', 'folder_check') ?>
  <?= kartu_statistik('Menunggu Penguji', $butuhPenguji, 'Berkas sudah lengkap', 'calendar_month') ?>
  <?= kartu_statistik('Antrean Surat', $suratMenunggu, 'Menunggu penerbitan', 'qr_code_2') ?>
  <?= kartu_statistik('Naskah Final', $naskahMasuk, 'Menunggu pengarsipan', 'inventory_2') ?>
</section>

<!-- Attention Queue & Audit Log -->
<section class="bento-grid">
  <div class="col-8" style="display:flex; flex-direction:column; gap:20px;">
    <article class="kartu">
    <div class="toolbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu">Aktivitas Terbaru (Audit Log)</h2>
        <span class="lencana lencana-biru">Real-time</span>
      </div>
      <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <div class="table-search">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input type="search" data-table-search="" placeholder="Cari aktivitas...">
        </div>
        <a href="<?= e(url('admin/audit-log.php')) ?>" class="btn btn-garis btn-sm">Semua Log</a>
      </div>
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

    <article class="kartu" style="display:flex; flex-direction:column; gap:14px; flex:1;">
      <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
        <h2 class="judul-kartu" style="margin:0;">Jadwal &amp; Antrean Penjadwalan Sidang</h2>
        <a href="<?= e(url('admin/jadwal.php')) ?>" class="btn btn-garis btn-sm">Kelola Jadwal</a>
      </div>
      <?php if ($jadwalSidang): ?>
        <div class="tabel-bungkus">
          <table class="tabel">
            <thead><tr><th>Mahasiswa</th><th>Jenis</th><th>Penguji &amp; Ruang</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($jadwalSidang as $js): ?>
                <tr>
                  <td><strong><?= e($js['nama_mahasiswa']) ?></strong></td>
                  <td><?= e(ucfirst($js['jenis'])) ?></td>
                  <td><?= e($js['nama_penguji'] ?: 'Belum ditentukan') ?><br><small class="redup"><?= e($js['nama_ruang'] ?: '-') ?></small></td>
                  <td class="tabular-nums"><?= $js['jadwal'] ? e(tanggal_id($js['jadwal'], true)) : '<span class="redup">Menunggu plot</span>' ?></td>
                  <td><?= lencana(ucfirst(str_replace('_', ' ', $js['status'])), $js['status'] === 'terjadwal' ? 'hijau' : 'kuning') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="kartu-sub" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
          <div>
            <strong style="display:block; font-size:13.5px;">Belum ada jadwal sidang aktif</strong>
            <small class="redup">Sidang akan muncul di sini setelah berkas mahasiswa diverifikasi lengkap.</small>
          </div>
          <a href="<?= e(url('admin/berkas.php')) ?>" class="btn btn-garis btn-sm">Cek Berkas Sidang</a>
        </div>
      <?php endif; ?>
    </article>
  </div>

  <div class="col-4" style="display:flex; flex-direction:column; gap:16px;">
    <article class="kartu" style="display:flex; flex-direction:column; gap:12px;">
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

    <article class="kartu" style="display:flex; flex-direction:column; justify-content:space-between; gap:12px; flex:1;">
      <div style="display:flex; align-items:center; justify-content:space-between;">
        <h2 class="judul-kartu" style="margin:0;">Ringkasan Prodi &amp; Periode</h2>
        <span class="stat-icon-pill"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">tune</span></span>
      </div>
      <dl class="rincian" style="margin-top:0;">
        <dt>Periode Aktif</dt><dd><?= e($periodeAktif['nama'] ?? 'Belum diatur') ?></dd>
        <dt>Dosen Pembimbing</dt><dd class="tabular-nums"><?= $totalDosen ?> dosen</dd>
        <dt>Skripsi Berjalan</dt><dd class="tabular-nums"><?= $judulAktif ?> disetujui</dd>
        <dt>Aturan Prodi</dt><dd class="tabular-nums">Min. <?= MIN_BIMBINGAN ?> bimbingan · Kuota <?= KUOTA_PEMBIMBING ?></dd>
      </dl>
      <a href="<?= e(url('admin/master.php')) ?>" class="btn btn-garis btn-sm btn-penuh">Kelola Data Master</a>
    </article>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
