<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/judul-helper.php';
wajib_peran('dosen');

$uid = pengguna_login()['id'];
$pdo = db();
pastikan_tabel_perubahan_judul($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perubahanId = (int) ($_POST['perubahan_id'] ?? 0);
    $aksi = (string) ($_POST['aksi'] ?? '');

    $st = $pdo->prepare("SELECT p.*, j.mahasiswa_id, u.nama AS nama_mahasiswa
                         FROM perubahan_judul p
                         JOIN judul_skripsi j ON j.id = p.judul_id
                         JOIN users u ON u.id = j.mahasiswa_id
                         WHERE p.id = ? AND j.pembimbing_id = ? AND j.status = 'disetujui'
                           AND p.status = 'menunggu_pembimbing'
                         LIMIT 1");
    $st->execute([$perubahanId, $uid]);
    $req = $st->fetch();

    if (!$req) {
        flash('galat', 'Permintaan perubahan judul tidak ditemukan atau sudah diproses.');
        redirect('dosen/bimbingan.php');
    }

    if ($aksi === 'setujui_ubah_judul') {
        $pdo->prepare("UPDATE perubahan_judul SET status = 'menunggu_admin', pemutus_id = ? WHERE id = ?")
            ->execute([$uid, $perubahanId]);

        $adminIds = $pdo->query("SELECT u.id FROM users u JOIN user_roles r ON r.user_id = u.id WHERE r.role = 'admin' AND u.aktif = 1")->fetchAll();
        foreach ($adminIds as $adm) {
            kirim_notifikasi((int) $adm['id'], 'Perubahan redaksi judul ' . $req['nama_mahasiswa'] . ' disetujui pembimbing dan menunggu verifikasi Admin.', 'admin/judul.php');
        }
        kirim_notifikasi((int) $req['mahasiswa_id'], 'Dosen pembimbing menyetujui usulan perubahan judul Anda dan meneruskannya ke Admin.', 'mahasiswa/judul.php');
        audit_log($uid, 'SETUJUI_UBAH_JUDUL_DOSEN', 'Menyetujui perubahan judul ID ' . $perubahanId);
        flash('sukses', 'Perubahan judul disetujui dan diteruskan ke Admin untuk verifikasi akhir.');
        redirect('dosen/bimbingan.php');
    }

    if ($aksi === 'tolak_ubah_judul') {
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        if (mb_strlen($catatan) < 10) {
            flash('galat', 'Alasan penolakan minimal 10 karakter.');
            redirect('dosen/bimbingan.php');
        }
        $pdo->prepare("UPDATE perubahan_judul
                       SET status = 'ditolak', catatan_penolak = ?, pemutus_id = ?, diputuskan_at = NOW()
                       WHERE id = ?")
            ->execute([$catatan, $uid, $perubahanId]);
        kirim_notifikasi((int) $req['mahasiswa_id'], 'Usulan perubahan judul Anda ditolak oleh dosen pembimbing: ' . $catatan, 'mahasiswa/judul.php');
        audit_log($uid, 'TOLAK_UBAH_JUDUL_DOSEN', 'Menolak perubahan judul ID ' . $perubahanId . ': ' . $catatan);
        flash('sukses', 'Permintaan perubahan judul ditolak.');
        redirect('dosen/bimbingan.php');
    }

    flash('galat', 'Tindakan tidak dikenali.');
    redirect('dosen/bimbingan.php');
}

$st = $pdo->prepare("SELECT p.*, u.nama AS nama_mahasiswa, u.nim_nidn
                     FROM perubahan_judul p
                     JOIN judul_skripsi j ON j.id = p.judul_id
                     JOIN users u ON u.id = j.mahasiswa_id
                     WHERE j.pembimbing_id = ? AND j.status = 'disetujui'
                       AND p.status = 'menunggu_pembimbing'
                     ORDER BY p.created_at ASC");
$st->execute([$uid]);
$permintaanUbah = $st->fetchAll();

$st = $pdo->prepare("SELECT j.id, j.judul, u.nama, u.nim_nidn,
                            (SELECT COUNT(*) FROM logbook l
                             WHERE l.judul_id = j.id AND l.status = 'tervalidasi') AS tervalidasi,
                            (SELECT COUNT(DISTINCT b.bab) FROM bab_dokumen b
                             WHERE b.judul_id = j.id AND b.status = 'disetujui') AS bab_ok,
                            (SELECT COUNT(*) FROM logbook l
                             WHERE l.judul_id = j.id AND l.status = 'menunggu_dosen') AS logbook_menunggu,
                            (SELECT COUNT(*) FROM bab_dokumen b
                             WHERE b.judul_id = j.id AND b.status = 'menunggu_dosen') AS bab_menunggu
                     FROM judul_skripsi j JOIN users u ON u.id = j.mahasiswa_id
                     WHERE j.pembimbing_id = ? AND j.status = 'disetujui'
                     ORDER BY u.nama");
$st->execute([$uid]);
$bimbingan = $st->fetchAll();

$judulHalaman = 'Mahasiswa Bimbingan';
$subjudulHalaman = 'Pantau progres bimbingan logbook, persetujuan bab, dan kesiapan maju sidang seluruh mahasiswa bimbingan.';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?= kartu_statistik('Mahasiswa Bimbingan', count($bimbingan), 'Judul yang sudah disetujui', 'groups', 'secondary') ?>
  <?= kartu_statistik('Siap Maju Sidang', count(array_filter($bimbingan, fn($b) => (int) $b['tervalidasi'] >= MIN_BIMBINGAN)), 'Minimal ' . MIN_BIMBINGAN . ' bimbingan tervalidasi', 'verified', 'primary') ?>
  <?= kartu_statistik('Kuota Pembimbing', count($bimbingan) . ' / ' . KUOTA_PEMBIMBING, 'Batas maksimal bimbingan aktif', 'pie_chart') ?>
</section>

<?php if ($permintaanUbah): ?>
<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Permintaan perubahan redaksi judul</h2>
      <span class="lencana lencana-kuning tabular-nums"><?= count($permintaanUbah) ?> Menunggu</span>
    </div>
  </div>
  <div class="tabel-bungkus">
    <table class="tabel">
      <thead>
        <tr>
          <th>Mahasiswa</th>
          <th>Judul Lama</th>
          <th>Usulan Judul Baru</th>
          <th>Alasan</th>
          <th>Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($permintaanUbah as $pu): ?>
          <tr>
            <td><strong><?= e($pu['nama_mahasiswa']) ?></strong><br><small class="mono redup"><?= e($pu['nim_nidn'] ?: '-') ?></small></td>
            <td><?= e($pu['judul_lama']) ?></td>
            <td>
              <strong><?= e($pu['judul_baru']) ?></strong>
              <?php if (!empty($pu['bidang_baru']) && $pu['bidang_baru'] !== $pu['bidang_lama']): ?>
                <br><small class="redup">Bidang: <?= e($pu['bidang_baru']) ?></small>
              <?php endif; ?>
            </td>
            <td><?= e($pu['alasan']) ?></td>
            <td>
              <details class="aksi-verifikasi">
                <summary class="btn btn-utama btn-sm">Tinjau</summary>
                <div class="panel-verifikasi">
                  <?php if (!empty($pu['abstrak_baru'])): ?>
                    <p style="font-size:12.5px; margin-bottom:10px;"><strong>Pembaruan Abstrak</strong><br><?= e($pu['abstrak_baru']) ?></p>
                  <?php endif; ?>
                  <form method="post" style="margin-bottom:8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="perubahan_id" value="<?= (int) $pu['id'] ?>">
                    <input type="hidden" name="aksi" value="setujui_ubah_judul">
                    <button type="submit" class="btn btn-utama btn-sm">Setujui &amp; Teruskan ke Admin</button>
                  </form>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="perubahan_id" value="<?= (int) $pu['id'] ?>">
                    <input type="hidden" name="aksi" value="tolak_ubah_judul">
                    <label for="tolak-pj-<?= (int) $pu['id'] ?>">Alasan penolakan</label>
                    <textarea id="tolak-pj-<?= (int) $pu['id'] ?>" name="catatan" minlength="10" required placeholder="Jelaskan alasan penolakan..."></textarea>
                    <button type="submit" class="btn btn-bahaya btn-sm">Tolak</button>
                  </form>
                </div>
              </details>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Daftar mahasiswa bimbingan</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($bimbingan) ?> Mahasiswa</span>
    </div>
    <div class="table-search">
      <span class="material-symbols-outlined" aria-hidden="true">search</span>
      <input type="search" data-table-search="" placeholder="Cari mahasiswa atau judul...">
    </div>
  </div>
  <?php if ($bimbingan): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead>
          <tr>
            <th>Mahasiswa</th>
            <th>Judul</th>
            <th>Progres logbook</th>
            <th>Bab disetujui</th>
            <th>Status</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bimbingan as $b): ?>
            <?php $siap = (int) $b['tervalidasi'] >= MIN_BIMBINGAN; ?>
            <tr>
              <td>
                <strong><?= e($b['nama']) ?></strong><br>
                <small class="mono redup"><?= e($b['nim_nidn'] ?: '-') ?></small>
              </td>
              <td><?= e($b['judul']) ?></td>
              <td class="tabular-nums">
                <strong><?= (int) $b['tervalidasi'] ?></strong> / <?= MIN_BIMBINGAN ?> tervalidasi
                <?php if ((int) $b['logbook_menunggu'] > 0): ?>
                  <br><small style="color:var(--warning); font-weight:600;"><?= (int) $b['logbook_menunggu'] ?> menunggu validasi</small>
                <?php endif; ?>
              </td>
              <td class="tabular-nums">
                <strong><?= (int) $b['bab_ok'] ?></strong> / 5
                <?php if ((int) $b['bab_menunggu'] > 0): ?>
                  <br><small style="color:var(--warning); font-weight:600;"><?= (int) $b['bab_menunggu'] ?> menunggu review</small>
                <?php endif; ?>
              </td>
              <td><?= $siap ? lencana('Siap maju sidang', 'hijau') : lencana('Masih bimbingan', 'kuning') ?></td>
              <td>
                <div class="aksi-cepat">
                  <a class="btn btn-garis btn-sm" href="<?= e(url('dosen/logbook.php')) ?>">Logbook</a>
                  <a class="btn btn-garis btn-sm" href="<?= e(url('dosen/bab.php')) ?>">Bab</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Belum ada mahasiswa bimbingan yang ditetapkan kepada Anda.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
