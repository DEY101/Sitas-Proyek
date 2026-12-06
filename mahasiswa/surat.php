<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/template-helper.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();
pastikan_file_template($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $templateId = (int) ($_POST['template_id'] ?? 0);
    $stTpl = $pdo->prepare('SELECT id, nama FROM master_template WHERE id = ?');
    $stTpl->execute([$templateId]);
    $tpl = $stTpl->fetch();
    if (!$tpl) {
        flash('galat', 'Dokumen yang dipilih tidak ditemukan.');
        redirect('mahasiswa/surat.php');
    }
    $jenis = (string) $tpl['nama'];

    $judulId = null;
    $st = $pdo->prepare("SELECT id FROM judul_skripsi
                         WHERE mahasiswa_id = ? AND status = 'disetujui'
                         ORDER BY id DESC LIMIT 1");
    $st->execute([$uid]);
    $judul = $st->fetch();
    if ($judul) {
        $judulId = (int) $judul['id'];
    }

    $st = $pdo->prepare("SELECT id FROM surat
                         WHERE pemohon_id = ? AND template_id = ? AND status = 'menunggu'
                         LIMIT 1");
    $st->execute([$uid, $templateId]);
    if ($st->fetch()) {
        flash('info', 'Anda masih memiliki pengajuan dokumen ini yang menunggu proses.');
        redirect('mahasiswa/surat.php');
    }

    $file = $_FILES['dokumen'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || empty($file['name'])) {
        flash('galat', 'Dokumen pendukung wajib diunggah dalam format PDF.');
        redirect('mahasiswa/surat.php');
    }

    $tipe = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $tipe ? finfo_file($tipe, $file['tmp_name']) : '';
    if ($tipe) {
        finfo_close($tipe);
    }
    if ($mime !== 'application/pdf' || $file['size'] > MAKS_UKURAN_UPLOAD) {
        flash('galat', 'Dokumen harus PDF dengan ukuran maksimal 5 MB.');
        redirect('mahasiswa/surat.php');
    }

    $namaFile = 'surat-' . $uid . '-' . bin2hex(random_bytes(6)) . '.pdf';
    $relPath  = 'storage/surat/' . $namaFile;
    $tujuan   = __DIR__ . '/../' . $relPath;
    if (!is_dir(dirname($tujuan))) {
        mkdir(dirname($tujuan), 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        flash('galat', 'Dokumen tidak berhasil disimpan.');
        redirect('mahasiswa/surat.php');
    }

    $st = $pdo->prepare('INSERT INTO surat (template_id, jenis, judul_id, pemohon_id, file_path, status)
                         VALUES (?, ?, ?, ?, ?, "menunggu")');
    $st->execute([$templateId, $jenis, $judulId, $uid, $relPath]);

    $adminIds = $pdo->query("SELECT u.id FROM users u JOIN user_roles r ON r.user_id = u.id
                             WHERE r.role = 'admin' AND u.aktif = 1")->fetchAll();
    foreach ($adminIds as $admin) {
        kirim_notifikasi((int) $admin['id'], 'Ada pengajuan surat baru dari mahasiswa.', 'admin/surat.php');
    }
    audit_log($uid, 'AJUKAN_SURAT', 'Mengajukan surat jenis ' . $jenis);
    flash('sukses', 'Pengajuan surat berhasil dikirim.');
    redirect('mahasiswa/surat.php');
}

$st = $pdo->prepare("SELECT s.*, j.judul, t.nama AS nama_template
                     FROM surat s
                     LEFT JOIN judul_skripsi j ON j.id = s.judul_id
                     LEFT JOIN master_template t ON t.id = s.template_id
                     WHERE s.pemohon_id = ? ORDER BY s.created_at DESC");
$st->execute([$uid]);
$surat = $st->fetchAll();

$templates = $pdo->query('SELECT * FROM master_template ORDER BY nama')->fetchAll();

$totalSurat = count($surat);
$suratTerbit = count(array_filter($surat, fn($s) => $s['status'] === 'terbit'));
$suratMenunggu = count(array_filter($surat, fn($s) => $s['status'] === 'menunggu'));

$judulHalaman = 'Surat & Template';
$subjudulHalaman = 'Ajukan surat keterangan akademik resmi dan pantau nomor penerbitan dari program studi.';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Total Pengajuan', $totalSurat, 'Riwayat permohonan surat', 'folder_open') ?>
  <?= kartu_statistik('Surat Terbit', $suratTerbit, 'Sudah bernomor resmi', 'qr_code_2', 'primary') ?>
  <?= kartu_statistik('Menunggu Proses', $suratMenunggu, 'Dalam antrean Admin Prodi', 'hourglass_top') ?>
</section>

<div class="dua-kolom" style="align-items:stretch;">
  <section class="kartu" style="display:flex; flex-direction:column; justify-content:space-between; gap:14px;">
    <div>
      <h2 class="judul-kartu">Ajukan surat</h2>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label for="jenis-surat" style="margin-top:0;">Jenis dokumen</label>
        <select id="jenis-surat" name="template_id" required>
          <option value="">Pilih dokumen</option>
          <?php foreach ($templates as $t): ?>
            <option value="<?= (int) $t['id'] ?>"><?= e($t['nama']) ?></option>
          <?php endforeach; ?>
        </select>
        <label for="dokumen-surat">Lampiran dokumen (PDF, maksimal 5 MB)</label>
        <input type="file" id="dokumen-surat" name="dokumen" accept="application/pdf" required>
        <button type="submit" class="btn btn-utama btn-penuh">
          <span class="material-symbols-outlined" aria-hidden="true">send</span>
          <span>Kirim Pengajuan Surat</span>
        </button>
      </form>
    </div>
    <p class="redup" style="font-size:12px;">Dokumen yang disetujui Admin akan memperoleh nomor surat resmi secara otomatis.</p>
  </section>

  <section class="kartu" style="display:flex; flex-direction:column; gap:14px;">
    <div class="toolbar">
      <div style="display:flex; align-items:center; gap:10px;">
        <h2 class="judul-kartu">Riwayat surat</h2>
        <span class="lencana lencana-abu tabular-nums"><?= $totalSurat ?> Surat</span>
      </div>
      <div class="table-search">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input type="search" data-table-search="" placeholder="Cari nomor atau jenis...">
      </div>
    </div>
    <?php if ($surat): ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead><tr><th>Jenis</th><th>Status</th><th>Nomor</th><th>Berkas</th><th>Tanggal</th></tr></thead>
          <tbody>
            <?php foreach ($surat as $s): ?>
              <tr>
                <td><strong><?= e(label_dokumen_surat($s)) ?></strong></td>
                <td><?= lencana(ucfirst(str_replace('_', ' ', $s['status'])), $s['status'] === 'terbit' ? 'hijau' : ($s['status'] === 'ditolak' ? 'merah' : 'kuning')) ?></td>
                <td class="mono tabular-nums"><?= e($s['nomor'] ?: '-') ?></td>
                <td>
                  <?php if (!empty($s['file_path'])): ?>
                    <a class="btn btn-garis btn-sm" href="<?= e(url_berkas($s['file_path'])) ?>" target="_blank" rel="noopener">
                      <span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">visibility</span>
                      <span>Lihat PDF</span>
                    </a>
                  <?php else: ?>
                    <span class="redup">-</span>
                  <?php endif; ?>
                </td>
                <td class="tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($s['created_at'], true)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:12px; flex:1; justify-content:space-between;">
        <p class="redup">Belum ada pengajuan surat.</p>
        <div class="kartu-sub" style="display:flex; flex-direction:column; gap:6px;">
          <strong style="font-size:13.5px;">Alur Pengajuan Dokumen</strong>
          <small class="redup">1. Buka atau unduh template resmi yang sesuai pada daftar di bawah.</small>
          <small class="redup">2. Lengkapi berkas dan simpan dalam format PDF (maksimal 5 MB).</small>
          <small class="redup">3. Pilih jenis dokumen di formulir samping, unggah PDF, lalu tunggu verifikasi dan penerbitan nomor oleh Admin Prodi.</small>
        </div>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Template Dokumen Resmi</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($templates) ?> Template</span>
    </div>
    <div class="table-search">
      <span class="material-symbols-outlined" aria-hidden="true">search</span>
      <input type="search" data-table-search="#tabelTemplateMhs" placeholder="Cari template...">
    </div>
  </div>
  <?php if ($templates): ?>
    <div class="tabel-bungkus">
      <table class="tabel" id="tabelTemplateMhs">
        <thead><tr><th>Nama Template</th><th>Format</th><th style="text-align:right;">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($templates as $t):
              $ext = strtoupper(pathinfo((string) ($t['file_path'] ?? 'pdf'), PATHINFO_EXTENSION) ?: 'PDF');
          ?>
            <tr>
              <td><strong><?= e($t['nama']) ?></strong></td>
              <td><span class="lencana lencana-biru mono"><?= e($ext) ?></span></td>
              <td style="text-align:right; white-space:nowrap;">
                <?php if (!empty($t['file_path'])): ?>
                  <div class="aksi-baris" style="justify-content:flex-end;">
                    <a class="icon-btn-circle" style="width:34px; height:34px;" href="<?= e(url_berkas($t['file_path'])) ?>" target="_blank" rel="noopener" title="Buka dokumen" aria-label="Buka <?= e($t['nama']) ?>">
                      <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">visibility</span>
                    </a>
                    <a class="icon-btn-circle" style="width:34px; height:34px;" href="<?= e(url_berkas($t['file_path']) . '&download=1') ?>" title="Unduh dokumen" aria-label="Unduh <?= e($t['nama']) ?>">
                      <span class="material-symbols-outlined" aria-hidden="true" style="font-size:17px;">download</span>
                    </a>
                  </div>
                <?php else: ?>
                  <span class="redup">Belum tersedia</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Belum ada template dokumen tersedia.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
