<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/judul-helper.php';
wajib_peran('admin');

$pdo = db();
pastikan_tabel_perubahan_judul($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $aksi = (string) ($_POST['aksi'] ?? '');

    if (in_array($aksi, ['setujui_ubah_judul', 'tolak_ubah_judul'], true)) {
        $perubahanId = (int) ($_POST['perubahan_id'] ?? 0);
        $st = $pdo->prepare("SELECT p.*, j.mahasiswa_id, j.pembimbing_id, u.nama AS nama_mahasiswa
                             FROM perubahan_judul p
                             JOIN judul_skripsi j ON j.id = p.judul_id
                             JOIN users u ON u.id = j.mahasiswa_id
                             WHERE p.id = ? AND p.status = 'menunggu_admin' LIMIT 1");
        $st->execute([$perubahanId]);
        $req = $st->fetch();
        if (!$req) {
            flash('galat', 'Permintaan perubahan judul tidak ditemukan atau sudah diputuskan.');
            redirect('admin/judul.php');
        }

        $adminId = (int) pengguna_login()['id'];
        if ($aksi === 'setujui_ubah_judul') {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE judul_skripsi
                               SET judul = ?,
                                   bidang_minat = COALESCE(?, bidang_minat),
                                   abstrak = COALESCE(?, abstrak)
                               WHERE id = ?')
                    ->execute([
                        $req['judul_baru'],
                        $req['bidang_baru'] ?: null,
                        $req['abstrak_baru'] ?: null,
                        (int) $req['judul_id'],
                    ]);
                $pdo->prepare("UPDATE perubahan_judul
                               SET status = 'disetujui', pemutus_id = ?, diputuskan_at = NOW()
                               WHERE id = ?")
                    ->execute([$adminId, $perubahanId]);

                kirim_notifikasi((int) $req['mahasiswa_id'], 'Perubahan redaksi judul Anda telah disetujui Admin dan resmi diperbarui.', 'mahasiswa/judul.php');
                if (!empty($req['pembimbing_id'])) {
                    kirim_notifikasi((int) $req['pembimbing_id'], 'Perubahan judul ' . $req['nama_mahasiswa'] . ' telah diverifikasi Admin.', 'dosen/bimbingan.php');
                }
                audit_log($adminId, 'SETUJUI_UBAH_JUDUL', 'Judul ID ' . (int) $req['judul_id'] . ' diperbarui menjadi: ' . $req['judul_baru']);
                $pdo->commit();
                flash('sukses', 'Perubahan redaksi judul disetujui; pembimbing dan progres bimbingan tetap utuh.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash('galat', 'Perubahan judul gagal disimpan.');
            }
            redirect('admin/judul.php');
        }

        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        if (mb_strlen($catatan) < 10) {
            flash('galat', 'Alasan penolakan minimal 10 karakter.');
            redirect('admin/judul.php');
        }
        $pdo->prepare("UPDATE perubahan_judul
                       SET status = 'ditolak', catatan_penolak = ?, pemutus_id = ?, diputuskan_at = NOW()
                       WHERE id = ?")
            ->execute([$catatan, $adminId, $perubahanId]);
        kirim_notifikasi((int) $req['mahasiswa_id'], 'Permintaan perubahan judul ditolak Admin: ' . $catatan, 'mahasiswa/judul.php');
        audit_log($adminId, 'TOLAK_UBAH_JUDUL', 'Perubahan judul ID ' . $perubahanId . ' ditolak: ' . $catatan);
        flash('sukses', 'Permintaan perubahan judul ditolak.');
        redirect('admin/judul.php');
    }

    $judulId = (int) ($_POST['judul_id'] ?? 0);

    $st = $pdo->prepare('SELECT j.*, u.nama AS nama_mahasiswa
                         FROM judul_skripsi j
                         JOIN users u ON u.id = j.mahasiswa_id
                         WHERE j.id = ?');
    $st->execute([$judulId]);
    $judul = $st->fetch();

    if (!$judul || $judul['status'] !== 'menunggu') {
        flash('galat', 'Pengajuan tidak ditemukan atau sudah diputuskan.');
        redirect('admin/judul.php');
    }

    if ($aksi === 'tolak') {
        $alasan = trim((string) ($_POST['alasan'] ?? ''));
        if (mb_strlen($alasan) < 10) {
            flash('galat', 'Alasan penolakan minimal 10 karakter.');
            redirect('admin/judul.php');
        }

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('UPDATE judul_skripsi
                                 SET status = "ditolak", alasan_penolakan = ?, diputuskan_at = NOW()
                                 WHERE id = ?');
            $st->execute([$alasan, $judulId]);
            kirim_notifikasi((int) $judul['mahasiswa_id'], 'Pengajuan judul Anda ditolak. Baca alasan penolakan dan ajukan judul baru.', 'mahasiswa/judul.php');
            audit_log(pengguna_login()['id'], 'TOLAK_JUDUL', 'Judul ID ' . $judulId . ' ditolak: ' . $alasan);
            $pdo->commit();
            flash('sukses', 'Pengajuan judul ditolak dan mahasiswa telah diberi notifikasi.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('galat', 'Pengajuan gagal diputuskan.');
        }
        redirect('admin/judul.php');
    }

    if ($aksi === 'setujui') {
        $pembimbingId = (int) ($_POST['pembimbing_id'] ?? 0);
        if ($pembimbingId <= 0) {
            flash('galat', 'Pilih dosen pembimbing sebelum menyetujui judul.');
            redirect('admin/judul.php');
        }
        if ((float) $judul['kemiripan'] >= AMBANG_KEMIRIPAN) {
            flash('galat', 'Judul tidak dapat disetujui karena kemiripannya mencapai ambang ' . AMBANG_KEMIRIPAN . '%.');
            redirect('admin/judul.php');
        }

        $st = $pdo->prepare("SELECT COUNT(*) FROM judul_skripsi
                             WHERE pembimbing_id = ? AND status = 'disetujui'");
        $st->execute([$pembimbingId]);
        if ((int) $st->fetchColumn() >= KUOTA_PEMBIMBING) {
            flash('galat', 'Kuota pembimbing tersebut sudah penuh.');
            redirect('admin/judul.php');
        }

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('UPDATE judul_skripsi
                                 SET status = "disetujui", pembimbing_id = ?,
                                     alasan_penolakan = NULL, diputuskan_at = NOW()
                                 WHERE id = ?');
            $st->execute([$pembimbingId, $judulId]);

            $st = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
            $st->execute([$pembimbingId]);
            $namaPembimbing = (string) $st->fetchColumn();

            kirim_notifikasi((int) $judul['mahasiswa_id'], 'Pengajuan judul Anda disetujui. Pembimbing: ' . $namaPembimbing . '.', 'mahasiswa/dashboard.php');
            audit_log(pengguna_login()['id'], 'SETUJUI_JUDUL', 'Judul ID ' . $judulId . ' disetujui; pembimbing ID ' . $pembimbingId);
            $pdo->commit();
            flash('sukses', 'Judul disetujui dan pembimbing berhasil ditetapkan.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('galat', 'Pengajuan gagal diputuskan.');
        }
        redirect('admin/judul.php');
    }

    flash('galat', 'Tindakan tidak dikenali.');
    redirect('admin/judul.php');
}

$statusFilter = (string) ($_GET['status'] ?? 'menunggu');
$statusValid = ['menunggu', 'disetujui', 'ditolak', 'semua'];
if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = 'menunggu';
}

$sql = 'SELECT j.*, m.nama AS nama_mahasiswa, m.nim_nidn,
               d.nama AS nama_pembimbing
        FROM judul_skripsi j
        JOIN users m ON m.id = j.mahasiswa_id
        LEFT JOIN users d ON d.id = j.pembimbing_id';
$params = [];
if ($statusFilter !== 'semua') {
    $sql .= ' WHERE j.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY j.diajukan_at DESC, j.id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$daftarJudul = $st->fetchAll();

$st = $pdo->query("SELECT u.id, u.nama,
                          (SELECT COUNT(*) FROM judul_skripsi j
                           WHERE j.pembimbing_id = u.id AND j.status = 'disetujui') AS jumlah
                   FROM users u JOIN user_roles r ON r.user_id = u.id
                   WHERE r.role = 'dosen' AND u.aktif = 1
                   ORDER BY u.nama");
$dosen = $st->fetchAll();

$daftarUbahJudul = $pdo->query("SELECT p.*, u.nama AS nama_mahasiswa, u.nim_nidn, d.nama AS nama_pembimbing
                                FROM perubahan_judul p
                                JOIN judul_skripsi j ON j.id = p.judul_id
                                JOIN users u ON u.id = j.mahasiswa_id
                                LEFT JOIN users d ON d.id = j.pembimbing_id
                                ORDER BY FIELD(p.status, 'menunggu_admin', 'menunggu_pembimbing', 'disetujui', 'ditolak'), p.created_at DESC
                                LIMIT 25")->fetchAll();
$menungguUbahCount = count(array_filter($daftarUbahJudul, fn($r) => $r['status'] === 'menunggu_admin'));

$judulHalaman = 'Verifikasi Judul';
$subjudulHalaman = 'Periksa pengajuan judul, cek skor kemiripan (BR-01), dan tetapkan dosen pembimbing sesuai kuota (BR-02).';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($daftarUbahJudul): ?>
<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Permintaan perubahan redaksi judul</h2>
      <?php if ($menungguUbahCount > 0): ?>
        <span class="lencana lencana-kuning tabular-nums"><?= $menungguUbahCount ?> Menunggu Verifikasi</span>
      <?php else: ?>
        <span class="lencana lencana-abu tabular-nums"><?= count($daftarUbahJudul) ?> Riwayat</span>
      <?php endif; ?>
    </div>
  </div>
  <div class="tabel-bungkus">
    <table class="tabel">
      <thead>
        <tr>
          <th>Mahasiswa</th>
          <th>Judul Lama</th>
          <th>Usulan Judul Baru</th>
          <th>Pembimbing &amp; Alasan</th>
          <th>Status / Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($daftarUbahJudul as $pu):
            [$lblUbah, $varUbah] = label_status_perubahan_judul($pu['status']);
        ?>
          <tr>
            <td><strong><?= e($pu['nama_mahasiswa']) ?></strong><br><small class="mono redup"><?= e($pu['nim_nidn'] ?: '-') ?></small></td>
            <td><?= e($pu['judul_lama']) ?></td>
            <td>
              <strong><?= e($pu['judul_baru']) ?></strong>
              <?php if (!empty($pu['bidang_baru']) && $pu['bidang_baru'] !== $pu['bidang_lama']): ?>
                <br><small class="redup">Bidang: <?= e($pu['bidang_baru']) ?></small>
              <?php endif; ?>
            </td>
            <td>
              <small class="redup">Pembimbing: <strong><?= e($pu['nama_pembimbing'] ?: '-') ?></strong></small><br>
              <span><?= e($pu['alasan']) ?></span>
            </td>
            <td>
              <?php if ($pu['status'] === 'menunggu_admin'): ?>
                <details class="aksi-verifikasi">
                  <summary class="btn btn-utama btn-sm">Verifikasi</summary>
                  <div class="panel-verifikasi">
                    <?php if (!empty($pu['abstrak_baru'])): ?>
                      <p style="font-size:12.5px; margin-bottom:10px;"><strong>Pembaruan Abstrak</strong><br><?= e($pu['abstrak_baru']) ?></p>
                    <?php endif; ?>
                    <form method="post" style="margin-bottom:8px;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="perubahan_id" value="<?= (int) $pu['id'] ?>">
                      <input type="hidden" name="aksi" value="setujui_ubah_judul">
                      <button type="submit" class="btn btn-utama btn-sm">Setujui Perubahan</button>
                    </form>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="perubahan_id" value="<?= (int) $pu['id'] ?>">
                      <input type="hidden" name="aksi" value="tolak_ubah_judul">
                      <label for="admin-tolak-pj-<?= (int) $pu['id'] ?>">Alasan penolakan</label>
                      <textarea id="admin-tolak-pj-<?= (int) $pu['id'] ?>" name="catatan" minlength="10" required placeholder="Alasan penolakan minimal 10 karakter..."></textarea>
                      <button type="submit" class="btn btn-bahaya btn-sm">Tolak</button>
                    </form>
                  </div>
                </details>
              <?php else: ?>
                <?= lencana($lblUbah, $varUbah) ?>
                <?php if ($pu['status'] === 'ditolak' && !empty($pu['catatan_penolak'])): ?>
                  <br><small class="redup"><?= e($pu['catatan_penolak']) ?></small>
                <?php endif; ?>
              <?php endif; ?>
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
      <h2 class="judul-kartu">Antrean pengajuan judul</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($daftarJudul) ?> Judul</span>
    </div>
    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
      <nav class="segmented-tabs" aria-label="Filter status judul">
        <?php foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $val => $lbl): ?>
          <a href="<?= e(url('admin/judul.php?status=' . $val)) ?>" class="segmented-tab <?= $statusFilter === $val ? 'aktif' : '' ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="table-search">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input type="search" data-table-search="" placeholder="Cari mahasiswa atau judul...">
      </div>
    </div>
  </div>

  <?php if ($daftarJudul): ?>
    <div class="tabel-bungkus">
      <table class="tabel">
        <thead>
          <tr>
            <th>Mahasiswa</th>
            <th>Judul &amp; Bidang</th>
            <th>Kemiripan</th>
            <th>Pembimbing</th>
            <th>Tanggal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarJudul as $j): ?>
            <tr>
              <td><strong><?= e($j['nama_mahasiswa']) ?></strong><br><small class="mono redup"><?= e($j['nim_nidn'] ?: '-') ?></small></td>
              <td>
                <strong><?= e($j['judul']) ?></strong><br>
                <small class="redup"><?= e($j['bidang_minat'] ?: '-') ?></small>
                <?php if ($j['proposal_path']): ?>
                  <br><a class="btn btn-garis btn-sm" style="margin-top:6px;" href="<?= e(url_berkas($j['proposal_path'])) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:15px;">visibility</span><span>Lihat proposal</span></a>
                <?php endif; ?>
              </td>
              <td><?= lencana(number_format((float) $j['kemiripan'], 1) . '%', (float) $j['kemiripan'] >= AMBANG_KEMIRIPAN ? 'merah' : 'hijau') ?></td>
              <td><?= e($j['nama_pembimbing'] ?: 'Belum ditetapkan') ?></td>
              <td class="tabular-nums" style="white-space:nowrap;"><?= e(tanggal_id($j['diajukan_at'], true)) ?></td>
              <td>
                <?php if ($j['status'] === 'menunggu'): ?>
                  <details class="aksi-verifikasi">
                    <summary class="btn btn-utama btn-sm">Proses</summary>
                    <div class="panel-verifikasi">
                      <?php if ($j['abstrak']): ?>
                        <p style="font-size:12.5px; margin-bottom:10px;"><strong>Abstrak</strong><br><?= e($j['abstrak']) ?></p>
                      <?php endif; ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="judul_id" value="<?= (int) $j['id'] ?>">
                        <input type="hidden" name="aksi" value="setujui">
                        <label for="pembimbing-<?= (int) $j['id'] ?>">Pembimbing</label>
                        <select id="pembimbing-<?= (int) $j['id'] ?>" name="pembimbing_id" required>
                          <option value="">Pilih dosen</option>
                          <?php foreach ($dosen as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= (int) $d['jumlah'] >= KUOTA_PEMBIMBING ? 'disabled' : '' ?>>
                              <?= e($d['nama']) ?> (<?= (int) $d['jumlah'] ?>/<?= KUOTA_PEMBIMBING ?>)
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-utama btn-sm">Setujui</button>
                      </form>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="judul_id" value="<?= (int) $j['id'] ?>">
                        <input type="hidden" name="aksi" value="tolak">
                        <label for="alasan-<?= (int) $j['id'] ?>">Alasan penolakan</label>
                        <textarea id="alasan-<?= (int) $j['id'] ?>" name="alasan" minlength="10" required></textarea>
                        <button type="submit" class="btn btn-bahaya btn-sm">Tolak</button>
                      </form>
                    </div>
                  </details>
                <?php else: ?>
                  <?= lencana(ucfirst(str_replace('_', ' ', $j['status'])), $j['status'] === 'disetujui' ? 'hijau' : 'merah') ?>
                  <?php if ($j['status'] === 'ditolak' && $j['alasan_penolakan']): ?>
                    <br><small class="redup"><?= e($j['alasan_penolakan']) ?></small>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="redup">Tidak ada pengajuan judul pada status ini.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
