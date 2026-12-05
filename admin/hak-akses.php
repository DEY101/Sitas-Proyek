<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('admin');

$hak = [
    'Mahasiswa' => [
        'Pengajuan judul' => 'Ajukan dan pantau judul',
        'Bimbingan' => 'Logbook dan dokumen Bab',
        'Sidang' => 'Daftar sidang dan lihat jadwal',
        'Revisi/Naskah' => 'Unggah revisi dan naskah final',
        'Surat' => 'Ajukan dan pantau surat',
    ],
    'Dosen' => [
        'Mahasiswa bimbingan' => 'Lihat daftar mahasiswa',
        'Logbook/Bab' => 'Validasi atau minta revisi',
        'Maju sidang' => 'Setujui mahasiswa maju sidang',
        'Pengujian' => 'Menilai dan memberi revisi',
    ],
    'Admin' => [
        'Verifikasi' => 'Judul, berkas, dan naskah',
        'Penjadwalan' => 'Atur penguji, ruang, dan jadwal',
        'Surat' => 'Terbitkan atau tolak surat',
        'Pengelolaan' => 'Pengguna, peran, master, dan audit',
    ],
];

$judulHalaman = 'Hak Akses';
$subjudulHalaman = 'Matriks kewenangan modul berdasarkan peran aktif (BR-15 & NFR-07).';
require __DIR__ . '/../includes/header.php';
?>

<section class="grid-stat">
  <?php foreach ($hak as $peran => $daftar):
      $ikon = $peran === 'Mahasiswa' ? 'school' : ($peran === 'Dosen' ? 'supervisor_account' : 'admin_panel_settings');
  ?>
    <section class="kartu">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
        <h2 class="judul-kartu" style="margin:0;"><?= e($peran) ?></h2>
        <span class="stat-icon-pill"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;"><?= $ikon ?></span></span>
      </div>
      <dl class="rincian" style="margin-top:0;">
        <?php foreach ($daftar as $menu => $fungsi): ?><dt><?= e($menu) ?></dt><dd><?= e($fungsi) ?></dd><?php endforeach; ?>
      </dl>
    </section>
  <?php endforeach; ?>
</section>

<section class="kartu">
  <div class="alert alert-info" style="margin:0;">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">shield</span>
    <span>Hak akses halaman dijaga oleh <code>wajib_peran()</code> di sisi server. Pengguna tidak dapat membuka area peran lain kecuali peran tersebut aktif atau dimiliki di sesi login.</span>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
