<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();

$st = $pdo->prepare("SELECT j.* FROM judul_skripsi j
                     WHERE j.mahasiswa_id = ? AND j.status = 'disetujui'
                     ORDER BY j.id DESC LIMIT 1");
$st->execute([$uid]);
$judul = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$judul) {
        flash('galat', 'Judul skripsi Anda belum disetujui.');
        redirect('mahasiswa/sidang.php');
    }

    $st = $pdo->prepare("SELECT COUNT(*) FROM logbook
                         WHERE judul_id = ? AND status = 'tervalidasi'");
    $st->execute([$judul['id']]);
    $tervalidasi = (int) $st->fetchColumn();

    if ($tervalidasi < MIN_BIMBINGAN) {
        flash('galat', 'Pendaftaran diblokir. Diperlukan minimal ' . MIN_BIMBINGAN . ' bimbingan tervalidasi.');
        redirect('mahasiswa/sidang.php');
    }

    $st = $pdo->prepare("SELECT id FROM sidang
                         WHERE judul_id = ? AND jenis = 'proposal'
                         ORDER BY id DESC LIMIT 1");
    $st->execute([$judul['id']]);
    $sidangAda = $st->fetch();

    if ($sidangAda) {
        flash('info', 'Pendaftaran sidang proposal Anda sudah ada.');
        redirect('mahasiswa/sidang.php');
    }

    $st = $pdo->prepare("INSERT INTO sidang
                         (judul_id, jenis, persetujuan_dosen, status,
                          chk_transkrip, chk_surat_penelitian, chk_naskah,
                          chk_formulir, chk_pinjaman)
                         VALUES (?, 'proposal', 0, 'didaftarkan', 0, 0, 0, 0, 0)");
    $st->execute([$judul['id']]);
    $sidangId = (int) $pdo->lastInsertId();

    kirim_notifikasi((int) $judul['pembimbing_id'], 'Mahasiswa mendaftar sidang proposal dan menunggu persetujuan Anda.', 'dosen/maju-sidang.php');
    audit_log($uid, 'DAFTAR_SIDANG', 'Mendaftarkan sidang proposal ID ' . $sidangId);
    flash('sukses', 'Pendaftaran sidang proposal berhasil dibuat.');
    redirect('mahasiswa/sidang.php');
}

$sidang = null;
$bimbingan = 0;
if ($judul) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM logbook
                         WHERE judul_id = ? AND status = 'tervalidasi'");
    $st->execute([$judul['id']]);
    $bimbingan = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT s.*, p.nama AS nama_penguji, r.nama AS nama_ruang
                         FROM sidang s
                         LEFT JOIN users p ON p.id = s.penguji_id
                         LEFT JOIN master_ruang r ON r.id = s.ruang_id
                         WHERE s.judul_id = ? AND s.jenis = 'proposal'
                         ORDER BY s.id DESC LIMIT 1");
    $st->execute([$judul['id']]);
    $sidang = $st->fetch();
}

$checklistItems = [
    ['Transkrip Nilai Akademik', 'Diverifikasi oleh admin prodi', $sidang && (int) $sidang['chk_transkrip'] === 1],
    ['Surat Penelitian', 'Kelengkapan administrasi penelitian', $sidang && (int) $sidang['chk_surat_penelitian'] === 1],
    ['Naskah Proposal', 'Draf proposal siap uji', $sidang && (int) $sidang['chk_naskah'] === 1],
    ['Formulir Pendaftaran Sidang', 'Formulir resmi pengajuan sidang', $sidang && (int) $sidang['chk_formulir'] === 1],
    ['Bebas Tanggungan Pustaka', 'Bebas pinjaman perpustakaan', $sidang && (int) $sidang['chk_pinjaman'] === 1],
];
$syaratTerpenuhi = ($bimbingan >= MIN_BIMBINGAN ? 1 : 0)
    + ($sidang && $sidang['persetujuan_dosen'] ? 1 : 0)
    + count(array_filter($checklistItems, fn($item) => $item[2]));
$totalSyarat = 2 + count($checklistItems);
$persenSidang = (int) round(($syaratTerpenuhi / $totalSyarat) * 100);

$judulHalaman = 'Pendaftaran Sidang';
$subjudulHalaman = 'Pemeriksaan syarat bimbingan, persetujuan dosen pembimbing, checklist berkas admin, dan jadwal sidang proposal.';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Bimbingan Tervalidasi', $bimbingan . ' / ' . MIN_BIMBINGAN, 'Syarat minimal pendaftaran sidang', 'fact_check', $bimbingan >= MIN_BIMBINGAN ? 'primary' : '') ?>
  <?= kartu_statistik('Status Sidang', $sidang ? ucfirst(str_replace('_', ' ', $sidang['status'])) : 'Belum Terdaftar', $sidang ? 'Sidang Proposal' : 'Belum mengajukan pendaftaran', 'event_available') ?>
  <?= kartu_statistik('Persetujuan Pembimbing', $sidang && $sidang['persetujuan_dosen'] ? 'Disetujui' : 'Menunggu', 'Diperlukan sebelum verifikasi berkas', 'verified_user', $sidang && $sidang['persetujuan_dosen'] ? 'secondary' : '') ?>
</section>

<section class="bento-grid" style="align-items:start;">
  <!-- Left Column: Gated Workflow Checklist -->
  <article class="kartu col-7" style="display:flex; flex-direction:column; gap:18px;">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
      <div>
        <span class="text-label" style="font-size:11px; font-weight:600; color:var(--on-surface-variant); text-transform:uppercase; letter-spacing:0.03em;">Gated Workflow</span>
        <h2 class="judul-kartu" style="margin:4px 0 0;">Checklist Syarat Pendaftaran</h2>
      </div>
      <span class="lencana <?= $persenSidang === 100 ? 'lencana-hijau' : 'lencana-kuning' ?> tabular-nums"><?= $syaratTerpenuhi ?> / <?= $totalSyarat ?> Terpenuhi</span>
    </div>

    <div class="progress-track">
      <div class="progress-fill <?= $persenSidang === 100 ? 'hijau' : '' ?>" style="width: <?= $persenSidang ?>%;"></div>
    </div>

    <?php if (!$judul): ?>
      <div class="alert alert-info">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">info</span>
        <span>Judul skripsi Anda belum disetujui. Pendaftaran sidang tersedia setelah judul disetujui.</span>
      </div>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:10px;">
        <div class="checklist-pod">
          <div class="checklist-pod-left">
            <span class="checklist-pod-icon <?= $bimbingan >= MIN_BIMBINGAN ? 'ok' : 'wait' ?>">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $bimbingan >= MIN_BIMBINGAN ? 'check' : 'hourglass_top' ?></span>
            </span>
            <div>
              <strong style="display:block; font-size:14px;">Bimbingan Tervalidasi (BR-03)</strong>
              <small class="redup"><?= $bimbingan ?> / <?= MIN_BIMBINGAN ?> pertemuan pembimbingan disahkan</small>
            </div>
          </div>
          <?= lencana($bimbingan >= MIN_BIMBINGAN ? 'Lengkap' : 'Kurang', $bimbingan >= MIN_BIMBINGAN ? 'hijau' : 'kuning') ?>
        </div>

        <div class="checklist-pod">
          <div class="checklist-pod-left">
            <span class="checklist-pod-icon <?= $sidang && $sidang['persetujuan_dosen'] ? 'ok' : ($sidang ? 'wait' : 'idle') ?>">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $sidang && $sidang['persetujuan_dosen'] ? 'check' : 'history_edu' ?></span>
            </span>
            <div>
              <strong style="display:block; font-size:14px;">Persetujuan Maju Sidang Pembimbing</strong>
              <small class="redup">Persetujuan dari dosen pembimbing utama</small>
            </div>
          </div>
          <?= lencana($sidang && $sidang['persetujuan_dosen'] ? 'Disetujui' : 'Menunggu', $sidang && $sidang['persetujuan_dosen'] ? 'hijau' : 'kuning') ?>
        </div>

        <?php foreach ($checklistItems as [$namaItem, $ketItem, $okItem]): ?>
          <div class="checklist-pod">
            <div class="checklist-pod-left">
              <span class="checklist-pod-icon <?= $okItem ? 'ok' : ($sidang ? 'wait' : 'idle') ?>">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $okItem ? 'check' : 'description' ?></span>
              </span>
              <div>
                <strong style="display:block; font-size:14px;"><?= e($namaItem) ?></strong>
                <small class="redup"><?= e($ketItem) ?></small>
              </div>
            </div>
            <?= lencana($okItem ? 'Terverifikasi' : ($sidang ? 'Menunggu TU' : 'Belum'), $okItem ? 'hijau' : ($sidang ? 'kuning' : 'abu')) ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="kartu-sub" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
        <?php if ($sidang): ?>
          <div>
            <strong style="display:block; font-size:13.5px;">Pendaftaran Sidang Proposal Aktif</strong>
            <small class="redup">Status saat ini: <?= e(ucfirst(str_replace('_', ' ', $sidang['status']))) ?></small>
          </div>
          <?= lencana(ucfirst(str_replace('_', ' ', $sidang['status'])), in_array($sidang['status'], ['berkas_lengkap', 'terjadwal', 'dinilai'], true) ? 'hijau' : 'kuning') ?>
        <?php elseif ($bimbingan < MIN_BIMBINGAN): ?>
          <div>
            <strong style="display:block; font-size:13.5px;">Belum Memenuhi Syarat Bimbingan</strong>
            <small class="redup">Penuhi minimal <?= MIN_BIMBINGAN ?> bimbingan tervalidasi sebelum mendaftar.</small>
          </div>
          <a href="<?= e(url('mahasiswa/logbook.php')) ?>" class="btn btn-garis btn-sm">Buka Logbook</a>
        <?php else: ?>
          <div>
            <strong style="display:block; font-size:13.5px;">Siap Mendaftar Sidang Proposal</strong>
            <small class="redup">Seluruh syarat bimbingan terpenuhi.</small>
          </div>
          <form method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-utama">
              <span class="material-symbols-outlined" aria-hidden="true">send</span>
              <span>Daftar Sidang Proposal</span>
            </button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </article>

  <!-- Right Column: Schedule & Timeline -->
  <div class="col-5" style="display:flex; flex-direction:column; gap:20px;">
    <article class="kartu" style="display:flex; flex-direction:column; gap:16px;">
      <div style="display:flex; align-items:center; justify-content:space-between;">
        <h2 class="judul-kartu" style="margin:0;">Jadwal &amp; Penguji Sidang</h2>
        <span class="stat-icon-pill"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">calendar_month</span></span>
      </div>
      <?php if ($sidang && $sidang['jadwal']): ?>
        <div class="advisor-card-dark">
          <span class="text-label" style="font-size:11px; font-weight:600; color:var(--hero-obsidian-sub); text-transform:uppercase;">Jadwal Terkonfirmasi</span>
          <strong style="font-size:16px;"><?= e(tanggal_id($sidang['jadwal'], true)) ?> WIB</strong>
          <small style="color:var(--hero-obsidian-sub);">Ruang: <?= e($sidang['nama_ruang'] ?: 'Akan diinformasikan') ?></small>
        </div>
        <div class="kartu-sub">
          <small class="text-label" style="font-size:11px; font-weight:600; color:var(--on-surface-variant); text-transform:uppercase;">Dosen Penguji</small>
          <p style="font-size:14.5px; font-weight:600; margin-top:4px;"><?= e($sidang['nama_penguji'] ?: 'Belum ditetapkan') ?></p>
        </div>
      <?php else: ?>
        <div class="kartu-sub">
          <p class="redup" style="font-size:13.5px;">Jadwal, ruang sidang, dan dosen penguji akan tampil setelah seluruh berkas diverifikasi lengkap oleh Admin Prodi.</p>
        </div>
      <?php endif; ?>
    </article>

    <article class="kartu" style="display:flex; flex-direction:column; gap:16px;">
      <h2 class="judul-kartu" style="margin:0;">Tracking Tahapan Sidang</h2>
      <?php
      $stSid = $sidang['status'] ?? '';
      $step1 = (bool) $sidang;
      $step2 = $sidang && (int) $sidang['persetujuan_dosen'] === 1;
      $step3 = in_array($stSid, ['berkas_lengkap', 'terjadwal', 'dinilai'], true);
      $step4 = in_array($stSid, ['terjadwal', 'dinilai'], true);
      $step5 = $stSid === 'dinilai';
      $tahapanSidang = [
          ['Pendaftaran & Bimbingan', 'Minimal ' . MIN_BIMBINGAN . ' sesi tervalidasi', $step1, !$step1 && $bimbingan >= MIN_BIMBINGAN],
          ['Persetujuan Pembimbing', 'Dosen pembimbing menyetujui maju sidang', $step2, $step1 && !$step2],
          ['Verifikasi Berkas TU', 'Kelengkapan 5 berkas persyaratan sidang', $step3, $step2 && !$step3],
          ['Penjadwalan & Penguji', 'Penetapan dosen penguji dan ruang sidang', $step4, $step3 && !$step4],
          ['Pelaksanaan & Penilaian', 'Sidang selesai dan nilai akhir terbit', $step5, $step4 && !$step5],
      ];
      ?>
      <div class="timeline-list">
        <?php foreach ($tahapanSidang as [$tJudul, $tKet, $tSelesai, $tAktif]):
            $cls = $tSelesai ? 'selesai' : ($tAktif ? 'aktif' : '');
        ?>
          <div class="timeline-item <?= $cls ?>">
            <span class="timeline-dot">
              <?php if ($tSelesai): ?>
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:13px;">check</span>
              <?php elseif ($tAktif): ?>
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:13px;">hourglass_empty</span>
              <?php endif; ?>
            </span>
            <strong style="font-size:13.5px;"><?= e($tJudul) ?></strong>
            <small class="redup" style="font-size:12px;"><?= e($tKet) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
