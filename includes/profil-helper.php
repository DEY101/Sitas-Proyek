<?php
// Helper bersama untuk halaman Data Pribadi, Data Akademik, Domisili, dan Pengaturan.

function pastikan_tabel_profil(PDO $pdo): void
{
    static $sudah = false;
    if ($sudah) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_profiles (
      user_id          INT UNSIGNED PRIMARY KEY,
      foto_path        VARCHAR(255) NULL,
      nik              VARCHAR(32)  NULL,
      tempat_lahir     VARCHAR(80)  NULL,
      tgl_lahir        DATE         NULL,
      jenis_kelamin    ENUM('L','P') NULL,
      agama            VARCHAR(40)  NULL,
      gol_darah        VARCHAR(5)   NULL,
      email_pribadi    VARCHAR(150) NULL,
      fakultas         VARCHAR(120) NULL,
      prodi            VARCHAR(120) NULL,
      jenjang          VARCHAR(30)  NULL,
      angkatan         VARCHAR(10)  NULL,
      semester_aktif   TINYINT UNSIGNED NULL,
      sks_lulus        SMALLINT UNSIGNED NULL,
      ipk              DECIMAL(3,2) NULL,
      jabatan_akademik VARCHAR(100) NULL,
      bidang_keahlian  VARCHAR(150) NULL,
      status_akademik  VARCHAR(40)  NULL,
      alamat_ktp       TEXT         NULL,
      alamat_domisili  TEXT         NULL,
      rt_rw            VARCHAR(20)  NULL,
      kelurahan        VARCHAR(80)  NULL,
      kecamatan        VARCHAR(80)  NULL,
      kota_kabupaten   VARCHAR(100) NULL,
      provinsi         VARCHAR(80)  NULL,
      kode_pos         VARCHAR(10)  NULL,
      updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $sudah = true;
}

function ambil_profil_lengkap(PDO $pdo, int $userId): array
{
    pastikan_tabel_profil($pdo);
    $st = $pdo->prepare('SELECT u.id, u.nama, u.email, u.nim_nidn, u.no_wa, u.aktif, u.created_at,
                                p.foto_path, p.nik, p.tempat_lahir, p.tgl_lahir, p.jenis_kelamin,
                                p.agama, p.gol_darah, p.email_pribadi, p.fakultas, p.prodi,
                                p.jenjang, p.angkatan, p.semester_aktif, p.sks_lulus, p.ipk,
                                p.jabatan_akademik, p.bidang_keahlian, p.status_akademik,
                                p.alamat_ktp, p.alamat_domisili, p.rt_rw, p.kelurahan,
                                p.kecamatan, p.kota_kabupaten, p.provinsi, p.kode_pos, p.updated_at
                         FROM users u
                         LEFT JOIN user_profiles p ON p.user_id = u.id
                         WHERE u.id = ? LIMIT 1');
    $st->execute([$userId]);
    return $st->fetch() ?: [];
}

function simpan_kolom_profil(PDO $pdo, int $userId, array $data): void
{
    pastikan_tabel_profil($pdo);
    if (!$data) {
        return;
    }
    $kolom = array_keys($data);
    $placeholders = implode(', ', array_fill(0, count($kolom), '?'));
    $updates = implode(', ', array_map(fn(string $k): string => "`$k` = VALUES(`$k`)", $kolom));
    $kolomSql = implode(', ', array_map(fn(string $k): string => "`$k`", $kolom));

    $sql = "INSERT INTO user_profiles (user_id, $kolomSql) VALUES (?, $placeholders)
            ON DUPLICATE KEY UPDATE $updates";
    $st = $pdo->prepare($sql);
    $st->execute(array_merge([$userId], array_values($data)));
}

function menu_profil_items(): array
{
    return [
        ['pengaturan.php?tab=pribadi',  'Data Pribadi',         'badge',    'Identitas diri & kontak',     'pribadi'],
        ['pengaturan.php?tab=akademik', 'Data Akademik',        'school',   'Prodi, NIM/NIP & status',     'akademik'],
        ['pengaturan.php?tab=domisili', 'Domisili',             'home_pin', 'Alamat KTP & tempat tinggal', 'domisili'],
        ['pengaturan.php?tab=keamanan', 'Pasfoto & Kata Sandi', 'settings', 'Pasfoto profil & kata sandi',  'keamanan'],
    ];
}

function nav_profil_tabs(string $aktifTab): string
{
    $html = '<nav class="segmented-tabs" aria-label="Menu Profil dan Pengaturan" style="width:fit-content; max-width:100%;">';
    foreach (menu_profil_items() as [$path, $label, $ikon, $ket, $tabKey]) {
        $aktif = $aktifTab === $tabKey ? 'aktif' : '';
        $html .= '<a href="' . e(url($path)) . '" class="segmented-tab ' . $aktif . '">'
               . '<span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">' . e($ikon) . '</span>'
               . '<span>' . e($label) . '</span></a>';
    }
    $html .= '</nav>';
    return $html;
}

function kartu_akses_profil(array $pengguna, string $peran): string
{
    $inisial = inisial_nama((string) ($pengguna['nama'] ?? 'U'));
    $fotoUrl = !empty($pengguna['foto_path']) ? url_berkas((string) $pengguna['foto_path']) : '';
    $nimNidn = trim((string) ($pengguna['nim_nidn'] ?? ''));
    $labelId = match ($peran) {
        'mahasiswa' => $nimNidn !== '' ? 'NIM ' . $nimNidn : 'Mahasiswa',
        'dosen'     => $nimNidn !== '' ? 'NIP ' . $nimNidn : 'Dosen',
        default     => $nimNidn !== '' ? 'NIP ' . $nimNidn : (string) ($pengguna['email'] ?? 'Admin'),
    };

    $avatarHtml = $fotoUrl !== ''
        ? '<img src="' . e($fotoUrl) . '" alt="Pasfoto ' . e($pengguna['nama']) . '" class="avatar-photo">'
        : e($inisial);

    $links = '';
    foreach (menu_profil_items() as [$path, $label, $ikon, $ket]) {
        $links .= '<a href="' . e(url($path)) . '" class="profile-shortcut-tile">'
                . '<span class="stat-icon-pill"><span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">' . e($ikon) . '</span></span>'
                . '<span><strong style="display:block; font-size:13.5px; color:var(--on-surface);">' . e($label) . '</strong>'
                . '<small class="redup" style="display:block; font-size:12px;">' . e($ket) . '</small></span>'
                . '<span class="material-symbols-outlined" aria-hidden="true" style="margin-left:auto; font-size:17px; color:var(--outline);">arrow_forward</span>'
                . '</a>';
    }

    return '<section class="kartu" aria-label="Profil dan Pengaturan Akun" style="display:flex; flex-direction:column; gap:16px;">'
         . '<div class="toolbar" style="margin-bottom:0;">'
         . '<div style="display:flex; align-items:center; gap:12px;">'
         . '<div class="avatar-circle ' . ($peran !== 'mahasiswa' ? 'avatar-dark' : '') . '" style="width:46px; height:46px; font-size:14px;">' . $avatarHtml . '</div>'
         . '<div><h2 class="judul-kartu" style="margin:0;">Profil, Akademik &amp; Pengaturan Akun</h2>'
         . '<small class="mono redup">' . e($pengguna['nama']) . ' · ' . e($labelId) . '</small></div>'
         . '</div>'
         . '<a href="' . e(url('pengaturan.php?tab=keamanan')) . '" class="btn btn-garis btn-sm">'
         . '<span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">photo_camera</span>'
         . '<span>Pasfoto &amp; Kata Sandi</span></a>'
         . '</div>'
         . '<div class="profile-shortcut-grid">' . $links . '</div>'
         . '</section>';
}
