<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();

<<<<<<< HEAD
// Data mahasiswa (termasuk NIM)
$st = $pdo->prepare('SELECT nama, nim_nidn FROM users WHERE id = ? LIMIT 1');
$st->execute([$uid]);
$profil = $st->fetch() ?: ['nama' => pengguna_login()['nama'], 'nim_nidn' => ''];

// Judul terbaru milik mahasiswa ini
$st = $pdo->prepare('SELECT j.*, d.nama AS nama_pembimbing, d.nim_nidn AS nip_pembimbing, d.email AS email_pembimbing
=======
// Judul terbaru milik mahasiswa ini
$st = $pdo->prepare('SELECT j.*, d.nama AS nama_pembimbing
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
                     FROM judul_skripsi j LEFT JOIN users d ON d.id = j.pembimbing_id
                     WHERE j.mahasiswa_id = ? ORDER BY j.id DESC LIMIT 1');
$st->execute([$uid]);
$judul = $st->fetch();

$tervalidasi = 0;
$belumSelesai = 0;
$sidang = null;
<<<<<<< HEAD
$logbookList = [];
$babStatus = [];
=======
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b

if ($judul) {
    $st = $pdo->prepare("SELECT COALESCE(SUM(status = 'tervalidasi'), 0) AS ok,
                                COALESCE(SUM(status <> 'tervalidasi'), 0) AS belum
                         FROM logbook WHERE judul_id = ?");
    $st->execute([$judul['id']]);
    $r = $st->fetch();
    $tervalidasi  = (int) $r['ok'];
    $belumSelesai = (int) $r['belum'];

<<<<<<< HEAD
    $st = $pdo->prepare('SELECT * FROM logbook WHERE judul_id = ? ORDER BY tanggal DESC, id DESC LIMIT 8');
    $st->execute([$judul['id']]);
    $logbookList = $st->fetchAll();

    $st = $pdo->prepare('SELECT bab, status, versi FROM bab_dokumen WHERE judul_id = ? ORDER BY bab ASC, versi DESC');
    $st->execute([$judul['id']]);
    foreach ($st->fetchAll() as $b) {
        if (!isset($babStatus[$b['bab']])) {
            $babStatus[$b['bab']] = $b;
        }
    }

=======
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
    $st = $pdo->prepare('SELECT * FROM sidang WHERE judul_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$judul['id']]);
    $sidang = $st->fetch();
}

// Tentukan tahap aktif dari lima tahap utama (PRD bagian 6)
<<<<<<< HEAD
$tahapNama = ['Ajukan Judul', 'Persetujuan Dosen', 'Sidang Proposal', 'Penelitian', 'Sidang Akhir'];
=======
$tahapNama = ['Pengajuan Judul', 'Persetujuan (ACC) Dosen', 'Sidang Proposal', 'Penelitian', 'Sidang Akhir'];
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
$tahap = 1;
$langkah = 'Ajukan judul skripsi beserta abstrak dan proposal awal (PDF).';

if ($judul && $judul['status'] === 'menunggu') {
    $tahap = 1;
    $langkah = 'Pengajuan judul sedang diverifikasi Admin. Mohon tunggu.';
} elseif ($judul && $judul['status'] === 'ditolak') {
    $tahap = 1;
    $langkah = 'Judul ditolak. Baca alasan penolakan lalu ajukan judul baru.';
} elseif ($judul && $judul['status'] === 'disetujui') {
    $tahap = 2;
    $langkah = $tervalidasi >= MIN_BIMBINGAN
        ? 'Bimbingan Anda sudah cukup. Menunggu persetujuan pembimbing untuk maju sidang.'
        : 'Catat bimbingan di logbook sampai ' . MIN_BIMBINGAN . ' bimbingan tervalidasi.';
    if ($sidang) {
        $tahap = ($sidang['jenis'] === 'akhir') ? 5 : (($sidang['status'] === 'dinilai') ? 4 : 3);
        $langkah = 'Pantau status pendaftaran dan jadwal sidang Anda.';
    }
}

$notifikasi = notifikasi_terbaru($uid, 5);
<<<<<<< HEAD
$namaDepan = explode(' ', trim((string) $profil['nama']))[0];
$judulHalaman = 'Dashboard Mahasiswa';
$sembunyikanHeader = true;
require __DIR__ . '/../includes/header.php';
?>

<!-- Greeting & Page Actions -->
<section class="page-header">
  <div>
    <div class="page-title-row">
      <h1><?= e(sapaan_waktu()) ?>, <?= e($namaDepan) ?></h1>
      <?php if (!empty($profil['nim_nidn'])): ?>
        <span class="lencana lencana-coral mono">NIM <?= e($profil['nim_nidn']) ?></span>
      <?php endif; ?>
    </div>
    <p class="page-subtitle">Pantau progres Tugas Akhir, logbook bimbingan, dan kesiapan sidang Anda secara berkala.</p>
  </div>

  <div class="page-actions">
    <a class="btn btn-garis" href="<?= e(url('mahasiswa/surat.php')) ?>">
      <span class="material-symbols-outlined" aria-hidden="true">download</span>
      <span>Surat &amp; Template</span>
    </a>
    <?php if (!$judul || $judul['status'] === 'ditolak'): ?>
      <a class="btn btn-utama" href="<?= e(url('mahasiswa/judul.php')) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        <span>Ajukan Judul</span>
      </a>
    <?php elseif ($judul && $judul['status'] === 'disetujui'): ?>
      <a class="btn btn-utama" href="<?= e(url('mahasiswa/logbook.php')) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        <span>Catat Bimbingan</span>
      </a>
    <?php endif; ?>
  </div>
</section>

<!-- 5-Stage Thesis Progress Stepper -->
<section class="kartu" aria-label="Tahapan Tugas Akhir" style="padding:16px;">
  <div class="stepper-pills">
=======
$judulHalaman = 'Dashboard Mahasiswa';
require __DIR__ . '/../includes/header.php';
?>

<section class="kartu">
  <h2 class="judul-kartu">Tahap skripsi Anda</h2>
  <ol class="stepper">
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b
    <?php foreach ($tahapNama as $i => $nama):
        $no = $i + 1;
        $kelas = $no < $tahap ? 'selesai' : ($no === $tahap ? 'aktif' : '');
    ?>
<<<<<<< HEAD
      <div class="step-pill <?= $kelas ?>">
        <div class="step-pill-left">
          <span class="step-circle">
            <?php if ($no < $tahap): ?>
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">check</span>
            <?php else: ?>
              <?= $no ?>
            <?php endif; ?>
          </span>
          <div class="step-meta">
            <small><?= $no === $tahap ? 'TAHAP AKTIF' : 'TAHAP ' . $no ?></small>
            <strong><?= e($nama) ?></strong>
          </div>
        </div>
        <?php if ($no < $tahap): ?>
          <span class="step-tag">Lolos</span>
        <?php elseif ($no === $tahap): ?>
          <span class="step-tag">Aktif</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="langkah"><strong>Langkah berikutnya:</strong> <?= e($langkah) ?></p>
</section>

<!-- Middle Bento Grid -->
<section class="bento-grid">
  <!-- Manuscript / Title Focus (4 cols) -->
  <article class="kartu col-4" style="display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
    <div style="display:flex; flex-direction:column; gap:14px;">
      <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
        <div>
          <p class="redup" style="font-size:13px;">Fokus Judul Skripsi</p>
          <h2 class="judul-kartu" style="margin:4px 0 0;"><?= $judul ? e($judul['bidang_minat'] ?: 'Tugas Akhir') : 'Belum Diajukan' ?></h2>
        </div>
        <?php if ($judul): ?>
          <?= lencana(ucfirst($judul['status']), $judul['status'] === 'disetujui' ? 'hijau' : ($judul['status'] === 'ditolak' ? 'merah' : 'kuning')) ?>
        <?php else: ?>
          <?= lencana('Kosong', 'abu') ?>
        <?php endif; ?>
      </div>

      <?php if ($judul): ?>
        <p style="font-size:14.5px; font-weight:600; line-height:1.45; color:var(--on-surface);"><?= e($judul['judul']) ?></p>
        <p class="redup" style="font-size:12.5px; display:flex; align-items:center; gap:6px;">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px; color:var(--tertiary);">schedule</span>
          <span>Diajukan <?= e(tanggal_id($judul['diajukan_at'])) ?></span>
        </p>
        <?php if ($judul['status'] === 'ditolak' && $judul['alasan_penolakan']): ?>
          <div class="alert alert-galat" style="padding:10px 12px; font-size:12.5px;">Alasan: <?= e($judul['alasan_penolakan']) ?></div>
        <?php endif; ?>
      <?php else: ?>
        <p class="redup">Anda belum mengajukan judul skripsi. Mulai dengan mengirim proposal awal PDF.</p>
      <?php endif; ?>

      <div class="aksi-cepat">
        <?php if ($judul && $judul['status'] === 'disetujui'): ?>
          <a class="btn btn-sekunder btn-sm" href="<?= e(url('mahasiswa/logbook.php')) ?>">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">edit_note</span>
            <span>Catat Log</span>
          </a>
          <a class="btn btn-garis btn-sm" href="<?= e(url('mahasiswa/bab.php')) ?>">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">description</span>
            <span>Dokumen Bab</span>
          </a>
        <?php elseif (!$judul || $judul['status'] === 'ditolak'): ?>
          <a class="btn btn-utama btn-sm" href="<?= e(url('mahasiswa/judul.php')) ?>">Ajukan Judul</a>
        <?php endif; ?>
      </div>
    </div>

    <div style="padding-top:14px; border-top:1px solid var(--outline-variant); display:flex; flex-direction:column; gap:8px;">
      <span class="text-label" style="font-size:11px; font-weight:600; color:var(--outline); text-transform:uppercase;">Dosen Pembimbing</span>
      <div class="kartu-sub" style="padding:12px 14px;">
        <p class="text-label" style="font-size:11px; font-weight:600; color:var(--tertiary);">Pembimbing Utama</p>
        <p style="font-size:14px; font-weight:600; margin-top:2px;"><?= e($judul['nama_pembimbing'] ?? 'Belum ditetapkan') ?></p>
      </div>
    </div>
  </article>

  <!-- 2x2 KPI Grid (4 cols) -->
  <div class="col-4 bento-2x2">
    <article class="kartu stat kartu-hero-primary">
      <div class="stat-top">
        <span class="stat-label">Bimbingan Valid</span>
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">fact_check</span>
      </div>
      <div>
        <div class="stat-nilai"><?= $tervalidasi ?> / <?= MIN_BIMBINGAN ?></div>
        <div class="stat-ket">Syarat minimal maju sidang</div>
      </div>
      <?php if ($judul && $judul['status'] === 'disetujui' && $tervalidasi >= MIN_BIMBINGAN): ?>
        <a href="<?= e(url('mahasiswa/sidang.php')) ?>" class="btn btn-putih btn-sm btn-penuh">Daftar Sidang</a>
      <?php else: ?>
        <a href="<?= e(url('mahasiswa/logbook.php')) ?>" class="btn btn-putih btn-sm btn-penuh">Lihat Logbook</a>
      <?php endif; ?>
    </article>

    <article class="kartu stat">
      <div class="stat-top">
        <span class="stat-label">Skor Kemiripan</span>
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px; color:var(--on-surface-variant);">plagiarism</span>
      </div>
      <div>
        <div class="stat-nilai"><?= $judul ? e(number_format((float) $judul['kemiripan'], 1)) . '%' : '0%' ?></div>
        <div class="stat-ket" style="color:var(--tertiary);">Ambang batas &lt; <?= AMBANG_KEMIRIPAN ?>%</div>
      </div>
      <span class="text-label" style="font-size:11px; font-weight:600; color:var(--on-surface-variant);">Verifikasi Judul</span>
    </article>

    <article class="kartu stat">
      <div class="stat-top">
        <span class="stat-label">Catatan Tertunda</span>
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px; color:var(--on-surface-variant);">pending_actions</span>
      </div>
      <div>
        <div class="stat-nilai"><?= $belumSelesai ?></div>
        <div class="stat-ket">Menunggu dosen / revisi</div>
      </div>
      <span class="text-label" style="font-size:11px; font-weight:600; color:var(--primary);">Logbook Aktif</span>
    </article>

    <article class="kartu stat">
      <div class="stat-top">
        <span class="stat-label">Status Sidang</span>
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px; color:var(--on-surface-variant);">event_available</span>
      </div>
      <div>
        <div class="stat-nilai" style="font-size:22px;"><?= $sidang ? 'Terdaftar' : 'Belum' ?></div>
        <div class="stat-ket"><?= $sidang ? e(ucfirst(str_replace('_', ' ', $sidang['status']))) : 'Belum mendaftar' ?></div>
      </div>
      <a href="<?= e(url('mahasiswa/sidang.php')) ?>" class="text-label" style="font-size:11px; font-weight:600; color:var(--primary);">Kelola Sidang &rarr;</a>
    </article>
  </div>

  <!-- Progres Bab 1-5 & Notifikasi (4 cols) -->
  <article class="kartu col-4" style="display:flex; flex-direction:column; justify-content:space-between; gap:14px;">
    <div>
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
        <h2 class="judul-kartu" style="margin:0;">Progres Dokumen Bab</h2>
        <a href="<?= e(url('mahasiswa/bab.php')) ?>" class="text-label" style="font-size:12px; font-weight:600;">Detail</a>
      </div>
      <div style="display:flex; flex-direction:column; gap:8px;">
        <?php for ($babNo = 1; $babNo <= 5; $babNo++):
            $infoBab = $babStatus[$babNo] ?? null;
            $stBab = $infoBab['status'] ?? null;
            $warnaBab = $stBab === 'disetujui' ? 'hijau' : ($stBab === 'perlu_revisi' ? 'merah' : ($stBab === 'menunggu_dosen' ? 'kuning' : 'abu'));
            $labelBab = $stBab ? ucfirst(str_replace('_', ' ', $stBab)) : 'Belum unggah';
        ?>
          <div class="kartu-sub" style="padding:10px 14px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
            <div>
              <strong style="font-size:13px;">Bab <?= $babNo ?></strong>
              <span class="redup" style="font-size:12px; margin-left:6px;"><?= $infoBab ? 'v' . (int) $infoBab['versi'] : '-' ?></span>
            </div>
            <?= lencana($labelBab, $warnaBab) ?>
          </div>
        <?php endfor; ?>
      </div>
    </div>
  </article>
</section>

<!-- Bottom Row: Dewan Pembimbing + Logbook Table -->
<section class="bento-grid" style="align-items:start;">
  <div class="col-4" style="display:flex; flex-direction:column; gap:16px;">
    <article class="kartu" style="display:flex; flex-direction:column; gap:14px;">
      <div style="display:flex; align-items:center; justify-content:space-between;">
        <h2 class="judul-kartu" style="margin:0;">Notifikasi Terbaru</h2>
        <span class="lencana lencana-coral"><?= count($notifikasi) ?></span>
      </div>
      <?php if ($notifikasi): ?>
        <ul class="daftar-notif">
          <?php foreach ($notifikasi as $n): ?>
            <li>
              <?= e($n['pesan']) ?>
              <small><?= e(tanggal_id($n['created_at'], true)) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="redup">Belum ada notifikasi.</p>
      <?php endif; ?>
    </article>

    <a href="<?= e(url('mahasiswa/revisi.php')) ?>" class="card-interactive-link">
      <div style="display:flex; align-items:center; gap:14px;">
        <span style="width:40px; height:40px; border-radius:9999px; background:var(--primary-fixed); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
          <span class="material-symbols-outlined" aria-hidden="true">edit_document</span>
        </span>
        <div>
          <strong style="display:block; font-size:14px;">Revisi &amp; Naskah Final</strong>
          <small class="redup" style="font-size:12.5px;">Unggah revisi pasca-sidang &amp; arsip final</small>
        </div>
      </div>
      <span class="material-symbols-outlined" aria-hidden="true" style="color:var(--on-surface-variant);">arrow_forward</span>
    </a>
  </div>

  <!-- Logbook History Table -->
  <article class="kartu col-8" style="display:flex; flex-direction:column; gap:16px;">
    <div class="toolbar" style="margin-bottom:0;">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu" style="margin:0;">Riwayat Bimbingan &amp; Logbook</h2>
        <span class="lencana lencana-abu tabular-nums"><?= count($logbookList) ?> Terbaru</span>
      </div>
      <div class="top-search" style="display:block; width:220px;">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input type="search" id="logbookSearch" placeholder="Cari topik atau catatan...">
      </div>
    </div>

    <?php if ($logbookList): ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr>
              <th>ID</th>
              <th>Topik &amp; Uraian</th>
              <th>Catatan Dosen</th>
              <th>Status</th>
              <th>Tanggal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logbookList as $l):
                $warnaLog = $l['status'] === 'tervalidasi' ? 'hijau' : ($l['status'] === 'perlu_revisi' ? 'merah' : 'kuning');
            ?>
              <tr>
                <td class="mono tabular-nums" style="white-space:nowrap;">LOG-<?= str_pad((string) $l['id'], 3, '0', STR_PAD_LEFT) ?></td>
                <td>
                  <strong><?= e($l['topik']) ?></strong>
                  <?php if ($l['uraian']): ?><br><small class="redup"><?= e($l['uraian']) ?></small><?php endif; ?>
                </td>
                <td><span class="redup"><?= e($l['catatan_dosen'] ?: '-') ?></span></td>
                <td><?= lencana(ucfirst(str_replace('_', ' ', $l['status'])), $warnaLog) ?></td>
                <td class="tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($l['tanggal'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="redup">Belum ada catatan bimbingan. <?= $judul && $judul['status'] === 'disetujui' ? 'Klik "Catat Bimbingan" untuk memulai.' : '' ?></p>
    <?php endif; ?>
  </article>
</section>
=======
      <li class="<?= $kelas ?>"><span class="bulat"><?= $no < $tahap ? '&#10003;' : $no ?></span><span><?= e($nama) ?></span></li>
    <?php endforeach; ?>
  </ol>
  <p class="langkah"><strong>Langkah berikutnya:</strong> <?= e($langkah) ?></p>
</section>

<section class="grid-stat">
  <?= kartu_statistik('Bimbingan tervalidasi', $tervalidasi . ' / ' . MIN_BIMBINGAN, 'Syarat minimal maju sidang') ?>
  <?= kartu_statistik('Catatan belum selesai', $belumSelesai, 'Menunggu dosen atau perlu revisi') ?>
  <?= kartu_statistik('Status pendaftaran sidang', $sidang ? 'Terdaftar' : 'Belum', $sidang ? 'Status: ' . str_replace('_', ' ', $sidang['status']) : 'Belum mendaftar') ?>
</section>

<div class="dua-kolom">
  <section class="kartu">
    <h2 class="judul-kartu">Judul skripsi</h2>
    <?php if ($judul): ?>
      <p class="judul-skripsi"><?= e($judul['judul']) ?></p>
      <dl class="rincian">
        <dt>Status</dt>
        <dd><?= lencana(ucfirst($judul['status']), $judul['status'] === 'disetujui' ? 'hijau' : ($judul['status'] === 'ditolak' ? 'merah' : 'kuning')) ?></dd>
        <dt>Pembimbing</dt><dd><?= e($judul['nama_pembimbing'] ?? 'Belum ditetapkan') ?></dd>
        <dt>Kemiripan</dt><dd><?= e(number_format((float) $judul['kemiripan'], 1)) ?>%</dd>
        <dt>Diajukan</dt><dd><?= e(tanggal_id($judul['diajukan_at'])) ?></dd>
      </dl>
      <?php if ($judul['status'] === 'ditolak' && $judul['alasan_penolakan']): ?>
        <div class="alert alert-galat">Alasan penolakan: <?= e($judul['alasan_penolakan']) ?></div>
      <?php endif; ?>
    <?php else: ?>
      <p class="redup">Anda belum mengajukan judul.</p>
    <?php endif; ?>

    <h3 class="sub-judul">Tindakan cepat</h3>
    <div class="aksi-cepat">
      <?php if (!$judul || $judul['status'] === 'ditolak'): ?>
        <a class="btn btn-garis" href="<?= e(url('mahasiswa/judul.php')) ?>">Ajukan judul</a>
      <?php else: ?>
        <button class="btn btn-garis" disabled>Ajukan judul</button>
      <?php endif; ?>

      <?php if ($judul && $judul['status'] === 'disetujui'): ?>
        <a class="btn btn-garis" href="<?= e(url('mahasiswa/logbook.php')) ?>">Isi logbook</a>
      <?php else: ?>
        <button class="btn btn-garis" disabled title="Judul harus disetujui terlebih dahulu">Isi logbook</button>
      <?php endif; ?>

      <?php if ($judul && $judul['status'] === 'disetujui' && $tervalidasi >= MIN_BIMBINGAN): ?>
        <a class="btn btn-garis" href="<?= e(url('mahasiswa/sidang.php')) ?>">Daftar sidang</a>
      <?php else: ?>
        <button class="btn btn-garis" disabled title="Diperlukan <?= MIN_BIMBINGAN ?> bimbingan tervalidasi">Daftar sidang</button>
      <?php endif; ?>
    </div>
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
  </section>
</div>
>>>>>>> 9e6675cd17ed03506f21ff148a023cb43b12011b

<?php require __DIR__ . '/../includes/footer.php'; ?>
