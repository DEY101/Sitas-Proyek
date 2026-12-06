<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('mahasiswa');

$uid = pengguna_login()['id'];
$pdo = db();

$st = $pdo->prepare("SELECT j.*, d.nama AS nama_pembimbing
                     FROM judul_skripsi j LEFT JOIN users d ON d.id = j.pembimbing_id
                     WHERE j.mahasiswa_id = ? AND j.status = 'disetujui'
                     ORDER BY j.id DESC LIMIT 1");
$st->execute([$uid]);
$judul = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$judul) {
        flash('galat', 'Judul skripsi belum disetujui sehingga logbook belum tersedia.');
        redirect('mahasiswa/logbook.php');
    }

    $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
    $topik = trim((string) ($_POST['topik'] ?? ''));
    $uraian = trim((string) ($_POST['uraian'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || mb_strlen($topik) < 5) {
        flash('galat', 'Tanggal dan topik bimbingan wajib diisi dengan benar.');
        redirect('mahasiswa/logbook.php');
    }

    $st = $pdo->prepare('INSERT INTO logbook (judul_id, tanggal, topik, uraian, status)
                         VALUES (?, ?, ?, ?, "menunggu_dosen")');
    $st->execute([$judul['id'], $tanggal, $topik, $uraian]);
    $logId = (int) $pdo->lastInsertId();

    kirim_notifikasi((int) $judul['pembimbing_id'], 'Mahasiswa mengirim catatan logbook baru: ' . $topik . '.', 'dosen/logbook.php');
    audit_log($uid, 'TAMBAH_LOGBOOK', 'Menambah logbook ID ' . $logId);
    flash('sukses', 'Catatan bimbingan berhasil dikirim kepada dosen pembimbing.');
    redirect('mahasiswa/logbook.php');
}

$daftar = [];
if ($judul) {
    $st = $pdo->prepare('SELECT * FROM logbook WHERE judul_id = ? ORDER BY tanggal DESC, id DESC');
    $st->execute([$judul['id']]);
    $daftar = $st->fetchAll();
}

$tervalidasi = count(array_filter($daftar, fn($l) => $l['status'] === 'tervalidasi'));
$menunggu    = count(array_filter($daftar, fn($l) => $l['status'] !== 'tervalidasi'));
$persenBimbingan = min(100, (int) round(($tervalidasi / max(1, MIN_BIMBINGAN)) * 100));

$judulHalaman = 'Logbook Bimbingan';
$subjudulHalaman = 'Catat sesi konsultasi bimbingan dan pantau validasi dosen pembimbing (minimal ' . MIN_BIMBINGAN . ' sesi).';
if ($judul && $tervalidasi >= MIN_BIMBINGAN) {
    $aksiHeaderHtml = '<a class="btn btn-utama" href="' . e(url('mahasiswa/sidang.php')) . '">'
        . '<span class="material-symbols-outlined" aria-hidden="true">event_available</span>'
        . '<span>Daftar Sidang Proposal</span></a>';
}
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$judul): ?>
  <section class="kartu">
    <div class="alert alert-info">
      <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">info</span>
      <span>Logbook bimbingan tersedia setelah judul skripsi Anda disetujui dan dosen pembimbing ditetapkan.</span>
    </div>
  </section>
<?php else: ?>
  <section class="grid-stat">
    <?= kartu_statistik('Bimbingan Tervalidasi', $tervalidasi . ' / ' . MIN_BIMBINGAN, $persenBimbingan . '% menuju syarat sidang', 'fact_check', 'primary') ?>
    <?= kartu_statistik('Menunggu / Revisi', $menunggu, 'Catatan belum selesai divalidasi', 'pending_actions') ?>
    <?= kartu_statistik('Pembimbing Aktif', $judul['nama_pembimbing'] ?? '-', 'Dosen pembimbing utama', 'supervisor_account', 'secondary') ?>
  </section>

  <section class="kartu" style="padding:18px 24px; display:flex; flex-direction:column; gap:10px;">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
      <strong style="font-size:14px;">Progres Syarat Maju Sidang (BR-03)</strong>
      <span class="lencana <?= $tervalidasi >= MIN_BIMBINGAN ? 'lencana-hijau' : 'lencana-kuning' ?> tabular-nums"><?= $persenBimbingan ?>%</span>
    </div>
    <div class="progress-track">
      <div class="progress-fill <?= $tervalidasi >= MIN_BIMBINGAN ? 'hijau' : '' ?>" style="width: <?= $persenBimbingan ?>%;"></div>
    </div>
  </section>

  <div class="dua-kolom" style="align-items:stretch;">
    <section class="kartu" style="display:flex; flex-direction:column; justify-content:space-between; gap:14px;">
      <div>
        <h2 class="judul-kartu">Tambah catatan bimbingan</h2>
        <form method="post">
          <?= csrf_field() ?>
          <label for="tanggal" style="margin-top:0;">Tanggal bimbingan</label>
          <input type="date" id="tanggal" name="tanggal" required value="<?= date('Y-m-d') ?>">
          <label for="topik">Topik</label>
          <input type="text" id="topik" name="topik" required minlength="5" maxlength="200" placeholder="Contoh: Perbaikan metode penelitian Bab 3">
          <label for="uraian">Uraian bimbingan</label>
          <textarea id="uraian" name="uraian" required minlength="10" placeholder="Ringkas hasil diskusi dan rencana tindak lanjut..."></textarea>
          <button type="submit" class="btn btn-utama btn-penuh">
            <span class="material-symbols-outlined" aria-hidden="true">send</span>
            <span>Kirim Catatan Bimbingan</span>
          </button>
        </form>
      </div>
      <p class="redup" style="font-size:12px;">Catatan bimbingan yang divalidasi pembimbing dihitung untuk syarat maju sidang.</p>
    </section>

    <section class="kartu" style="display:flex; flex-direction:column; justify-content:space-between; gap:14px;">
      <div>
      <div class="toolbar">
        <div style="display:flex; align-items:center; gap:10px;">
          <h2 class="judul-kartu">Riwayat bimbingan</h2>
          <span class="lencana lencana-abu tabular-nums"><?= count($daftar) ?> Sesi</span>
        </div>
        <div class="table-search">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input type="search" id="logbookSearch" placeholder="Cari topik atau catatan...">
        </div>
      </div>
      <?php if ($daftar): ?>
        <div class="tabel-bungkus">
          <table class="tabel">
            <thead><tr><th>ID</th><th>Tanggal</th><th>Topik &amp; Uraian</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($daftar as $l): ?>
                <tr>
                  <td class="mono tabular-nums" style="white-space:nowrap;">LOG-<?= str_pad((string) $l['id'], 3, '0', STR_PAD_LEFT) ?></td>
                  <td class="tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($l['tanggal'])) ?></td>
                  <td>
                    <strong><?= e($l['topik']) ?></strong><br>
                    <small class="redup"><?= e($l['uraian']) ?></small>
                    <?php if ($l['catatan_dosen']): ?>
                      <br><small style="color:var(--primary); font-weight:500;">Catatan dosen: <?= e($l['catatan_dosen']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td><?= lencana(ucfirst(str_replace('_', ' ', $l['status'])), $l['status'] === 'tervalidasi' ? 'hijau' : ($l['status'] === 'perlu_revisi' ? 'merah' : 'kuning')) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="redup">Belum ada catatan bimbingan.</p>
      <?php endif; ?>
      </div>
      <?php $sisaBimbingan = max(0, MIN_BIMBINGAN - $tervalidasi); ?>
      <div class="kartu-sub" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <div>
          <strong style="display:block; font-size:13.5px;">Target Minimal Bimbingan</strong>
          <small class="redup">
            <?= $sisaBimbingan > 0
                ? 'Butuh ' . $sisaBimbingan . ' sesi tervalidasi lagi sebelum mendaftar sidang proposal.'
                : 'Syarat minimal ' . MIN_BIMBINGAN . ' sesi bimbingan sudah terpenuhi.' ?>
          </small>
        </div>
        <a href="<?= e(url($sisaBimbingan > 0 ? 'mahasiswa/bab.php' : 'mahasiswa/sidang.php')) ?>" class="btn btn-garis btn-sm">
          <?= $sisaBimbingan > 0 ? 'Unggah Dokumen Bab' : 'Daftar Sidang' ?>
        </a>
      </div>
    </section>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
