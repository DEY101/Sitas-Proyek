<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/judul-helper.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();
pastikan_tabel_perubahan_judul($pdo);

$st = $pdo->prepare('SELECT j.*, d.nama AS nama_pembimbing
                     FROM judul_skripsi j LEFT JOIN users d ON d.id = j.pembimbing_id
                     WHERE j.mahasiswa_id = ? ORDER BY j.id DESC LIMIT 1');
$st->execute([$uid]);
$judul = $st->fetch();

$riwayatPerubahan = $judul ? riwayat_perubahan_judul($pdo, (int) $judul['id']) : [];
$perubahanAktif = null;
foreach ($riwayatPerubahan as $pj) {
    if (in_array($pj['status'], ['menunggu_pembimbing', 'menunggu_admin'], true)) {
        $perubahanAktif = $pj;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string) ($_POST['aksi'] ?? 'ajukan');

    if ($aksi === 'ubah_judul') {
        if (!$judul || $judul['status'] !== 'disetujui') {
            flash('galat', 'Perubahan judul hanya tersedia untuk judul yang sudah disetujui.');
            redirect('mahasiswa/judul.php');
        }
        if ($perubahanAktif) {
            flash('info', 'Masih ada pengajuan perubahan judul yang sedang diproses.');
            redirect('mahasiswa/judul.php');
        }

        $judulBaru   = trim((string) ($_POST['judul_baru'] ?? ''));
        $bidangBaru  = trim((string) ($_POST['bidang_baru'] ?? ''));
        $abstrakBaru = trim((string) ($_POST['abstrak_baru'] ?? ''));
        $alasan      = trim((string) ($_POST['alasan'] ?? ''));

        if (mb_strlen($judulBaru) < 10 || mb_strlen($judulBaru) > 255) {
            flash('galat', 'Judul baru wajib diisi antara 10 hingga 255 karakter.');
            redirect('mahasiswa/judul.php');
        }
        if (mb_strtolower($judulBaru) === mb_strtolower(trim((string) $judul['judul']))) {
            flash('galat', 'Judul baru harus berbeda dari judul yang sedang aktif.');
            redirect('mahasiswa/judul.php');
        }
        if ($abstrakBaru !== '' && mb_strlen($abstrakBaru) < 20) {
            flash('galat', 'Jika diisi, abstrak baru minimal 20 karakter.');
            redirect('mahasiswa/judul.php');
        }
        if (mb_strlen($alasan) < 10) {
            flash('galat', 'Alasan perubahan judul wajib diisi minimal 10 karakter.');
            redirect('mahasiswa/judul.php');
        }

        $statusAwal = !empty($judul['pembimbing_id']) ? 'menunggu_pembimbing' : 'menunggu_admin';
        $st = $pdo->prepare('INSERT INTO perubahan_judul
                             (judul_id, judul_lama, judul_baru, bidang_lama, bidang_baru, abstrak_baru, alasan, status)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            (int) $judul['id'],
            (string) $judul['judul'],
            $judulBaru,
            $judul['bidang_minat'] ?: null,
            $bidangBaru !== '' ? $bidangBaru : ($judul['bidang_minat'] ?: null),
            $abstrakBaru !== '' ? $abstrakBaru : null,
            $alasan,
            $statusAwal,
        ]);

        if ($statusAwal === 'menunggu_pembimbing') {
            kirim_notifikasi((int) $judul['pembimbing_id'], 'Mahasiswa mengajukan perubahan redaksi judul dan menunggu persetujuan Anda.', 'dosen/bimbingan.php');
            $pesanSukses = 'Permintaan perubahan judul dikirim ke dosen pembimbing.';
        } else {
            $adminIds = $pdo->query("SELECT u.id FROM users u JOIN user_roles r ON r.user_id = u.id WHERE r.role = 'admin' AND u.aktif = 1")->fetchAll();
            foreach ($adminIds as $adm) {
                kirim_notifikasi((int) $adm['id'], 'Ada permintaan perubahan redaksi judul menunggu verifikasi Admin.', 'admin/judul.php');
            }
            $pesanSukses = 'Permintaan perubahan judul dikirim ke Admin untuk verifikasi.';
        }
        audit_log($uid, 'AJUKAN_UBAH_JUDUL', 'Mengajukan perubahan judul ID ' . (int) $judul['id']);
        flash('sukses', $pesanSukses);
        redirect('mahasiswa/judul.php');
    }

    if ($judul && in_array($judul['status'], ['menunggu', 'disetujui'], true)) {
        flash('galat', 'Pengajuan baru tidak dapat dibuat selama judul masih menunggu atau telah disetujui.');
        redirect('mahasiswa/judul.php');
    }

    $judulBaru = trim((string) ($_POST['judul'] ?? ''));
    $abstrak = trim((string) ($_POST['abstrak'] ?? ''));
    $bidang = trim((string) ($_POST['bidang_minat'] ?? ''));

    if (mb_strlen($judulBaru) < 10 || mb_strlen($abstrak) < 20 || $bidang === '') {
        flash('galat', 'Lengkapi judul, abstrak, dan bidang minat dengan benar.');
        redirect('mahasiswa/judul.php');
    }

    if (empty($_FILES['proposal']['name'])) {
        flash('galat', 'Proposal awal wajib dilampirkan dalam format PDF.');
        redirect('mahasiswa/judul.php');
    }

    $file = $_FILES['proposal'];
    $tipe = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($tipe, $file['tmp_name']);
    finfo_close($tipe);

    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash('galat', 'Proposal gagal diunggah.');
        redirect('mahasiswa/judul.php');
    }
    if ($mime !== 'application/pdf') {
        flash('galat', 'Berkas proposal harus berformat PDF.');
        redirect('mahasiswa/judul.php');
    }
    if ($file['size'] > MAKS_UKURAN_UPLOAD) {
        flash('galat', 'Ukuran proposal maksimal 5 MB.');
        redirect('mahasiswa/judul.php');
    }

    $namaFile = 'proposal-' . $uid . '-' . bin2hex(random_bytes(8)) . '.pdf';
    $tujuan = __DIR__ . '/../storage/proposal/' . $namaFile;
    if (!is_dir(dirname($tujuan))) {
        mkdir(dirname($tujuan), 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        flash('galat', 'Proposal tidak berhasil disimpan.');
        redirect('mahasiswa/judul.php');
    }

    $st = $pdo->prepare('INSERT INTO judul_skripsi
                         (mahasiswa_id, judul, abstrak, bidang_minat, proposal_path, status)
                         VALUES (?, ?, ?, ?, ?, "menunggu")');
    $st->execute([$uid, $judulBaru, $abstrak, $bidang, 'storage/proposal/' . $namaFile]);

    $judulId = (int) $pdo->lastInsertId();
    $adminIds = $pdo->query("SELECT u.id FROM users u
                             JOIN user_roles r ON r.user_id = u.id
                             WHERE r.role = 'admin' AND u.aktif = 1")->fetchAll();
    foreach ($adminIds as $admin) {
        kirim_notifikasi((int) $admin['id'], 'Ada pengajuan judul baru yang menunggu verifikasi.', 'admin/judul.php');
    }
    audit_log($uid, 'AJUKAN_JUDUL', 'Mengajukan judul ID ' . $judulId);
    flash('sukses', 'Pengajuan judul berhasil dikirim dan menunggu verifikasi Admin.');
    redirect('mahasiswa/judul.php');
}

$judulHalaman = 'Pengajuan Judul';
$subjudulHalaman = 'Ajukan judul tugas akhir, pantau skor kemiripan (BR-01), dan lihat status penetapan dosen pembimbing.';
if ($judul && !empty($judul['proposal_path'])) {
    $aksiHeaderHtml = '<a class="btn btn-garis" href="' . e(url_berkas($judul['proposal_path'])) . '" target="_blank" rel="noopener">'
        . '<span class="material-symbols-outlined" aria-hidden="true">visibility</span>'
        . '<span>Lihat Proposal PDF</span></a>';
}
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik(
      'Status Judul',
      $judul ? ucfirst($judul['status']) : 'Belum Ada',
      $judul ? 'Diajukan ' . tanggal_id($judul['diajukan_at']) : 'Siap mengajukan proposal awal',
      'article',
      $judul && $judul['status'] === 'disetujui' ? 'secondary' : 'primary'
  ) ?>
  <?= kartu_statistik(
      'Skor Kemiripan (BR-01)',
      $judul ? number_format((float) $judul['kemiripan'], 1) . '%' : '0%',
      'Ambang batas maksimal < ' . AMBANG_KEMIRIPAN . '%',
      'plagiarism'
  ) ?>
  <?= kartu_statistik(
      'Dosen Pembimbing',
      $judul && $judul['nama_pembimbing'] ? $judul['nama_pembimbing'] : 'Belum Ditetapkan',
      $judul ? ($judul['bidang_minat'] ?: 'Bidang minat umum') : 'Ditetapkan Admin setelah verifikasi',
      'supervisor_account'
  ) ?>
</section>

<div class="dua-kolom">
  <section class="kartu" style="display:flex; flex-direction:column; gap:16px;">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
      <h2 class="judul-kartu" style="margin:0;">Status pengajuan terbaru</h2>
      <?php if ($judul): ?>
        <?= lencana(str_replace('_', ' ', ucfirst($judul['status'])), $judul['status'] === 'disetujui' ? 'hijau' : ($judul['status'] === 'ditolak' ? 'merah' : 'kuning')) ?>
      <?php else: ?>
        <?= lencana('Kosong', 'abu') ?>
      <?php endif; ?>
    </div>
    <?php if ($judul): ?>
      <p class="judul-skripsi"><?= e($judul['judul']) ?></p>
      <?php if ($judul['abstrak']): ?>
        <div class="kartu-sub">
          <small class="text-label" style="display:block; font-size:11px; font-weight:600; color:var(--on-surface-variant); text-transform:uppercase; margin-bottom:4px;">Abstrak Ringkas</small>
          <p style="font-size:13.5px; color:var(--on-surface); line-height:1.55;"><?= e($judul['abstrak']) ?></p>
        </div>
      <?php endif; ?>
      <dl class="rincian" style="margin-top:0;">
        <dt>Bidang minat</dt><dd><?= e($judul['bidang_minat'] ?: '-') ?></dd>
        <dt>Pembimbing</dt><dd><strong><?= e($judul['nama_pembimbing'] ?? 'Belum ditetapkan') ?></strong></dd>
        <dt>Diajukan</dt><dd class="tabular-nums"><?= e(tanggal_id($judul['diajukan_at'], true)) ?></dd>
        <?php if ($judul['proposal_path']): ?>
          <dt>Proposal</dt><dd><a class="btn btn-garis btn-sm" href="<?= e(url_berkas($judul['proposal_path'])) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">visibility</span><span>Lihat PDF</span></a></dd>
        <?php endif; ?>
      </dl>
      <?php if ($judul['status'] === 'ditolak' && $judul['alasan_penolakan']): ?>
        <div class="alert alert-galat">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">error</span>
          <span>Alasan penolakan: <?= e($judul['alasan_penolakan']) ?></span>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p class="redup">Belum ada pengajuan judul. Silakan isi formulir di samping untuk mengajukan judul skripsi.</p>
    <?php endif; ?>
  </section>

  <section class="kartu">
    <?php if ($judul && $judul['status'] === 'disetujui'): ?>
      <h2 class="judul-kartu">Ajukan perubahan redaksi judul</h2>
      <p class="redup" style="font-size:13px; margin-bottom:14px;">Perbaikan redaksi menjaga dosen pembimbing, logbook bimbingan, dan progres bab tetap utuh.</p>
      <?php if ($perubahanAktif):
          [$lblUbah, $varUbah] = label_status_perubahan_judul($perubahanAktif['status']);
      ?>
        <div class="alert alert-info" style="margin-bottom:12px;">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">hourglass_top</span>
          <span>Pengajuan perubahan judul Anda sedang berstatus <strong><?= e($lblUbah) ?></strong>.</span>
        </div>
        <dl class="rincian" style="margin-top:0;">
          <dt>Usulan judul baru</dt><dd><strong><?= e($perubahanAktif['judul_baru']) ?></strong></dd>
          <dt>Bidang baru</dt><dd><?= e($perubahanAktif['bidang_baru'] ?: '-') ?></dd>
          <dt>Alasan</dt><dd><?= e($perubahanAktif['alasan']) ?></dd>
          <dt>Status</dt><dd><?= lencana($lblUbah, $varUbah) ?></dd>
        </dl>
      <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="ubah_judul">
          <label for="judul_baru" style="margin-top:0;">Usulan judul baru</label>
          <input type="text" id="judul_baru" name="judul_baru" required minlength="10" maxlength="255" placeholder="Tulis redaksi judul baru (minimal 10 karakter)">

          <label for="bidang_baru">Bidang minat</label>
          <input type="text" id="bidang_baru" name="bidang_baru" maxlength="100" value="<?= e($judul['bidang_minat'] ?? '') ?>" placeholder="Tetap atau sesuaikan bidang minat">

          <label for="abstrak_baru">Pembaruan abstrak (opsional)</label>
          <textarea id="abstrak_baru" name="abstrak_baru" placeholder="Kosongkan jika abstrak tidak berubah, atau isi minimal 20 karakter untuk memperbarui..."></textarea>

          <label for="alasan_ubah">Alasan perubahan judul</label>
          <textarea id="alasan_ubah" name="alasan" required minlength="10" placeholder="Jelaskan alasan revisi redaksi judul (minimal 10 karakter)..."></textarea>

          <button type="submit" class="btn btn-utama btn-penuh">
            <span class="material-symbols-outlined" aria-hidden="true">edit_note</span>
            <span>Ajukan Perubahan Judul</span>
          </button>
        </form>
      <?php endif; ?>
    <?php elseif ($judul && $judul['status'] === 'menunggu'): ?>
      <h2 class="judul-kartu">Ajukan judul baru</h2>
      <div class="alert alert-info">
        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">info</span>
        <span>Pengajuan judul Anda sedang menunggu verifikasi Admin. Pengajuan baru tersedia kembali jika ditolak, atau Anda dapat mengajukan revisi redaksi setelah judul disetujui.</span>
      </div>
    <?php else: ?>
      <h2 class="judul-kartu">Ajukan judul baru</h2>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="ajukan">
        <label for="judul" style="margin-top:0;">Judul skripsi</label>
        <input type="text" id="judul" name="judul" required minlength="10" maxlength="255" placeholder="Minimal 10 karakter">

        <label for="bidang_minat">Bidang minat</label>
        <input type="text" id="bidang_minat" name="bidang_minat" required maxlength="100" placeholder="Contoh: Machine Learning">

        <label for="abstrak">Abstrak singkat</label>
        <textarea id="abstrak" name="abstrak" required minlength="20" placeholder="Jelaskan latar belakang, metode, dan tujuan penelitian..."></textarea>

        <label for="proposal">Proposal awal (PDF, maksimal 5 MB)</label>
        <input type="file" id="proposal" name="proposal" accept="application/pdf" required>

        <button type="submit" class="btn btn-utama btn-penuh">
          <span class="material-symbols-outlined" aria-hidden="true">send</span>
          <span>Kirim Pengajuan Judul</span>
        </button>
      </form>
    <?php endif; ?>
  </section>
</div>

<?php if ($riwayatPerubahan): ?>
  <section class="kartu">
    <div class="toolbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu">Riwayat perubahan redaksi judul</h2>
        <span class="lencana lencana-abu tabular-nums"><?= count($riwayatPerubahan) ?> Riwayat</span>
      </div>
    </div>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Judul Sebelumnya</th>
            <th>Usulan Judul Baru</th>
            <th>Alasan</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($riwayatPerubahan as $pj):
              [$lblUbah, $varUbah] = label_status_perubahan_judul($pj['status']);
          ?>
            <tr>
              <td class="tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($pj['created_at'], true)) ?></td>
              <td><?= e($pj['judul_lama']) ?></td>
              <td>
                <strong><?= e($pj['judul_baru']) ?></strong>
                <?php if (!empty($pj['bidang_baru']) && $pj['bidang_baru'] !== $pj['bidang_lama']): ?>
                  <br><small class="redup">Bidang: <?= e($pj['bidang_baru']) ?></small>
                <?php endif; ?>
              </td>
              <td><?= e($pj['alasan']) ?></td>
              <td>
                <?= lencana($lblUbah, $varUbah) ?>
                <?php if ($pj['status'] === 'ditolak' && !empty($pj['catatan_penolak'])): ?>
                  <br><small class="redup"><?= e($pj['catatan_penolak']) ?></small>
                <?php elseif ($pj['status'] === 'disetujui' && !empty($pj['diputuskan_at'])): ?>
                  <br><small class="redup"><?= e(tanggal_id($pj['diputuskan_at'], true)) ?></small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
