<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('dosen');

$uid = pengguna_login()['id'];
$pdo = db();

// Daftar mahasiswa bimbingan beserta jumlah bimbingan tervalidasi dan bab disetujui
<<<<<<< HEAD
$st = $pdo->prepare("SELECT j.id, j.judul, u.nama, u.nim_nidn,
=======
$st = $pdo->prepare("SELECT j.id, j.judul, u.nama,
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
        (SELECT COUNT(*) FROM logbook l WHERE l.judul_id = j.id AND l.status = 'tervalidasi') AS tervalidasi,
        (SELECT COUNT(DISTINCT b.bab) FROM bab_dokumen b WHERE b.judul_id = j.id AND b.status = 'disetujui') AS bab_ok
     FROM judul_skripsi j JOIN users u ON u.id = j.mahasiswa_id
     WHERE j.pembimbing_id = ? AND j.status = 'disetujui'
     ORDER BY u.nama");
$st->execute([$uid]);
$bimbingan = $st->fetchAll();

$st = $pdo->prepare("SELECT COUNT(*) FROM logbook l JOIN judul_skripsi j ON j.id = l.judul_id
                     WHERE j.pembimbing_id = ? AND l.status = 'menunggu_dosen'");
$st->execute([$uid]);
$logbookMenunggu = (int) $st->fetchColumn();

<<<<<<< HEAD
$st = $pdo->prepare("SELECT COUNT(*) FROM bab_dokumen b JOIN judul_skripsi j ON j.id = b.judul_id
                     WHERE j.pembimbing_id = ? AND b.status = 'menunggu_dosen'");
$st->execute([$uid]);
$babMenunggu = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM sidang WHERE penguji_id = ? AND status = 'terjadwal'");
$st->execute([$uid]);
$jadwalMenguji = (int) $st->fetchColumn();

$jumlah = count($bimbingan);
$siapSidangCount = count(array_filter($bimbingan, fn($b) => (int) $b['tervalidasi'] >= MIN_BIMBINGAN));
$notifikasi = notifikasi_terbaru($uid, 5);

$judulHalaman = 'Ruang Kerja Dosen';
$subjudulHalaman = 'Validasi logbook mahasiswa bimbingan, tinjau draf bab, dan isi berita acara penilaian sidang.';
$aksiHeaderHtml = '<a class="btn btn-utama" href="' . e(url('dosen/logbook.php')) . '">'
    . '<span class="material-symbols-outlined" aria-hidden="true">rate_review</span>'
    . '<span>Buka Antrean Logbook (' . $logbookMenunggu . ')</span></a>';
require __DIR__ . '/../includes/header.php';
?>

<!-- KPI Row -->
<section class="grid-stat">
  <?= kartu_statistik('Perlu Validasi', ($logbookMenunggu + $babMenunggu) . ' Berkas', $logbookMenunggu . ' Logbook • ' . $babMenunggu . ' Draf Bab', 'pending_actions', 'primary') ?>
  <?= kartu_statistik('Kuota Pembimbing', $jumlah . ' / ' . KUOTA_PEMBIMBING, 'Tersisa ' . max(0, KUOTA_PEMBIMBING - $jumlah) . ' slot aktif', 'groups') ?>
  <?= kartu_statistik('Siap Maju Sidang', $siapSidangCount . ' Mhs', 'Minimal ' . MIN_BIMBINGAN . ' bimbingan valid', 'verified') ?>
  <?= kartu_statistik('Jadwal Menguji', $jadwalMenguji . ' Sidang', 'Menunggu penilaian penguji', 'gavel') ?>
</section>

<!-- Advisee Queue & Quick Actions -->
<section class="bento-grid" style="align-items:start;">
  <article class="kartu col-8">
    <div class="toolbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu">Mahasiswa Bimbingan Aktif</h2>
        <span class="lencana lencana-abu tabular-nums"><?= $jumlah ?> Mahasiswa</span>
      </div>
      <a href="<?= e(url('dosen/bimbingan.php')) ?>" class="btn btn-garis btn-sm">Lihat Semua</a>
    </div>

    <?php if ($bimbingan): ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr>
              <th>Mahasiswa</th>
              <th>Judul Skripsi</th>
              <th>Bimbingan</th>
              <th>Bab Disetujui</th>
              <th>Status Sidang</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($bimbingan as $b): $siap = (int) $b['tervalidasi'] >= MIN_BIMBINGAN; ?>
            <tr>
              <td>
                <strong><?= e($b['nama']) ?></strong>
                <?php if (!empty($b['nim_nidn'])): ?><br><small class="mono redup"><?= e($b['nim_nidn']) ?></small><?php endif; ?>
              </td>
              <td><?= e($b['judul']) ?></td>
              <td class="tabular-nums"><strong><?= (int) $b['tervalidasi'] ?></strong> / <?= MIN_BIMBINGAN ?></td>
              <td class="tabular-nums"><?= (int) $b['bab_ok'] ?> / 5</td>
              <td><?= $siap ? lencana('Memenuhi Syarat', 'hijau') : lencana('Bimbingan', 'abu') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="redup">Belum ada mahasiswa bimbingan aktif.</p>
    <?php endif; ?>
  </article>

  <div class="col-4" style="display:flex; flex-direction:column; gap:16px;">
    <article class="kartu" style="display:flex; flex-direction:column; gap:12px;">
      <h2 class="judul-kartu" style="margin:0;">Tindakan Review Cepat</h2>
      <a href="<?= e(url('dosen/logbook.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
        <span><strong style="display:block; font-size:13.5px;">Validasi Logbook</strong><small class="redup"><?= $logbookMenunggu ?> catatan menunggu</small></span>
        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
      </a>
      <a href="<?= e(url('dosen/bab.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
        <span><strong style="display:block; font-size:13.5px;">Review Draf Bab</strong><small class="redup"><?= $babMenunggu ?> dokumen menunggu</small></span>
        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
      </a>
      <a href="<?= e(url('dosen/menguji.php')) ?>" class="card-interactive-link" style="padding:12px 16px;">
        <span><strong style="display:block; font-size:13.5px;">Menguji &amp; Penilaian</strong><small class="redup"><?= $jadwalMenguji ?> jadwal aktif</small></span>
        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
      </a>
    </article>

    <article class="kartu" style="display:flex; flex-direction:column; gap:14px;">
      <div style="display:flex; align-items:center; justify-content:space-between;">
        <h2 class="judul-kartu" style="margin:0;">Notifikasi Terbaru</h2>
        <span class="lencana lencana-coral"><?= count($notifikasi) ?></span>
      </div>
      <?php if ($notifikasi): ?>
        <ul class="daftar-notif">
          <?php foreach ($notifikasi as $n): ?>
            <li><?= e($n['pesan']) ?><small><?= e(tanggal_id($n['created_at'], true)) ?></small></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="redup">Belum ada notifikasi.</p>
      <?php endif; ?>
    </article>
  </div>
=======
$jumlah = count($bimbingan);
$notifikasi = notifikasi_terbaru($uid, 5);

$judulHalaman = 'Dashboard Dosen Pembimbing';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Kuota pembimbing', $jumlah . ' / ' . KUOTA_PEMBIMBING, 'Mahasiswa bimbingan aktif') ?>
  <?= kartu_statistik('Logbook menunggu validasi', $logbookMenunggu, 'Perlu ditinjau') ?>
  <?= kartu_statistik('Siap maju sidang', count(array_filter($bimbingan, fn($b) => (int) $b['tervalidasi'] >= MIN_BIMBINGAN)), 'Bimbingan sudah ' . MIN_BIMBINGAN . ' atau lebih') ?>
</section>

<section class="kartu">
  <h2 class="judul-kartu">Mahasiswa bimbingan</h2>
  <?php if ($bimbingan): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Bimbingan</th><th>Bab disetujui</th><th>Maju sidang</th></tr></thead>
        <tbody>
        <?php foreach ($bimbingan as $b): $siap = (int) $b['tervalidasi'] >= MIN_BIMBINGAN; ?>
          <tr>
            <td><?= e($b['nama']) ?></td>
            <td><?= e($b['judul']) ?></td>
            <td><?= (int) $b['tervalidasi'] ?> / <?= MIN_BIMBINGAN ?></td>
            <td><?= (int) $b['bab_ok'] ?> / 5</td>
            <td><?= $siap ? lencana('Memenuhi syarat', 'hijau') : lencana('Belum', 'abu') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Belum ada mahasiswa bimbingan.</p>
  <?php endif; ?>
</section>

<section class="kartu">
  <h2 class="judul-kartu">Notifikasi terbaru</h2>
  <?php if ($notifikasi): ?>
    <ul class="daftar-notif">
      <?php foreach ($notifikasi as $n): ?>
        <li><?= e($n['pesan']) ?><small><?= e(tanggal_id($n['created_at'], true)) ?></small></li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="redup">Belum ada notifikasi.</p>
  <?php endif; ?>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
