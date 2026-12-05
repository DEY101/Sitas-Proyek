<?php
// Helper pembuatan dan pemeliharaan berkas template dokumen resmi SITAS (PDF 1.4).

function pdf_escape_teks(string $teks): string
{
    $ascii = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $teks);
    if ($ascii === false) {
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $teks) ?? '';
    }
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
}

function bagian_konten_template(string $namaTemplate): array
{
    $lower = mb_strtolower($namaTemplate);
    if (str_contains($lower, 'judul')) {
        return [
            'FORMULIR PENGAJUAN JUDUL TUGAS AKHIR / SKRIPSI',
            'Lengkapi identitas dan usulan topik penelitian berikut untuk diverifikasi oleh Program Studi.',
            [
                'Nama Mahasiswa        : ........................................................................',
                'NIM                   : ........................................................................',
                'Program Studi         : ........................................................................',
                'Bidang Minat          : ........................................................................',
                'Usulan Judul Skripsi  : ........................................................................',
                '                        ........................................................................',
                'Ringkasan Latar       : ........................................................................',
                'Belakang & Metode     : ........................................................................',
                '                        ........................................................................',
            ],
        ];
    }
    if (str_contains($lower, 'logbook')) {
        return [
            'KARTU KENDALI & LOGBOOK BIMBINGAN TUGAS AKHIR',
            'Catat setiap sesi konsultasi bersama dosen pembimbing (minimal ' . MIN_BIMBINGAN . ' sesi tervalidasi).',
            [
                'Nama / NIM Mahasiswa  : ........................................................................',
                'Dosen Pembimbing      : ........................................................................',
                'Judul Tugas Akhir     : ........................................................................',
                '',
                'No | Tanggal    | Pokok Bahasan / Catatan Bimbingan          | Paraf Dosen',
                '--------------------------------------------------------------------------------',
                ' 1 | __/__/____ | .......................................... | ............',
                ' 2 | __/__/____ | .......................................... | ............',
                ' 3 | __/__/____ | .......................................... | ............',
                ' 4 | __/__/____ | .......................................... | ............',
                ' 5 | __/__/____ | .......................................... | ............',
                ' 6 | __/__/____ | .......................................... | ............',
                ' 7 | __/__/____ | .......................................... | ............',
                ' 8 | __/__/____ | .......................................... | ............',
            ],
        ];
    }
    if (str_contains($lower, 'sidang') || str_contains($lower, 'formulir')) {
        return [
            'FORMULIR PENDAFTARAN & KELENGKAPAN BERKAS SIDANG',
            'Diserahkan sebagai syarat pendaftaran sidang melalui sistem SITAS.',
            [
                'Nama / NIM Mahasiswa  : ........................................................................',
                'Jenis Sidang          : [ ] Sidang Proposal    [ ] Sidang Akhir (Skripsi)',
                'Judul Tugas Akhir     : ........................................................................',
                'Dosen Pembimbing      : ........................................................................',
                '',
                'Checklist Kelengkapan Berkas:',
                '[ ] Transkrip Nilai Akademik Terbaru',
                '[ ] Surat Keterangan Penelitian / Izin Pengambilan Data',
                '[ ] Draf Naskah Proposal / Skripsi (PDF)',
                '[ ] Lembar Persetujuan Maju Sidang Pembimbing',
                '[ ] Surat Keterangan Bebas Tanggungan Perpustakaan',
            ],
        ];
    }
    if (str_contains($lower, 'revisi')) {
        return [
            'LEMBAR PENGESAHAN REVISI PASCA-SIDANG',
            'Daftar perbaikan sesuai catatan Dewan Penguji sebagai syarat unggah naskah final.',
            [
                'Nama / NIM Mahasiswa  : ........................................................................',
                'Judul Tugas Akhir     : ........................................................................',
                'Tanggal Sidang        : ........................................................................',
                'Dosen Penguji         : ........................................................................',
                '',
                'Ringkasan Poin Revisi & Halaman Perbaikan:',
                '1. ............................................................................',
                '2. ............................................................................',
                '3. ............................................................................',
                '4. ............................................................................',
            ],
        ];
    }

    return [
        mb_strtoupper($namaTemplate),
        'Dokumen templat resmi ' . APP_FULL_NAME . ' (' . APP_NAME . ').',
        [
            'Nama Mahasiswa        : ........................................................................',
            'NIM                   : ........................................................................',
            'Program Studi         : ........................................................................',
            'Judul Tugas Akhir     : ........................................................................',
            '                        ........................................................................',
            'Keterangan / Isi      : ........................................................................',
            '                        ........................................................................',
            '                        ........................................................................',
        ],
    ];
}

function buat_pdf_template(string $namaTemplate, string $tujuanFile): bool
{
    $dir = dirname($tujuanFile);
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return false;
    }

    [$subjudul, $deskripsi, $baris] = bagian_konten_template($namaTemplate);

    $stream  = "BT\n";
    $stream .= "/F2 13 Tf 54 776 Td (" . pdf_escape_teks(APP_NAME . ' - ' . APP_FULL_NAME) . ") Tj\n";
    $stream .= "/F1 9 Tf 0 -16 Td (" . pdf_escape_teks('Dokumen Templat Resmi Program Studi') . ") Tj\n";
    $stream .= "ET\n";
    $stream .= "0.75 w 54 748 m 541 748 l S\n";

    $stream .= "BT\n";
    $stream .= "/F2 12 Tf 54 722 Td (" . pdf_escape_teks($subjudul) . ") Tj\n";
    $stream .= "/F1 9.5 Tf 0 -16 Td (" . pdf_escape_teks($deskripsi) . ") Tj\n";
    $stream .= "0 -26 Td\n";

    foreach ($baris as $line) {
        $stream .= "/F1 10 Tf (" . pdf_escape_teks($line) . ") Tj 0 -18 Td\n";
    }

    $stream .= "0 -28 Td\n";
    $stream .= "/F1 9.5 Tf (" . pdf_escape_teks('Surakarta, ____ / ____________ / ' . date('Y')) . ") Tj\n";
    $stream .= "0 -18 Td (" . pdf_escape_teks('Mengetahui,                                        Pemohon / Mahasiswa,') . ") Tj\n";
    $stream .= "0 -46 Td (" . pdf_escape_teks('( __________________________ )                     ( __________________________ )') . ") Tj\n";
    $stream .= "0 -14 Td (" . pdf_escape_teks('NIP/NIDN.                                          NIM.') . ") Tj\n";
    $stream .= "ET\n";

    $objs = [
        1 => "<< /Type /Catalog /Pages 2 0 R >>",
        2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
        4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
        6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objs as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objs); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

    return file_put_contents($tujuanFile, $pdf) !== false;
}

function buat_relpath_template(string $namaTemplate): string
{
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($namaTemplate)) ?? 'template');
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'template';
    }
    return 'storage/template/' . substr($slug, 0, 48) . '-' . bin2hex(random_bytes(4)) . '.pdf';
}

function pastikan_file_template(PDO $pdo): void
{
    $root = dirname(__DIR__);
    $rows = $pdo->query('SELECT id, nama, file_path FROM master_template ORDER BY id')->fetchAll();
    foreach ($rows as $row) {
        $rel = (string) ($row['file_path'] ?? '');
        $ada = $rel !== '' && is_file($root . '/' . $rel);
        if (!$ada) {
            $relBaru = buat_relpath_template((string) $row['nama']);
            if (buat_pdf_template((string) $row['nama'], $root . '/' . $relBaru)) {
                $pdo->prepare('UPDATE master_template SET file_path = ? WHERE id = ?')
                    ->execute([$relBaru, (int) $row['id']]);
            }
        }
    }
}

function simpan_upload_template(array $file, string $namaTemplate, ?string &$pesanGalat = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > MAKS_UKURAN_UPLOAD) {
        $pesanGalat = 'Berkas template gagal diunggah atau melebihi 5 MB.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $extMap = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];
    $extOrig = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!isset($extMap[$mime]) && !in_array($extOrig, ['pdf', 'doc', 'docx'], true)) {
        $pesanGalat = 'Format template harus PDF, DOC, atau DOCX.';
        return null;
    }

    $ext = $extMap[$mime] ?? $extOrig;
    $slug = trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $namaTemplate) ?? 'template'), '-') ?: 'template';
    $relPath = 'storage/template/' . substr($slug, 0, 48) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $tujuan = dirname(__DIR__) . '/' . $relPath;
    if (!is_dir(dirname($tujuan))) {
        mkdir(dirname($tujuan), 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        $pesanGalat = 'Berkas template gagal disimpan.';
        return null;
    }

    return $relPath;
}

function hapus_file_template(?string $relPath): void
{
    if (!$relPath || !str_starts_with($relPath, 'storage/template/')) {
        return;
    }
    $root = realpath(dirname(__DIR__) . '/storage/template');
    $full = realpath(dirname(__DIR__) . '/' . $relPath);
    if ($root !== false && $full !== false && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}

function label_dokumen_surat(array $row): string
{
    if (!empty($row['nama_template'])) {
        return (string) $row['nama_template'];
    }
    $legacy = [
        'sk_pembimbing'    => 'Surat Keterangan Pembimbing',
        'izin_penelitian'  => 'Surat Izin Penelitian',
        'keterangan_aktif' => 'Surat Keterangan Aktif',
        'undangan_sidang'  => 'Surat Undangan Sidang',
    ];
    $jenis = (string) ($row['jenis'] ?? '');
    return $legacy[$jenis] ?? $jenis;
}

function kode_dokumen_surat(string $jenis): string
{
    $legacy = [
        'sk_pembimbing'    => 'SK-PB',
        'izin_penelitian'  => 'IZN-PNL',
        'keterangan_aktif' => 'SK-AKT',
        'undangan_sidang'  => 'UND-SDG',
    ];
    if (isset($legacy[$jenis])) {
        return $legacy[$jenis];
    }
    $kata = preg_split('/[^a-zA-Z0-9]+/', trim($jenis)) ?: [];
    $inisial = '';
    foreach ($kata as $k) {
        if ($k !== '' && strlen($inisial) < 5) {
            $inisial .= strtoupper($k[0]);
        }
    }
    return $inisial !== '' ? $inisial : 'DOC';
}
