<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sidang-helper.php';
wajib_peran('admin');

$pdo = db();
pastikan_tabel_sidang_berkas($pdo);
$daftarJenisBerkas = daftar_jenis_berkas_sidang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sidangId = (int) ($_POST['sidang_id'] ?? 0);
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');

    $st = $pdo->prepare("SELECT s.*, j.mahasiswa_id, j.judul
                         FROM sidang s JOIN judul_skripsi j ON j.id = s.judul_id
                         WHERE s.id = ?");
    $st->execute([$sidangId]);
    $sidang = $st->fetch();

    if (!$sidang) {
        flash('galat', 'Pendaftaran sidang tidak ditemukan.');
        redirect('admin/berkas.php');
    }

    if ($aksi === 'kembalikan') {
        if (in_array($sidang['status'], ['terjadwal', 'dinilai'], true)) {
            flash('galat', 'Sidang yang sudah terjadwal atau dinilai tidak dapat dikembalikan.');
            redirect('admin/berkas.php');
        }
        $alasan = trim((string) ($_POST['alasan_kembali'] ?? ''));
        if (mb_strlen($alasan) < 10) {
            flash('galat', 'Alasan pengembalian berkas wajib diisi minimal 10 karakter.');
            redirect('admin/berkas.php');
        }
        $pdo->prepare("UPDATE sidang SET status = 'berkas_dikembalikan', alasan_kembali = ? WHERE id = ?")
            ->execute([$alasan, $sidangId]);
        kirim_notifikasi((int) $sidang['mahasiswa_id'], 'Berkas pendaftaran sidang Anda dikembalikan Admin: ' . $alasan, 'mahasiswa/sidang.php');
        audit_log(pengguna_login()['id'], 'KEMBALIKAN_BERKAS', 'Sidang ID ' . $sidangId . ' dikembalikan: ' . $alasan);
        flash('sukses', 'Berkas dikembalikan ke mahasiswa dengan catatan perbaikan.');
        redirect('admin/berkas.php');
    }

    $terunggah = berkas_sidang_terunggah($pdo, $sidangId);
    $checklist = [];
    foreach ($daftarJenisBerkas as $jenisKey => $meta) {
        $dipilih = isset($_POST[$meta['kolom']]);
        if ($dipilih && empty($terunggah[$jenisKey])) {
            flash('galat', $meta['judul'] . ' belum diunggah oleh mahasiswa sehingga belum dapat disetujui.');
            redirect('admin/berkas.php');
        }
        $checklist[$meta['kolom']] = $dipilih;
    }

    $lengkap = count(array_filter($checklist)) === count($checklist)
        && (int) $sidang['persetujuan_dosen'] === 1;
    if (!$sidang['persetujuan_dosen'] && count(array_filter($checklist)) === count($checklist)) {
        flash('galat', 'Seluruh berkas tercentang, tetapi dosen pembimbing belum menyetujui maju sidang.');
        redirect('admin/berkas.php');
    }

    $statusBaru = in_array($sidang['status'], ['terjadwal', 'dinilai'], true)
        ? $sidang['status']
        : ($lengkap ? 'berkas_lengkap' : 'didaftarkan');

    $st = $pdo->prepare('UPDATE sidang SET chk_transkrip = ?, chk_surat_penelitian = ?,
                                chk_naskah = ?, chk_formulir = ?, chk_pinjaman = ?,
                                status = ?, alasan_kembali = NULL
                         WHERE id = ?');
    $st->execute([
        (int) $checklist['chk_transkrip'],
        (int) $checklist['chk_surat_penelitian'],
        (int) $checklist['chk_naskah'],
        (int) $checklist['chk_formulir'],
        (int) $checklist['chk_pinjaman'],
        $statusBaru,
        $sidangId,
    ]);

    kirim_notifikasi((int) $sidang['mahasiswa_id'],
        $lengkap ? 'Seluruh berkas sidang Anda telah disetujui dan dinyatakan lengkap oleh Admin.' : 'Status verifikasi berkas sidang Anda telah diperbarui Admin.',
        'mahasiswa/sidang.php');
    audit_log(pengguna_login()['id'], 'VERIFIKASI_BERKAS', 'Sidang ID ' . $sidangId . ' berstatus ' . $statusBaru);
    flash('sukses', $lengkap ? 'Berkas disetujui lengkap dan siap dijadwalkan.' : 'Checklist berkas berhasil diperbarui.');
    redirect('admin/berkas.php');
}

$st = $pdo->query("SELECT s.*, j.judul, u.nama AS nama_mahasiswa, u.nim_nidn
                   FROM sidang s JOIN judul_skripsi j ON j.id = s.judul_id
                   JOIN users u ON u.id = j.mahasiswa_id
                   WHERE s.jenis = 'proposal'
                   ORDER BY s.status IN ('didaftarkan','berkas_dikembalikan') DESC, s.created_at DESC");
$daftar = $st->fetchAll();

$berkasPerSidang = [];
foreach ($pdo->query('SELECT sidang_id, jenis, file_path FROM sidang_berkas') as $sb) {
    $berkasPerSidang[(int) $sb['sidang_id']][(string) $sb['jenis']] = (string) $sb['file_path'];
}

$berkasMenungguCount = count(array_filter($daftar, fn($s) => in_array($s['status'], ['didaftarkan', 'berkas_dikembalikan'], true)));
$berkasLengkapCount  = count(array_filter($daftar, fn($s) => !in_array($s['status'], ['didaftarkan', 'berkas_dikembalikan'], true)));

$judulHalaman = 'Berkas & Bebas Pustaka';
$subjudulHalaman = 'Verifikasi kelengkapan 5 prasyarat administrasi dan bebas tanggungan perpustakaan sebelum penjadwalan sidang.';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Perlu Verifikasi', $berkasMenungguCount, 'Pendaftaran sidang menunggu checklist TU', 'folder_check', $berkasMenungguCount > 0 ? 'primary' : '') ?>
  <?= kartu_statistik('Berkas Lengkap', $berkasLengkapCount, 'Siap atau sudah dijadwalkan penguji', 'verified', 'secondary') ?>
</section>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Pemeriksaan berkas sidang proposal</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($daftar) ?> Pendaftaran</span>
    </div>
    <div class="table-search">
      <span class="material-symbols-outlined" aria-hidden="true">search</span>
      <input type="search" data-table-search="" placeholder="Cari mahasiswa atau NIM...">
    </div>
  </div>
  <?php if ($daftar): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Persetujuan dosen</th><th>Checklist</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($daftar as $s):
              $berkasMhs = $berkasPerSidang[(int) $s['id']] ?? [];
              $varianStatus = match ($s['status']) {
                  'berkas_lengkap', 'terjadwal', 'dinilai' => 'hijau',
                  'berkas_dikembalikan' => 'merah',
                  default => 'kuning',
              };
          ?>
            <tr>
              <td>
                <strong><?= e($s['nama_mahasiswa']) ?></strong><br>
                <small class="mono redup"><?= e($s['nim_nidn'] ?: '-') ?></small>
              </td>
              <td>
                <?= e($s['judul']) ?><br>
                <small class="redup tabular-nums"><?= count($berkasMhs) ?> / <?= count($daftarJenisBerkas) ?> dokumen diunggah</small>
              </td>
              <td><?= lencana($s['persetujuan_dosen'] ? 'Disetujui' : 'Belum', $s['persetujuan_dosen'] ? 'hijau' : 'kuning') ?></td>
              <td>
                <form method="post" class="checklist-berkas" style="align-items:flex-start;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="sidang_id" value="<?= (int) $s['id'] ?>">
                  <input type="hidden" name="aksi" value="simpan">
                  <?php foreach ($daftarJenisBerkas as $jenisKey => $meta):
                      $namaKolom = $meta['kolom'];
                      $fileUrl = !empty($berkasMhs[$jenisKey]) ? url_berkas($berkasMhs[$jenisKey]) : null;
                  ?>
                    <div class="checklist-item" style="display:flex; align-items:center; justify-content:space-between; gap:8px; width:100%;">
                      <label style="display:inline-flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                        <input type="checkbox" name="<?= e($namaKolom) ?>" <?= $s[$namaKolom] ? 'checked' : '' ?>>
                        <span><?= e($meta['singkat']) ?></span>
                      </label>
                      <?php if ($fileUrl): ?>
                        <a class="btn btn-garis btn-sm" href="<?= e($fileUrl) ?>" target="_blank" rel="noopener">
                          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:14px;">visibility</span>
                          <span>Lihat PDF</span>
                        </a>
                      <?php else: ?>
                        <small class="redup">Belum diunggah</small>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                  <button type="submit" class="btn btn-utama btn-sm" style="margin-top:4px;">Simpan &amp; Setujui</button>
                </form>
                <?php if (!in_array($s['status'], ['terjadwal', 'dinilai'], true)): ?>
                  <details class="aksi-verifikasi" style="margin-top:8px;">
                    <summary class="btn btn-garis btn-sm">Kembalikan berkas</summary>
                    <div class="panel-verifikasi">
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="sidang_id" value="<?= (int) $s['id'] ?>">
                        <input type="hidden" name="aksi" value="kembalikan">
                        <label for="kembali-<?= (int) $s['id'] ?>">Catatan perbaikan untuk mahasiswa</label>
                        <textarea id="kembali-<?= (int) $s['id'] ?>" name="alasan_kembali" minlength="10" required placeholder="Sebutkan berkas yang kurang atau perlu diperbaiki..."></textarea>
                        <button type="submit" class="btn btn-bahaya btn-sm">Kembalikan</button>
                      </form>
                    </div>
                  </details>
                <?php endif; ?>
              </td>
              <td>
                <?= lencana(ucfirst(str_replace('_', ' ', $s['status'])), $varianStatus) ?>
                <?php if ($s['status'] === 'berkas_dikembalikan' && !empty($s['alasan_kembali'])): ?>
                  <br><small class="redup"><?= e($s['alasan_kembali']) ?></small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Belum ada pendaftaran sidang proposal.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
