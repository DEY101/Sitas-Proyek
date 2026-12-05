<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sidang-helper.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();
pastikan_tabel_sidang_berkas($pdo);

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

    $aksi = (string) ($_POST['aksi'] ?? 'daftar');

    if ($aksi === 'unggah_berkas') {
        $st = $pdo->prepare("SELECT * FROM sidang
                             WHERE judul_id = ? AND jenis = 'proposal'
                             ORDER BY id DESC LIMIT 1");
        $st->execute([$judul['id']]);
        $sidangAktif = $st->fetch();

        if (!$sidangAktif) {
            flash('galat', 'Ajukan pendaftaran sidang proposal terlebih dahulu sebelum mengunggah berkas.');
            redirect('mahasiswa/sidang.php');
        }
        if (in_array($sidangAktif['status'], ['berkas_lengkap', 'terjadwal', 'dinilai'], true)) {
            flash('info', 'Berkas sidang sudah disetujui lengkap dan tidak perlu diubah.');
            redirect('mahasiswa/sidang.php');
        }

        $daftarJenis = daftar_jenis_berkas_sidang();
        $terunggahLama = berkas_sidang_terunggah($pdo, (int) $sidangAktif['id']);
        $jumlahDiunggah = 0;

        foreach ($daftarJenis as $jenis => $meta) {
            $field = 'berkas_' . $jenis;
            $file = $_FILES[$field] ?? null;
            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $galatUpload = null;
            $relPath = simpan_berkas_sidang_pdf($file, (int) $sidangAktif['id'], $jenis, (int) $uid, $galatUpload);
            if ($relPath === null) {
                flash('galat', $meta['judul'] . ': ' . ($galatUpload ?? 'Gagal mengunggah berkas.'));
                redirect('mahasiswa/sidang.php');
            }

            $stUp = $pdo->prepare('INSERT INTO sidang_berkas (sidang_id, jenis, file_path)
                                   VALUES (?, ?, ?)
                                   ON DUPLICATE KEY UPDATE file_path = VALUES(file_path)');
            $stUp->execute([(int) $sidangAktif['id'], $jenis, $relPath]);
            if (!empty($terunggahLama[$jenis]) && $terunggahLama[$jenis] !== $relPath) {
                hapus_berkas_sidang_lama($terunggahLama[$jenis]);
            }
            $terunggahLama[$jenis] = $relPath;
            $jumlahDiunggah++;
        }

        if ($jumlahDiunggah === 0) {
            flash('galat', 'Pilih minimal satu berkas PDF persyaratan sidang untuk diunggah.');
            redirect('mahasiswa/sidang.php');
        }

        if ($sidangAktif['status'] === 'berkas_dikembalikan') {
            $pdo->prepare("UPDATE sidang SET status = 'didaftarkan', alasan_kembali = NULL WHERE id = ?")
                ->execute([(int) $sidangAktif['id']]);
        }

        $totalTerunggah = count($terunggahLama);
        $adminIds = $pdo->query("SELECT u.id FROM users u JOIN user_roles r ON r.user_id = u.id WHERE r.role = 'admin' AND u.aktif = 1")->fetchAll();
        $pesanAdmin = $totalTerunggah === count($daftarJenis)
            ? 'Mahasiswa melengkapi seluruh 5 berkas persyaratan sidang proposal dan menunggu verifikasi Admin.'
            : 'Mahasiswa mengunggah pembaruan berkas persyaratan sidang proposal (' . $totalTerunggah . '/5 berkas).';
        foreach ($adminIds as $adm) {
            kirim_notifikasi((int) $adm['id'], $pesanAdmin, 'admin/berkas.php');
        }
        audit_log($uid, 'UNGGAH_BERKAS_SIDANG', 'Mengunggah ' . $jumlahDiunggah . ' berkas sidang ID ' . (int) $sidangAktif['id']);
        flash('sukses', $jumlahDiunggah . ' berkas persyaratan sidang berhasil disimpan (' . $totalTerunggah . '/' . count($daftarJenis) . ' lengkap).');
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
$berkasTerunggah = [];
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
    if ($sidang) {
        $berkasTerunggah = berkas_sidang_terunggah($pdo, (int) $sidang['id']);
    }
}

$daftarJenisBerkas = daftar_jenis_berkas_sidang();
$checklistItems = [];
foreach ($daftarJenisBerkas as $jenisKey => $meta) {
    $checklistItems[] = [
        $jenisKey,
        $meta['judul'],
        $meta['ket'],
        $sidang && (int) $sidang[$meta['kolom']] === 1,
        $berkasTerunggah[$jenisKey] ?? null,
    ];
}
$syaratTerpenuhi = ($bimbingan >= MIN_BIMBINGAN ? 1 : 0)
    + ($sidang && $sidang['persetujuan_dosen'] ? 1 : 0)
    + count(array_filter($checklistItems, fn($item) => $item[3]));
$totalSyarat = 2 + count($checklistItems);
$persenSidang = (int) round(($syaratTerpenuhi / $totalSyarat) * 100);
$bisaUnggahBerkas = $sidang && !in_array($sidang['status'], ['berkas_lengkap', 'terjadwal', 'dinilai'], true);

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

        <?php if ($sidang && $sidang['status'] === 'berkas_dikembalikan' && !empty($sidang['alasan_kembali'])): ?>
          <div class="alert alert-galat">
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">error</span>
            <span>Berkas dikembalikan Admin: <?= e($sidang['alasan_kembali']) ?>. Silakan unggah ulang berkas yang diminta di bawah.</span>
          </div>
        <?php endif; ?>

        <?php foreach ($checklistItems as [$jenisKey, $namaItem, $ketItem, $okItem, $fileItem]): ?>
          <div class="checklist-pod">
            <div class="checklist-pod-left">
              <span class="checklist-pod-icon <?= $okItem ? 'ok' : ($fileItem || $sidang ? 'wait' : 'idle') ?>">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $okItem ? 'check' : ($fileItem ? 'task' : 'description') ?></span>
              </span>
              <div>
                <strong style="display:block; font-size:14px;"><?= e($namaItem) ?></strong>
                <small class="redup"><?= e($ketItem) ?></small>
              </div>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:flex-end;">
              <?php if ($fileItem): ?>
                <a class="btn btn-garis btn-sm" href="<?= e(url_berkas($fileItem)) ?>" target="_blank" rel="noopener">
                  <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">visibility</span>
                  <span>Lihat PDF</span>
                </a>
              <?php endif; ?>
              <?php if ($okItem): ?>
                <?= lencana('Terverifikasi', 'hijau') ?>
              <?php elseif ($fileItem): ?>
                <?= lencana('Diunggah · Menunggu Admin', 'kuning') ?>
              <?php elseif ($sidang): ?>
                <?= lencana('Belum Diunggah', 'merah') ?>
              <?php else: ?>
                <?= lencana('Belum', 'abu') ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($bisaUnggahBerkas): ?>
        <form method="post" enctype="multipart/form-data" class="kartu-sub" style="display:flex; flex-direction:column; gap:12px;">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="unggah_berkas">
          <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
            <strong style="font-size:14px;">Lengkapi Dokumen Persyaratan Sidang (PDF, maks. 5 MB)</strong>
            <span class="lencana <?= count($berkasTerunggah) === count($daftarJenisBerkas) ? 'lencana-hijau' : 'lencana-kuning' ?> tabular-nums"><?= count($berkasTerunggah) ?> / <?= count($daftarJenisBerkas) ?> Diunggah</span>
          </div>
          <div class="form-grid-2">
            <?php foreach ($daftarJenisBerkas as $jenisKey => $meta): $sudahAda = !empty($berkasTerunggah[$jenisKey]); ?>
              <div>
                <label for="berkas-<?= e($jenisKey) ?>" style="margin-top:0;">
                  <?= e($meta['judul']) ?>
                  <small class="redup">(<?= $sudahAda ? 'sudah ada, pilih untuk ganti' : 'wajib PDF' ?>)</small>
                </label>
                <input type="file" id="berkas-<?= e($jenisKey) ?>" name="berkas_<?= e($jenisKey) ?>" accept="application/pdf">
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-utama">
            <span class="material-symbols-outlined" aria-hidden="true">cloud_upload</span>
            <span>Unggah Kelengkapan Berkas</span>
          </button>
        </form>
      <?php endif; ?>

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
