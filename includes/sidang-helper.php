<?php
// Helper bersama untuk kelengkapan berkas pendaftaran sidang proposal (5 syarat wajib).

/**
 * Memastikan tabel sidang_berkas tersedia pada database aktif.
 */
function pastikan_tabel_sidang_berkas(PDO $pdo): void
{
    static $sudahCek = false;
    if ($sudahCek) {
        return;
    }
    $sudahCek = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS sidang_berkas (
        id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sidang_id  INT UNSIGNED NOT NULL,
        jenis      ENUM('transkrip','surat_penelitian','naskah','formulir','pinjaman') NOT NULL,
        file_path  VARCHAR(255) NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_sidang_jenis (sidang_id, jenis),
        FOREIGN KEY (sidang_id) REFERENCES sidang(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
}

/**
 * Daftar resmi 5 dokumen persyaratan sidang beserta pemetaan kolom verifikasi.
 *
 * @return array<string, array{kolom: string, judul: string, singkat: string, ket: string}>
 */
function daftar_jenis_berkas_sidang(): array
{
    return [
        'transkrip' => [
            'kolom'   => 'chk_transkrip',
            'judul'   => 'Transkrip Nilai Akademik',
            'singkat' => 'Transkrip nilai',
            'ket'     => 'Diverifikasi oleh admin prodi',
        ],
        'surat_penelitian' => [
            'kolom'   => 'chk_surat_penelitian',
            'judul'   => 'Surat Penelitian',
            'singkat' => 'Surat penelitian',
            'ket'     => 'Kelengkapan administrasi penelitian',
        ],
        'naskah' => [
            'kolom'   => 'chk_naskah',
            'judul'   => 'Naskah Proposal',
            'singkat' => 'Naskah proposal',
            'ket'     => 'Draf proposal siap uji',
        ],
        'formulir' => [
            'kolom'   => 'chk_formulir',
            'judul'   => 'Formulir Pendaftaran Sidang',
            'singkat' => 'Formulir sidang',
            'ket'     => 'Formulir resmi pengajuan sidang',
        ],
        'pinjaman' => [
            'kolom'   => 'chk_pinjaman',
            'judul'   => 'Bebas Tanggungan Pustaka',
            'singkat' => 'Bebas pustaka',
            'ket'     => 'Bebas pinjaman perpustakaan',
        ],
    ];
}

/**
 * Mengambil peta jenis => file_path berkas sidang yang sudah diunggah.
 *
 * @return array<string, string>
 */
function berkas_sidang_terunggah(PDO $pdo, int $sidangId): array
{
    pastikan_tabel_sidang_berkas($pdo);
    $st = $pdo->prepare('SELECT jenis, file_path FROM sidang_berkas WHERE sidang_id = ?');
    $st->execute([$sidangId]);
    $hasil = [];
    foreach ($st->fetchAll() as $row) {
        $hasil[(string) $row['jenis']] = (string) $row['file_path'];
    }
    return $hasil;
}

/**
 * Menyimpan berkas PDF persyaratan sidang ke storage/sidang/.
 */
function simpan_berkas_sidang_pdf(array $file, int $sidangId, string $jenis, int $uid, ?string &$pesanGalat = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        $pesanGalat = 'Berkas gagal diunggah.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    if ($mime !== 'application/pdf') {
        $pesanGalat = 'Setiap dokumen persyaratan sidang harus berformat PDF.';
        return null;
    }
    if (($file['size'] ?? 0) > MAKS_UKURAN_UPLOAD) {
        $pesanGalat = 'Ukuran maksimal setiap dokumen PDF adalah 5 MB.';
        return null;
    }

    $namaFile = 'sidang-' . $sidangId . '-' . $jenis . '-' . $uid . '-' . bin2hex(random_bytes(4)) . '.pdf';
    $relPath  = 'storage/sidang/' . $namaFile;
    $tujuan   = dirname(__DIR__) . '/' . $relPath;
    if (!is_dir(dirname($tujuan))) {
        mkdir(dirname($tujuan), 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        $pesanGalat = 'Berkas tidak berhasil disimpan ke server.';
        return null;
    }
    return $relPath;
}

/**
 * Menghapus berkas PDF lama di storage/sidang/ secara aman.
 */
function hapus_berkas_sidang_lama(?string $relPath): void
{
    if (!$relPath || !str_starts_with($relPath, 'storage/sidang/')) {
        return;
    }
    $root = realpath(dirname(__DIR__) . '/storage/sidang');
    $full = realpath(dirname(__DIR__) . '/' . $relPath);
    if ($root !== false && $full !== false && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}
