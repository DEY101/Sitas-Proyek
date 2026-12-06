<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('admin');

$pdo = db();

$mahasiswa = (int) $pdo->query("SELECT COUNT(*) FROM user_roles WHERE role = 'mahasiswa'")->fetchColumn();
$dosen = (int) $pdo->query("SELECT COUNT(*) FROM user_roles WHERE role = 'dosen'")->fetchColumn();
$admin = (int) $pdo->query("SELECT COUNT(*) FROM user_roles WHERE role = 'admin'")->fetchColumn();
$judulMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM judul_skripsi WHERE status = 'menunggu'")->fetchColumn();
$sidangAktif = (int) $pdo->query("SELECT COUNT(*) FROM sidang WHERE status IN ('didaftarkan','berkas_lengkap','terjadwal','dinilai')")->fetchColumn();
$naskahMasuk = (int) $pdo->query("SELECT COUNT(*) FROM naskah_final WHERE status = 'terkirim_admin'")->fetchColumn();

$st = $pdo->query("SELECT u.nama, j.judul, j.status AS status_judul,
                          s.status AS status_sidang, s.revisi_status,
                          n.status AS status_naskah
                   FROM judul_skripsi j JOIN users u ON u.id = j.mahasiswa_id
                   LEFT JOIN sidang s ON s.id = (SELECT id FROM sidang s2 WHERE s2.judul_id = j.id ORDER BY s2.id DESC LIMIT 1)
                   LEFT JOIN naskah_final n ON n.id = (SELECT id FROM naskah_final n2 WHERE n2.judul_id = j.id ORDER BY n2.id DESC LIMIT 1)
                   ORDER BY u.nama");
$rekap = $st->fetchAll();

$judulHalaman = 'Rekap & Perhatian';
$subjudulHalaman = 'Pantau distribusi peran pengguna, antrean verifikasi judul/sidang, dan progres kemajuan tugas akhir mahasiswa.';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat grid-stat-3">
  <?= kartu_statistik('Mahasiswa', $mahasiswa, 'Pengguna berperan mahasiswa', 'school', 'secondary') ?>
  <?= kartu_statistik('Dosen', $dosen, 'Pengguna berperan dosen', 'supervisor_account') ?>
  <?= kartu_statistik('Admin', $admin, 'Pengguna berperan admin', 'admin_panel_settings') ?>
  <?= kartu_statistik('Judul Menunggu', $judulMenunggu, 'Belum diputuskan Admin', 'rule', $judulMenunggu > 0 ? 'primary' : '') ?>
  <?= kartu_statistik('Sidang Aktif', $sidangAktif, 'Dalam proses sidang', 'event_available') ?>
  <?= kartu_statistik('Naskah Masuk', $naskahMasuk, 'Belum diarsipkan', 'inventory_2') ?>
</section>

<section class="kartu">
  <div class="toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
      <h2 class="judul-kartu">Rekap kemajuan mahasiswa</h2>
      <span class="lencana lencana-abu tabular-nums"><?= count($rekap) ?> Mahasiswa</span>
    </div>
    <div class="table-search">
      <span class="material-symbols-outlined" aria-hidden="true">search</span>
      <input type="search" data-table-search="" placeholder="Cari mahasiswa atau judul...">
    </div>
  </div>
  <?php if ($rekap): ?>
    <div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Mahasiswa</th><th>Judul Skripsi</th><th>Status Judul</th><th>Sidang</th><th>Revisi</th><th>Naskah</th></tr></thead><tbody>
      <?php foreach ($rekap as $r): ?>
        <tr>
          <td><strong><?= e($r['nama']) ?></strong></td>
          <td><?= e($r['judul']) ?></td>
          <td><?= lencana(ucfirst(str_replace('_', ' ', $r['status_judul'])), $r['status_judul'] === 'disetujui' ? 'hijau' : ($r['status_judul'] === 'ditolak' ? 'merah' : 'kuning')) ?></td>
          <td><?= lencana(ucfirst(str_replace('_', ' ', $r['status_sidang'] ?: 'belum')), $r['status_sidang'] ? 'biru' : 'abu') ?></td>
          <td><?= lencana(ucfirst(str_replace('_', ' ', $r['revisi_status'] ?: 'belum')), $r['revisi_status'] === 'disetujui' ? 'hijau' : 'abu') ?></td>
          <td><?= lencana(ucfirst(str_replace('_', ' ', $r['status_naskah'] ?: 'belum')), $r['status_naskah'] === 'diarsipkan' ? 'hijau' : 'abu') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="redup">Belum ada data kemajuan mahasiswa.</p><?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
