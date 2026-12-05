<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/profil-helper.php';

wajib_login();
$pdo   = db();
$uid   = (int) pengguna_login()['id'];
$peran = (string) peran_aktif();

$tabValid = ['pribadi', 'akademik', 'domisili', 'keamanan'];
$tab = (string) ($_GET['tab'] ?? 'pribadi');
if (!in_array($tab, $tabValid, true)) {
    $tab = 'pribadi';
}

$hapusFotoLama = function (?string $relPath): void {
    if (!$relPath || !str_starts_with($relPath, 'storage/foto/')) {
        return;
    }
    $root = realpath(__DIR__ . '/storage/foto');
    $full = realpath(__DIR__ . '/' . $relPath);
    if ($root !== false && $full !== false && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'pribadi') {
        $nama         = trim((string) ($_POST['nama'] ?? ''));
        $noWa         = trim((string) ($_POST['no_wa'] ?? ''));
        $nik          = trim((string) ($_POST['nik'] ?? ''));
        $tempatLahir  = trim((string) ($_POST['tempat_lahir'] ?? ''));
        $tglLahir     = trim((string) ($_POST['tgl_lahir'] ?? ''));
        $jenisKelamin = (string) ($_POST['jenis_kelamin'] ?? '');
        $agama        = trim((string) ($_POST['agama'] ?? ''));
        $golDarah     = trim((string) ($_POST['gol_darah'] ?? ''));
        $emailPribadi = trim((string) ($_POST['email_pribadi'] ?? ''));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 120) {
            flash('galat', 'Nama lengkap wajib diisi (2–120 karakter).');
            redirect('pengaturan.php?tab=pribadi');
        }
        if ($emailPribadi !== '' && !filter_var($emailPribadi, FILTER_VALIDATE_EMAIL)) {
            flash('galat', 'Format email pribadi tidak valid.');
            redirect('pengaturan.php?tab=pribadi');
        }
        if ($tglLahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLahir)) {
            flash('galat', 'Format tanggal lahir tidak valid.');
            redirect('pengaturan.php?tab=pribadi');
        }
        if (!in_array($jenisKelamin, ['', 'L', 'P'], true)) {
            $jenisKelamin = '';
        }

        $pdo->prepare('UPDATE users SET nama = ?, no_wa = ? WHERE id = ?')
            ->execute([$nama, $noWa !== '' ? $noWa : null, $uid]);

        simpan_kolom_profil($pdo, $uid, [
            'nik'           => $nik !== '' ? $nik : null,
            'tempat_lahir'  => $tempatLahir !== '' ? $tempatLahir : null,
            'tgl_lahir'     => $tglLahir !== '' ? $tglLahir : null,
            'jenis_kelamin' => $jenisKelamin !== '' ? $jenisKelamin : null,
            'agama'         => $agama !== '' ? $agama : null,
            'gol_darah'     => $golDarah !== '' ? $golDarah : null,
            'email_pribadi' => $emailPribadi !== '' ? $emailPribadi : null,
        ]);

        $_SESSION['user']['nama'] = $nama;
        audit_log($uid, 'UBAH_DATA_PRIBADI', 'Memperbarui data pribadi');
        flash('sukses', 'Data pribadi berhasil disimpan.');
        redirect('pengaturan.php?tab=pribadi');
    }

    if ($aksi === 'akademik') {
        $fakultas        = trim((string) ($_POST['fakultas'] ?? ''));
        $prodi           = trim((string) ($_POST['prodi'] ?? ''));
        $jenjang         = trim((string) ($_POST['jenjang'] ?? ''));
        $angkatan        = trim((string) ($_POST['angkatan'] ?? ''));
        $semesterAktif   = trim((string) ($_POST['semester_aktif'] ?? ''));
        $sksLulus        = trim((string) ($_POST['sks_lulus'] ?? ''));
        $ipkRaw          = str_replace(',', '.', trim((string) ($_POST['ipk'] ?? '')));
        $jabatanAkademik = trim((string) ($_POST['jabatan_akademik'] ?? ''));
        $bidangKeahlian  = trim((string) ($_POST['bidang_keahlian'] ?? ''));
        $statusAkademik  = trim((string) ($_POST['status_akademik'] ?? ''));

        if ($peran === 'admin' && array_key_exists('nim_nidn', $_POST)) {
            $nimNidnBaru = trim((string) $_POST['nim_nidn']);
            if (mb_strlen($nimNidnBaru) > 30) {
                flash('galat', 'NIP / NIDN maksimal 30 karakter.');
                redirect('pengaturan.php?tab=akademik');
            }
            if ($nimNidnBaru !== '') {
                $stCek = $pdo->prepare('SELECT id FROM users WHERE nim_nidn = ? AND id <> ? LIMIT 1');
                $stCek->execute([$nimNidnBaru, $uid]);
                if ($stCek->fetch()) {
                    flash('galat', 'NIP / NIDN sudah terdaftar pada akun lain.');
                    redirect('pengaturan.php?tab=akademik');
                }
            }
            $pdo->prepare('UPDATE users SET nim_nidn = ? WHERE id = ?')
                ->execute([$nimNidnBaru !== '' ? $nimNidnBaru : null, $uid]);
            $_SESSION['user']['nim_nidn'] = $nimNidnBaru !== '' ? $nimNidnBaru : null;
        }

        if ($ipkRaw !== '' && (!is_numeric($ipkRaw) || (float) $ipkRaw < 0 || (float) $ipkRaw > 4.0)) {
            flash('galat', 'IPK harus berada pada rentang 0.00 sampai 4.00.');
            redirect('pengaturan.php?tab=akademik');
        }

        simpan_kolom_profil($pdo, $uid, [
            'fakultas'         => $fakultas !== '' ? $fakultas : null,
            'prodi'            => $prodi !== '' ? $prodi : null,
            'jenjang'          => $jenjang !== '' ? $jenjang : null,
            'angkatan'         => $angkatan !== '' ? $angkatan : null,
            'semester_aktif'   => $semesterAktif !== '' ? max(1, min(14, (int) $semesterAktif)) : null,
            'sks_lulus'        => $sksLulus !== '' ? max(0, min(250, (int) $sksLulus)) : null,
            'ipk'              => $ipkRaw !== '' ? number_format((float) $ipkRaw, 2, '.', '') : null,
            'jabatan_akademik' => $jabatanAkademik !== '' ? $jabatanAkademik : null,
            'bidang_keahlian'  => $bidangKeahlian !== '' ? $bidangKeahlian : null,
            'status_akademik'  => $statusAkademik !== '' ? $statusAkademik : null,
        ]);

        audit_log($uid, 'UBAH_DATA_AKADEMIK', 'Memperbarui data akademik (' . $peran . ')');
        flash('sukses', 'Data akademik berhasil disimpan.');
        redirect('pengaturan.php?tab=akademik');
    }

    if ($aksi === 'domisili') {
        $alamatKtp      = trim((string) ($_POST['alamat_ktp'] ?? ''));
        $alamatDomisili = trim((string) ($_POST['alamat_domisili'] ?? ''));
        $rtRw           = trim((string) ($_POST['rt_rw'] ?? ''));
        $kelurahan      = trim((string) ($_POST['kelurahan'] ?? ''));
        $kecamatan      = trim((string) ($_POST['kecamatan'] ?? ''));
        $kotaKab        = trim((string) ($_POST['kota_kabupaten'] ?? ''));
        $provinsi       = trim((string) ($_POST['provinsi'] ?? ''));
        $kodePos        = trim((string) ($_POST['kode_pos'] ?? ''));

        if ($alamatDomisili === '' && $alamatKtp === '') {
            flash('galat', 'Isi minimal alamat KTP atau alamat domisili saat ini.');
            redirect('pengaturan.php?tab=domisili');
        }

        simpan_kolom_profil($pdo, $uid, [
            'alamat_ktp'      => $alamatKtp !== '' ? $alamatKtp : null,
            'alamat_domisili' => $alamatDomisili !== '' ? $alamatDomisili : null,
            'rt_rw'           => $rtRw !== '' ? $rtRw : null,
            'kelurahan'       => $kelurahan !== '' ? $kelurahan : null,
            'kecamatan'       => $kecamatan !== '' ? $kecamatan : null,
            'kota_kabupaten'  => $kotaKab !== '' ? $kotaKab : null,
            'provinsi'        => $provinsi !== '' ? $provinsi : null,
            'kode_pos'        => $kodePos !== '' ? $kodePos : null,
        ]);

        audit_log($uid, 'UBAH_DOMISILI', 'Memperbarui data alamat dan domisili');
        flash('sukses', 'Data domisili berhasil disimpan.');
        redirect('pengaturan.php?tab=domisili');
    }

    if ($aksi === 'foto') {
        $file = $_FILES['foto'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || empty($file['name'])) {
            flash('galat', 'Pilih berkas pasfoto terlebih dahulu.');
            redirect('pengaturan.php?tab=keamanan');
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            flash('galat', 'Ukuran pasfoto maksimal 2 MB.');
            redirect('pengaturan.php?tab=keamanan');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            flash('galat', 'Format pasfoto harus JPG, PNG, atau WEBP.');
            redirect('pengaturan.php?tab=keamanan');
        }

        $profilLama = ambil_profil_lengkap($pdo, $uid);
        $namaFile   = 'foto-' . $uid . '-' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
        $relPath    = 'storage/foto/' . $namaFile;
        $tujuan     = __DIR__ . '/' . $relPath;

        if (!is_dir(dirname($tujuan))) {
            mkdir(dirname($tujuan), 0775, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            flash('galat', 'Pasfoto tidak berhasil disimpan.');
            redirect('pengaturan.php?tab=keamanan');
        }

        simpan_kolom_profil($pdo, $uid, ['foto_path' => $relPath]);
        $hapusFotoLama($profilLama['foto_path'] ?? null);
        $_SESSION['user']['foto_path'] = $relPath;

        audit_log($uid, 'UBAH_FOTO_PROFIL', 'Mengunggah pasfoto profil baru');
        flash('sukses', 'Pasfoto profil berhasil diperbarui.');
        redirect('pengaturan.php?tab=keamanan');
    }

    if ($aksi === 'hapus_foto') {
        $profilLama = ambil_profil_lengkap($pdo, $uid);
        simpan_kolom_profil($pdo, $uid, ['foto_path' => null]);
        $hapusFotoLama($profilLama['foto_path'] ?? null);
        $_SESSION['user']['foto_path'] = null;

        audit_log($uid, 'HAPUS_FOTO_PROFIL', 'Menghapus pasfoto profil');
        flash('sukses', 'Pasfoto profil telah dihapus.');
        redirect('pengaturan.php?tab=keamanan');
    }

    if ($aksi === 'password') {
        $lama       = (string) ($_POST['password_lama'] ?? '');
        $baru       = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($lama === '' || $baru === '' || $konfirmasi === '') {
            flash('galat', 'Seluruh kolom kata sandi wajib diisi.');
            redirect('pengaturan.php?tab=keamanan');
        }
        if (mb_strlen($baru) < 6) {
            flash('galat', 'Kata sandi baru minimal 6 karakter.');
            redirect('pengaturan.php?tab=keamanan');
        }
        if ($baru !== $konfirmasi) {
            flash('galat', 'Konfirmasi kata sandi baru tidak cocok.');
            redirect('pengaturan.php?tab=keamanan');
        }

        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $st->execute([$uid]);
        $hashLama = (string) $st->fetchColumn();

        if (!password_verify($lama, $hashLama)) {
            flash('galat', 'Kata sandi saat ini salah.');
            redirect('pengaturan.php?tab=keamanan');
        }

        $hashBaru = password_hash($baru, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hashBaru, $uid]);

        audit_log($uid, 'UBAH_PASSWORD', 'Mengubah kata sandi akun');
        flash('sukses', 'Kata sandi berhasil diperbarui.');
        redirect('pengaturan.php?tab=keamanan');
    }

    flash('galat', 'Aksi tidak dikenali.');
    redirect('pengaturan.php?tab=' . $tab);
}

$profil  = ambil_profil_lengkap($pdo, $uid);
$fotoUrl = !empty($profil['foto_path']) ? url_berkas((string) $profil['foto_path']) : '';
$inisial = inisial_nama((string) ($profil['nama'] ?? 'U'));

// Ringkasan akademik SITAS hanya dimuat saat tab akademik dibuka
$judulAktif     = null;
$bimbinganValid = 0;
$kuotaAktif     = 0;
$jadwalMenguji  = 0;

if ($tab === 'akademik') {
    if ($peran === 'mahasiswa') {
        $st = $pdo->prepare('SELECT j.*, d.nama AS nama_pembimbing FROM judul_skripsi j LEFT JOIN users d ON d.id = j.pembimbing_id WHERE j.mahasiswa_id = ? ORDER BY j.id DESC LIMIT 1');
        $st->execute([$uid]);
        $judulAktif = $st->fetch();
        if ($judulAktif) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM logbook WHERE judul_id = ? AND status = 'tervalidasi'");
            $st->execute([$judulAktif['id']]);
            $bimbinganValid = (int) $st->fetchColumn();
        }
    } elseif ($peran === 'dosen') {
        $st = $pdo->prepare("SELECT COUNT(*) FROM judul_skripsi WHERE pembimbing_id = ? AND status = 'disetujui'");
        $st->execute([$uid]);
        $kuotaAktif = (int) $st->fetchColumn();

        $st = $pdo->prepare("SELECT COUNT(*) FROM sidang WHERE penguji_id = ? AND status = 'terjadwal'");
        $st->execute([$uid]);
        $jadwalMenguji = (int) $st->fetchColumn();
    }
}

$judulMap = [
    'pribadi'  => 'Data Pribadi',
    'akademik' => 'Data Akademik',
    'domisili' => 'Domisili',
    'keamanan' => 'Pasfoto & Kata Sandi',
];
$judulHalaman      = $judulMap[$tab] ?? 'Pengaturan Akun';
$sembunyikanHeader = true;
require __DIR__ . '/includes/header.php';
?>

<!-- Tab Navigasi Bagian -->
<nav class="segmented-tabs" aria-label="Menu Profil dan Pengaturan" style="width:fit-content; max-width:100%;">
  <a href="<?= e(url('pengaturan.php?tab=pribadi')) ?>" class="segmented-tab <?= $tab === 'pribadi' ? 'aktif' : '' ?>">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">badge</span>
    <span>Data Pribadi</span>
  </a>
  <a href="<?= e(url('pengaturan.php?tab=akademik')) ?>" class="segmented-tab <?= $tab === 'akademik' ? 'aktif' : '' ?>">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">school</span>
    <span>Data Akademik</span>
  </a>
  <a href="<?= e(url('pengaturan.php?tab=domisili')) ?>" class="segmented-tab <?= $tab === 'domisili' ? 'aktif' : '' ?>">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">home_pin</span>
    <span>Domisili</span>
  </a>
  <a href="<?= e(url('pengaturan.php?tab=keamanan')) ?>" class="segmented-tab <?= $tab === 'keamanan' ? 'aktif' : '' ?>">
    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">settings</span>
    <span>Pasfoto &amp; Kata Sandi</span>
  </a>
</nav>

<?php if ($tab === 'pribadi'): ?>
  <!-- Tab 1: Data Pribadi -->
  <section class="bento-grid" style="align-items:start;">
    <article class="kartu col-4" style="display:flex; flex-direction:column; gap:16px;">
      <div style="display:flex; align-items:center; gap:14px;">
        <div class="pasfoto-box">
          <?php if ($fotoUrl !== ''): ?>
            <img src="<?= e($fotoUrl) ?>" alt="Pasfoto <?= e($profil['nama'] ?? '') ?>">
          <?php else: ?>
            <span><?= e($inisial) ?></span>
          <?php endif; ?>
        </div>
        <div style="min-width:0;">
          <h2 class="judul-kartu" style="margin:0; font-size:17px;"><?= e($profil['nama'] ?? '-') ?></h2>
          <p class="mono redup" style="font-size:12px; margin-top:3px;">
            <?= !empty($profil['nim_nidn']) ? e(($peran === 'mahasiswa' ? 'NIM ' : 'NIP ') . $profil['nim_nidn']) : e($profil['email'] ?? '') ?>
          </p>
          <div style="margin-top:8px;">
            <?= lencana(NAMA_PERAN[$peran] ?? '-', 'coral') ?>
          </div>
        </div>
      </div>

      <dl class="rincian" style="margin-top:4px;">
        <dt>Email Akun</dt><dd><?= e($profil['email'] ?? '-') ?></dd>
        <dt>No. WhatsApp</dt><dd class="mono"><?= e($profil['no_wa'] ?: '-') ?></dd>
        <dt>NIK</dt><dd class="mono"><?= e($profil['nik'] ?: '-') ?></dd>
        <dt>Tempat/Tgl Lahir</dt>
        <dd><?= e($profil['tempat_lahir'] ?: '-') ?><?= !empty($profil['tgl_lahir']) ? ', ' . e(tanggal_id($profil['tgl_lahir'])) : '' ?></dd>
        <dt>Jenis Kelamin</dt>
        <dd><?= ($profil['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : (($profil['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '-') ?></dd>
        <dt>Agama</dt><dd><?= e($profil['agama'] ?: '-') ?></dd>
        <dt>Gol. Darah</dt><dd><?= e($profil['gol_darah'] ?: '-') ?></dd>
      </dl>
    </article>

    <article class="kartu col-8">
      <h2 class="judul-kartu">Data Pribadi</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="pribadi">
        <div class="form-grid-2">
          <div>
            <label for="nama" style="margin-top:0;">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" required maxlength="120" value="<?= e($profil['nama'] ?? '') ?>">
          </div>
          <div>
            <label for="email_institusi" style="margin-top:0;">Email Institusi (Login)</label>
            <input type="email" id="email_institusi" value="<?= e($profil['email'] ?? '') ?>" disabled style="opacity:0.7; cursor:not-allowed;">
          </div>
          <div>
            <label for="nik">NIK (Nomor Induk Kependudukan)</label>
            <input type="text" id="nik" name="nik" maxlength="32" value="<?= e($profil['nik'] ?? '') ?>" placeholder="16 digit NIK">
          </div>
          <div>
            <label for="no_wa">Nomor WhatsApp / HP</label>
            <input type="tel" id="no_wa" name="no_wa" maxlength="20" value="<?= e($profil['no_wa'] ?? '') ?>" placeholder="08xxxxxxxxxx">
          </div>
          <div>
            <label for="tempat_lahir">Tempat Lahir</label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" maxlength="80" value="<?= e($profil['tempat_lahir'] ?? '') ?>" placeholder="Contoh: Surakarta">
          </div>
          <div>
            <label for="tgl_lahir">Tanggal Lahir</label>
            <input type="date" id="tgl_lahir" name="tgl_lahir" value="<?= e($profil['tgl_lahir'] ?? '') ?>">
          </div>
          <div>
            <label for="jenis_kelamin">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin">
              <option value="">Pilih Jenis Kelamin</option>
              <option value="L" <?= ($profil['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= ($profil['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>
          <div>
            <label for="agama">Agama</label>
            <select id="agama" name="agama">
              <option value="">Pilih Agama</option>
              <?php foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $ag): ?>
                <option value="<?= e($ag) ?>" <?= ($profil['agama'] ?? '') === $ag ? 'selected' : '' ?>><?= e($ag) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="gol_darah">Golongan Darah</label>
            <select id="gol_darah" name="gol_darah">
              <option value="">Pilih Golongan Darah</option>
              <?php foreach (['A', 'B', 'AB', 'O'] as $gd): ?>
                <option value="<?= e($gd) ?>" <?= ($profil['gol_darah'] ?? '') === $gd ? 'selected' : '' ?>><?= e($gd) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="email_pribadi">Email Pribadi (Cadangan)</label>
            <input type="email" id="email_pribadi" name="email_pribadi" maxlength="150" value="<?= e($profil['email_pribadi'] ?? '') ?>" placeholder="nama@gmail.com">
          </div>
        </div>

        <button type="submit" class="btn btn-utama">
          <span class="material-symbols-outlined" aria-hidden="true">save</span>
          <span>Simpan Data Pribadi</span>
        </button>
      </form>
    </article>
  </section>

<?php elseif ($tab === 'akademik'): ?>
  <!-- Tab 2: Data Akademik -->
  <section class="bento-grid" style="align-items:start;">
    <article class="kartu col-4" style="display:flex; flex-direction:column; gap:16px;">
      <h2 class="judul-kartu" style="margin:0;">Ringkasan Akademik</h2>
      <dl class="rincian" style="margin-top:0;">
        <dt><?= $peran === 'mahasiswa' ? 'NIM' : 'NIP / NIDN' ?></dt>
        <dd class="mono"><?= e($profil['nim_nidn'] ?: '-') ?></dd>
        <dt>Fakultas</dt><dd><?= e($profil['fakultas'] ?: '-') ?></dd>
        <dt>Program Studi</dt><dd><?= e($profil['prodi'] ?: '-') ?></dd>
        <?php if ($peran === 'mahasiswa'): ?>
          <dt>Jenjang / Angkatan</dt><dd><?= e($profil['jenjang'] ?: '-') ?><?= !empty($profil['angkatan']) ? ' · ' . e($profil['angkatan']) : '' ?></dd>
          <dt>Semester / SKS</dt><dd><?= !empty($profil['semester_aktif']) ? 'Sem. ' . (int) $profil['semester_aktif'] : '-' ?><?= !empty($profil['sks_lulus']) ? ' · ' . (int) $profil['sks_lulus'] . ' SKS' : '' ?></dd>
          <dt>IPK</dt><dd class="tabular-nums"><strong><?= !empty($profil['ipk']) ? number_format((float) $profil['ipk'], 2) : '-' ?></strong></dd>
          <dt>Pembimbing</dt><dd><strong><?= e($judulAktif['nama_pembimbing'] ?? 'Belum ditetapkan') ?></strong></dd>
          <dt>Bimbingan</dt><dd class="tabular-nums"><?= $bimbinganValid ?> / <?= MIN_BIMBINGAN ?> tervalidasi</dd>
        <?php elseif ($peran === 'dosen'): ?>
          <dt>Jabatan</dt><dd><?= e($profil['jabatan_akademik'] ?: '-') ?></dd>
          <dt>Keahlian</dt><dd><?= e($profil['bidang_keahlian'] ?: '-') ?></dd>
          <dt>Kuota Bimbing</dt><dd class="tabular-nums"><?= $kuotaAktif ?> / <?= KUOTA_PEMBIMBING ?> mhs</dd>
          <dt>Jadwal Uji</dt><dd class="tabular-nums"><?= $jadwalMenguji ?> sidang aktif</dd>
        <?php else: ?>
          <dt>Jabatan / Unit</dt><dd><?= e($profil['jabatan_akademik'] ?: 'Admin Prodi') ?></dd>
          <dt>Bidang</dt><dd><?= e($profil['bidang_keahlian'] ?: '-') ?></dd>
        <?php endif; ?>
        <dt>Status</dt><dd><?= lencana($profil['status_akademik'] ?: 'Aktif', 'hijau') ?></dd>
      </dl>

      <?php if ($peran === 'mahasiswa' && $judulAktif): ?>
        <div class="kartu-sub">
          <small class="text-label" style="display:block; font-size:11px; font-weight:600; color:var(--on-surface-variant); text-transform:uppercase; margin-bottom:4px;">Judul Tugas Akhir Aktif</small>
          <p style="font-size:13.5px; font-weight:600;"><?= e($judulAktif['judul']) ?></p>
        </div>
      <?php endif; ?>
    </article>

    <article class="kartu col-8">
      <h2 class="judul-kartu">Data Akademik</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="akademik">
        <div class="form-grid-2">
          <div>
            <?php if ($peran === 'admin'): ?>
              <label for="nim_nidn" style="margin-top:0;">NIP / NIDN</label>
              <input type="text" id="nim_nidn" name="nim_nidn" maxlength="30" value="<?= e($profil['nim_nidn'] ?? '') ?>" placeholder="Contoh: 199001012015">
            <?php else: ?>
              <label for="nim_nidn_ro" style="margin-top:0;"><?= $peran === 'mahasiswa' ? 'NIM' : 'NIP / NIDN' ?></label>
              <input type="text" id="nim_nidn_ro" value="<?= e($profil['nim_nidn'] ?: '-') ?>" disabled style="opacity:0.7; cursor:not-allowed;">
            <?php endif; ?>
          </div>
          <div>
            <label for="status_akademik" style="margin-top:0;">Status Akademik</label>
            <select id="status_akademik" name="status_akademik">
              <?php
              $opsiStatus = $peran === 'mahasiswa'
                  ? ['Aktif', 'Tugas Akhir', 'Cuti Akademik', 'Yudisium']
                  : ['Aktif', 'Tugas Belajar', 'Cuti'];
              $curStatus = $profil['status_akademik'] ?: 'Aktif';
              foreach ($opsiStatus as $st): ?>
                <option value="<?= e($st) ?>" <?= $curStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="fakultas">Fakultas</label>
            <input type="text" id="fakultas" name="fakultas" maxlength="120" value="<?= e($profil['fakultas'] ?? '') ?>" placeholder="Contoh: Fakultas Teknologi Informasi">
          </div>
          <div>
            <label for="prodi">Program Studi</label>
            <input type="text" id="prodi" name="prodi" maxlength="120" value="<?= e($profil['prodi'] ?? '') ?>" placeholder="Contoh: Teknik Informatika">
          </div>

          <?php if ($peran === 'mahasiswa'): ?>
            <div>
              <label for="jenjang">Jenjang Pendidikan</label>
              <select id="jenjang" name="jenjang">
                <option value="">Pilih Jenjang</option>
                <?php foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $jj): ?>
                  <option value="<?= e($jj) ?>" <?= ($profil['jenjang'] ?? '') === $jj ? 'selected' : '' ?>><?= e($jj) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="angkatan">Tahun Angkatan</label>
              <input type="text" id="angkatan" name="angkatan" maxlength="10" value="<?= e($profil['angkatan'] ?? '') ?>" placeholder="Contoh: 2022">
            </div>
            <div>
              <label for="semester_aktif">Semester Aktif</label>
              <input type="number" id="semester_aktif" name="semester_aktif" min="1" max="14" value="<?= e($profil['semester_aktif'] ?? '') ?>" placeholder="Contoh: 8">
            </div>
            <div>
              <label for="sks_lulus">Total SKS Lulus</label>
              <input type="number" id="sks_lulus" name="sks_lulus" min="0" max="250" value="<?= e($profil['sks_lulus'] ?? '') ?>" placeholder="Contoh: 132">
            </div>
            <div>
              <label for="ipk">IPK Terakhir</label>
              <input type="number" id="ipk" name="ipk" min="0" max="4" step="0.01" value="<?= e($profil['ipk'] ?? '') ?>" placeholder="Contoh: 3.75">
            </div>
            <div>
              <label for="bidang_keahlian">Konsentrasi / Peminatan</label>
              <input type="text" id="bidang_keahlian" name="bidang_keahlian" maxlength="150" value="<?= e($profil['bidang_keahlian'] ?? '') ?>" placeholder="Contoh: Kecerdasan Buatan">
            </div>
          <?php else: ?>
            <div>
              <label for="jabatan_akademik"><?= $peran === 'dosen' ? 'Jabatan Fungsional' : 'Jabatan / Unit Kerja' ?></label>
              <input type="text" id="jabatan_akademik" name="jabatan_akademik" maxlength="100" value="<?= e($profil['jabatan_akademik'] ?? '') ?>" placeholder="<?= $peran === 'dosen' ? 'Contoh: Lektor / Asisten Ahli' : 'Contoh: Staf Akademik Prodi' ?>">
            </div>
            <div>
              <label for="bidang_keahlian">Bidang Keahlian / Riset</label>
              <input type="text" id="bidang_keahlian" name="bidang_keahlian" maxlength="150" value="<?= e($profil['bidang_keahlian'] ?? '') ?>" placeholder="Contoh: Data Mining &amp; Machine Learning">
            </div>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-utama">
          <span class="material-symbols-outlined" aria-hidden="true">save</span>
          <span>Simpan Data Akademik</span>
        </button>
      </form>
    </article>
  </section>

<?php elseif ($tab === 'domisili'): ?>
  <!-- Tab 3: Domisili -->
  <section class="bento-grid" style="align-items:start;">
    <article class="kartu col-4" style="display:flex; flex-direction:column; gap:16px;">
      <h2 class="judul-kartu" style="margin:0;">Ringkasan Domisili</h2>
      <dl class="rincian" style="margin-top:0;">
        <dt>Kota / Kab.</dt><dd><?= e($profil['kota_kabupaten'] ?: '-') ?></dd>
        <dt>Provinsi</dt><dd><?= e($profil['provinsi'] ?: '-') ?></dd>
        <dt>Kecamatan</dt><dd><?= e($profil['kecamatan'] ?: '-') ?></dd>
        <dt>Kelurahan</dt><dd><?= e($profil['kelurahan'] ?: '-') ?></dd>
        <dt>RT / RW</dt><dd class="mono"><?= e($profil['rt_rw'] ?: '-') ?></dd>
        <dt>Kode Pos</dt><dd class="mono"><?= e($profil['kode_pos'] ?: '-') ?></dd>
      </dl>
      <?php if (!empty($profil['alamat_domisili'])): ?>
        <div class="kartu-sub">
          <small class="text-label" style="display:block; font-size:11px; font-weight:600; color:var(--on-surface-variant); text-transform:uppercase; margin-bottom:4px;">Alamat Domisili Saat Ini</small>
          <p style="font-size:13.5px; line-height:1.5;"><?= e($profil['alamat_domisili']) ?></p>
        </div>
      <?php endif; ?>
    </article>

    <article class="kartu col-8">
      <div class="toolbar">
        <h2 class="judul-kartu">Alamat &amp; Domisili</h2>
        <button type="button" id="btnSamakanAlamat" class="btn btn-garis btn-sm">
          <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">content_copy</span>
          <span>Samakan Domisili dengan KTP</span>
        </button>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="domisili">
        <div class="form-grid-2">
          <div>
            <label for="alamat_ktp" style="margin-top:0;">Alamat Lengkap Sesuai KTP</label>
            <textarea id="alamat_ktp" name="alamat_ktp" placeholder="Nama jalan, nomor rumah, dusun/perumahan..."><?= e($profil['alamat_ktp'] ?? '') ?></textarea>
          </div>
          <div>
            <label for="alamat_domisili" style="margin-top:0;">Alamat Domisili Saat Ini</label>
            <textarea id="alamat_domisili" name="alamat_domisili" placeholder="Alamat tempat tinggal / kos saat ini..."><?= e($profil['alamat_domisili'] ?? '') ?></textarea>
          </div>
          <div>
            <label for="rt_rw">RT / RW</label>
            <input type="text" id="rt_rw" name="rt_rw" maxlength="20" value="<?= e($profil['rt_rw'] ?? '') ?>" placeholder="Contoh: 003 / 007">
          </div>
          <div>
            <label for="kelurahan">Kelurahan / Desa</label>
            <input type="text" id="kelurahan" name="kelurahan" maxlength="80" value="<?= e($profil['kelurahan'] ?? '') ?>" placeholder="Contoh: Pucangan">
          </div>
          <div>
            <label for="kecamatan">Kecamatan</label>
            <input type="text" id="kecamatan" name="kecamatan" maxlength="80" value="<?= e($profil['kecamatan'] ?? '') ?>" placeholder="Contoh: Kartasura">
          </div>
          <div>
            <label for="kota_kabupaten">Kota / Kabupaten</label>
            <input type="text" id="kota_kabupaten" name="kota_kabupaten" maxlength="100" value="<?= e($profil['kota_kabupaten'] ?? '') ?>" placeholder="Contoh: Kabupaten Sukoharjo">
          </div>
          <div>
            <label for="provinsi">Provinsi</label>
            <input type="text" id="provinsi" name="provinsi" maxlength="80" value="<?= e($profil['provinsi'] ?? '') ?>" placeholder="Contoh: Jawa Tengah">
          </div>
          <div>
            <label for="kode_pos">Kode Pos</label>
            <input type="text" id="kode_pos" name="kode_pos" maxlength="10" value="<?= e($profil['kode_pos'] ?? '') ?>" placeholder="Contoh: 57168">
          </div>
        </div>

        <button type="submit" class="btn btn-utama">
          <span class="material-symbols-outlined" aria-hidden="true">save</span>
          <span>Simpan Data Domisili</span>
        </button>
      </form>
    </article>
  </section>

  <script>
    (function () {
      var btn = document.getElementById('btnSamakanAlamat');
      var ktp = document.getElementById('alamat_ktp');
      var dom = document.getElementById('alamat_domisili');
      if (btn && ktp && dom) {
        btn.addEventListener('click', function () {
          dom.value = ktp.value;
          dom.focus();
        });
      }
    })();
  </script>

<?php else: ?>
  <!-- Tab 4: Pasfoto & Kata Sandi -->
  <section class="bento-grid" style="align-items:start;">
    <div class="col-5" style="display:flex; flex-direction:column; gap:20px;">
      <article class="kartu" style="display:flex; flex-direction:column; gap:16px;">
        <div style="display:flex; align-items:center; justify-content:space-between;">
          <h2 class="judul-kartu" style="margin:0;">Pasfoto Profil</h2>
          <?= lencana($fotoUrl !== '' ? 'Terpasang' : 'Default Inisial', $fotoUrl !== '' ? 'hijau' : 'abu') ?>
        </div>

        <div style="display:flex; align-items:center; gap:18px;">
          <div class="pasfoto-box pasfoto-box-lg">
            <?php if ($fotoUrl !== ''): ?>
              <img src="<?= e($fotoUrl) ?>" alt="Pasfoto <?= e($profil['nama'] ?? '') ?>">
            <?php else: ?>
              <span><?= e($inisial) ?></span>
            <?php endif; ?>
          </div>
          <div style="display:flex; flex-direction:column; gap:4px;">
            <strong style="font-size:15px;"><?= e($profil['nama'] ?? '-') ?></strong>
            <small class="mono redup"><?= !empty($profil['nim_nidn']) ? e(($peran === 'mahasiswa' ? 'NIM ' : 'NIP ') . $profil['nim_nidn']) : e($profil['email'] ?? '') ?></small>
            <small class="redup" style="font-size:12px; margin-top:4px;">Format: JPG, PNG, atau WEBP (Maks. 2 MB). Disarankan rasio 1:1 atau 3:4.</small>
          </div>
        </div>

        <form method="post" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="foto">
          <div>
            <label for="foto" style="margin-top:0;">Pilih Pasfoto Baru</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
          </div>
          <button type="submit" class="btn btn-utama btn-penuh" style="margin-top:0;">
            <span class="material-symbols-outlined" aria-hidden="true">cloud_upload</span>
            <span>Simpan Pasfoto</span>
          </button>
        </form>

        <?php if ($fotoUrl !== ''): ?>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus_foto">
            <button type="submit" class="btn btn-garis btn-penuh btn-sm" style="color:var(--error);">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">delete</span>
              <span>Hapus Pasfoto Profil</span>
            </button>
          </form>
        <?php endif; ?>
      </article>

      <article class="kartu" style="display:flex; flex-direction:column; gap:14px;">
        <h2 class="judul-kartu" style="margin:0;">Preferensi &amp; Sesi</h2>
        <div class="kartu-sub" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
          <div>
            <strong style="display:block; font-size:13.5px;">Tema Tampilan</strong>
            <small class="redup">Ganti mode terang atau gelap</small>
          </div>
          <button type="button" class="btn btn-garis btn-sm" data-toggle-theme>
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">dark_mode</span>
            <span data-theme-label>Mode Gelap</span>
          </button>
        </div>

        <div class="kartu-sub" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
          <div>
            <strong style="display:block; font-size:13.5px;">Peran Aktif</strong>
            <small class="redup"><?= e(NAMA_PERAN[$peran] ?? '-') ?></small>
          </div>
          <?php if (count(daftar_peran()) > 1): ?>
            <a href="<?= e(url('pilih-peran.php')) ?>" class="btn btn-garis btn-sm">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">swap_horiz</span>
              <span>Ganti Peran</span>
            </a>
          <?php else: ?>
            <?= lencana('Aktif', 'hijau') ?>
          <?php endif; ?>
        </div>
      </article>
    </div>

    <article class="kartu col-7" style="display:flex; flex-direction:column; gap:16px;">
      <div style="display:flex; align-items:center; justify-content:space-between;">
        <div>
          <h2 class="judul-kartu" style="margin:0;">Ubah Kata Sandi</h2>
          <p class="redup" style="font-size:13px; margin-top:4px;">Gunakan minimal 6 karakter kombinasi huruf dan angka untuk menjaga keamanan akun.</p>
        </div>
        <span class="stat-icon-pill"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">lock</span></span>
      </div>

      <form method="post" style="display:flex; flex-direction:column; gap:14px;">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="password">

        <div>
          <label for="password_lama" style="margin-top:0;">Kata Sandi Saat Ini</label>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">key</span>
            <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required placeholder="Masukkan kata sandi saat ini">
            <button type="button" class="toggle-pw-btn" data-toggle-input="password_lama" aria-label="Tampilkan kata sandi">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">visibility</span>
            </button>
          </div>
        </div>

        <div>
          <label for="password_baru" style="margin-top:0;">Kata Sandi Baru</label>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">lock</span>
            <input type="password" id="password_baru" name="password_baru" autocomplete="new-password" minlength="6" required placeholder="Minimal 6 karakter">
            <button type="button" class="toggle-pw-btn" data-toggle-input="password_baru" aria-label="Tampilkan kata sandi baru">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">visibility</span>
            </button>
          </div>
        </div>

        <div>
          <label for="konfirmasi_password" style="margin-top:0;">Konfirmasi Kata Sandi Baru</label>
          <div class="input-icon-wrap">
            <span class="material-symbols-outlined leading-icon" aria-hidden="true">verified_user</span>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password" autocomplete="new-password" minlength="6" required placeholder="Ulangi kata sandi baru">
            <button type="button" class="toggle-pw-btn" data-toggle-input="konfirmasi_password" aria-label="Tampilkan konfirmasi kata sandi">
              <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">visibility</span>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-utama" style="width:fit-content; margin-top:4px;">
          <span class="material-symbols-outlined" aria-hidden="true">save</span>
          <span>Perbarui Kata Sandi</span>
        </button>
      </form>
    </article>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
