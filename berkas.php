<?php
// Endpoint aman untuk membuka berkas unggahan di dalam storage/.
// Mengatasi proteksi Apache (storage/.htaccess: Require all denied) dengan verifikasi login & hak akses.
require_once __DIR__ . '/includes/auth.php';
wajib_login();

$relPath = ltrim(str_replace('\\', '/', (string) ($_GET['file'] ?? '')), '/');
if ($relPath === '' || !str_starts_with($relPath, 'storage/') || str_contains($relPath, '..')) {
    http_response_code(400);
    exit('Path berkas tidak valid.');
}

$storageRoot = realpath(__DIR__ . '/storage');
$fullPath    = realpath(__DIR__ . '/' . $relPath);
if ($storageRoot === false || $fullPath === false || !str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$uid = (int) pengguna_login()['id'];
$pdo = db();
$peranAktif = (string) peran_aktif();
$isAdmin = $peranAktif === 'admin' || in_array('admin', daftar_peran(), true);

// Cek kepemilikan & hak akses berkas di database
$diizinkan = $isAdmin;

if (!$diizinkan) {
    $cekQueries = [
        'SELECT mahasiswa_id, pembimbing_id, NULL AS penguji_id FROM judul_skripsi WHERE proposal_path = ? LIMIT 1',
        'SELECT j.mahasiswa_id, j.pembimbing_id, NULL AS penguji_id FROM bab_dokumen b JOIN judul_skripsi j ON j.id = b.judul_id WHERE b.file_path = ? LIMIT 1',
        'SELECT j.mahasiswa_id, j.pembimbing_id, s.penguji_id FROM sidang s JOIN judul_skripsi j ON j.id = s.judul_id WHERE s.revisi_path = ? LIMIT 1',
        'SELECT j.mahasiswa_id, j.pembimbing_id, NULL AS penguji_id FROM naskah_final n JOIN judul_skripsi j ON j.id = n.judul_id WHERE n.file_path = ? LIMIT 1',
    ];
    foreach ($cekQueries as $sql) {
        $st = $pdo->prepare($sql);
        $st->execute([$relPath]);
        $row = $st->fetch();
        if ($row) {
            if ((int) $row['mahasiswa_id'] === $uid
                || (int) ($row['pembimbing_id'] ?? 0) === $uid
                || (int) ($row['penguji_id'] ?? 0) === $uid) {
                $diizinkan = true;
            }
            break;
        }
    }
}

if (!$diizinkan) {
    http_response_code(403);
    exit('Anda tidak memiliki izin untuk mengakses berkas ini.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = $finfo ? finfo_file($finfo, $fullPath) : 'application/pdf';
if ($finfo) {
    finfo_close($finfo);
}
if ($mime !== 'application/pdf') {
    $mime = 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');

readfile($fullPath);
exit;
