<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/template-helper.php';
wajib_peran('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $suratId = (int) ($_POST['surat_id'] ?? 0);
    $aksi = (string) ($_POST['aksi'] ?? '');

    $st = $pdo->prepare('SELECT s.*, u.nama AS nama_mahasiswa
                         FROM surat s JOIN users u ON u.id = s.pemohon_id
                         WHERE s.id = ?');
    $st->execute([$suratId]);
    $surat = $st->fetch();

    if (!$surat || $surat['status'] !== 'menunggu') {
        flash('galat', 'Pengajuan surat tidak ditemukan atau sudah diproses.');
        redirect('admin/surat.php');
    }

    if ($aksi === 'ditolak') {
        $st = $pdo->prepare("UPDATE surat SET status = 'ditolak' WHERE id = ?");
        $st->execute([$suratId]);
        kirim_notifikasi((int) $surat['pemohon_id'], 'Pengajuan surat Anda ditolak oleh Admin.', 'mahasiswa/surat.php');
        audit_log(pengguna_login()['id'], 'TOLAK_SURAT', 'Menolak surat ID ' . $suratId);
        flash('sukses', 'Pengajuan surat ditolak.');
    } elseif ($aksi === 'terbit') {
        $tahun = (int) date('Y');
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT COALESCE(MAX(nomor_urut), 0)
                                 FROM surat WHERE jenis = ? AND tahun = ? AND status = 'terbit'");
            $st->execute([$surat['jenis'], $tahun]);
            $nomorUrut = (int) $st->fetchColumn() + 1;

            $nomor = $nomorUrut . '/' . kode_dokumen_surat((string) $surat['jenis']) . '/SITAS/' . $tahun;
            $qrToken = bin2hex(random_bytes(24));

            $st = $pdo->prepare("UPDATE surat
                                 SET status = 'terbit', nomor_urut = ?, tahun = ?, nomor = ?,
                                     qr_token = ?, diterbitkan_at = NOW()
                                 WHERE id = ?");
            $st->execute([$nomorUrut, $tahun, $nomor, $qrToken, $suratId]);

            kirim_notifikasi((int) $surat['pemohon_id'], 'Surat Anda telah diterbitkan dengan nomor ' . $nomor . '.', 'mahasiswa/surat.php');
            audit_log(pengguna_login()['id'], 'TERBIT_SURAT', 'Menerbitkan surat ID ' . $suratId . ' nomor ' . $nomor);
            $pdo->commit();
            flash('sukses', 'Surat diterbitkan dengan nomor ' . $nomor . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('galat', 'Surat gagal diterbitkan.');
        }
    } else {
        flash('galat', 'Tindakan surat tidak dikenali.');
    }

    redirect('admin/surat.php');
}

$statusFilter = (string) ($_GET['status'] ?? 'menunggu');
$statusValid = ['menunggu', 'terbit', 'ditolak', 'semua'];
if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = 'menunggu';
}

$sql = 'SELECT s.*, u.nama AS nama_mahasiswa, u.nim_nidn, j.judul, t.nama AS nama_template
        FROM surat s JOIN users u ON u.id = s.pemohon_id
        LEFT JOIN judul_skripsi j ON j.id = s.judul_id
        LEFT JOIN master_template t ON t.id = s.template_id';
$params = [];
if ($statusFilter !== 'semua') {
    $sql .= ' WHERE s.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY s.created_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$surat = $st->fetchAll();

$judulHalaman = 'Antrean Surat';
$subjudulHalaman = 'Proses permohonan surat akademik dan terbitkan penomoran sekuensial otomatis (BR-12).';
require __DIR__ . '/../includes/header.php';
?>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Antrean pengajuan surat</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($surat) ?> Surat</span>
    </div>
    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
      <nav class="segmented-tabs" aria-label="Filter status surat">
        <?php foreach (['menunggu' => 'Menunggu', 'terbit' => 'Terbit', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $val => $lbl): ?>
          <a href="<?= e(url('admin/surat.php?status=' . $val)) ?>" class="segmented-tab <?= $statusFilter === $val ? 'aktif' : '' ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="table-search">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input type="search" data-table-search="" placeholder="Cari pemohon atau nomor...">
      </div>
    </div>
  </div>

  <?php if ($surat): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead><tr><th>Pemohon</th><th>Surat</th><th>Keterangan</th><th>Status</th><th>Aksi / Nomor</th></tr></thead>
        <tbody>
          <?php foreach ($surat as $s): ?>
            <tr>
              <td><strong><?= e($s['nama_mahasiswa']) ?></strong><br><small class="mono redup"><?= e($s['nim_nidn'] ?: '-') ?></small></td>
              <td>
                <strong><?= e(label_dokumen_surat($s)) ?></strong>
                <?php if (!empty($s['file_path'])): ?>
                  <br><a class="btn btn-garis btn-sm" style="margin-top:6px;" href="<?= e(url_berkas($s['file_path'])) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">visibility</span><span>Lihat PDF</span></a>
                <?php endif; ?>
              </td>
              <td><?= e($s['judul'] ?: '-') ?><br><small class="tabular-nums redup"><?= e(tanggal_id($s['created_at'], true)) ?></small></td>
              <td><?= lencana(ucfirst(str_replace('_', ' ', $s['status'])), $s['status'] === 'terbit' ? 'hijau' : ($s['status'] === 'ditolak' ? 'merah' : 'kuning')) ?></td>
              <td>
                <?php if ($s['status'] === 'menunggu'): ?>
                  <form method="post" class="aksi-baris">
                    <?= csrf_field() ?>
                    <input type="hidden" name="surat_id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" name="aksi" value="terbit" class="btn btn-utama btn-sm">Terbitkan</button>
                    <button type="submit" name="aksi" value="ditolak" class="btn btn-bahaya btn-sm">Tolak</button>
                  </form>
                <?php else: ?>
                  <span class="mono"><?= e($s['nomor'] ?: '-') ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Tidak ada pengajuan surat pada status ini.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
