<?php
// Helper bersama untuk pengajuan perubahan redaksi judul skripsi (Opsi 1).

/**
 * Memastikan tabel perubahan_judul tersedia pada database aktif.
 */
function pastikan_tabel_perubahan_judul(PDO $pdo): void
{
    static $sudahCek = false;
    if ($sudahCek) {
        return;
    }
    $sudahCek = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS perubahan_judul (
        id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        judul_id        INT UNSIGNED NOT NULL,
        judul_lama      VARCHAR(255) NOT NULL,
        judul_baru      VARCHAR(255) NOT NULL,
        bidang_lama     VARCHAR(100) NULL,
        bidang_baru     VARCHAR(100) NULL,
        abstrak_baru    TEXT NULL,
        alasan          TEXT NOT NULL,
        status          ENUM('menunggu_pembimbing','menunggu_admin','disetujui','ditolak') NOT NULL DEFAULT 'menunggu_pembimbing',
        catatan_penolak TEXT NULL,
        pemutus_id      INT UNSIGNED NULL,
        created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        diputuskan_at   DATETIME NULL,
        FOREIGN KEY (judul_id)   REFERENCES judul_skripsi(id) ON DELETE CASCADE,
        FOREIGN KEY (pemutus_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
}

/**
 * Memetakan status perubahan judul ke label dan varian lencana UI.
 *
 * @return array{0: string, 1: string}
 */
function label_status_perubahan_judul(string $status): array
{
    return match ($status) {
        'menunggu_pembimbing' => ['Menunggu Pembimbing', 'kuning'],
        'menunggu_admin'      => ['Menunggu Admin', 'kuning'],
        'disetujui'           => ['Disetujui', 'hijau'],
        'ditolak'             => ['Ditolak', 'merah'],
        default               => [ucfirst(str_replace('_', ' ', $status)), 'abu'],
    };
}

/**
 * Mengambil riwayat perubahan judul terbaru untuk satu ID judul skripsi.
 */
function riwayat_perubahan_judul(PDO $pdo, int $judulId): array
{
    pastikan_tabel_perubahan_judul($pdo);
    $st = $pdo->prepare('SELECT p.*, u.nama AS nama_pemutus
                         FROM perubahan_judul p
                         LEFT JOIN users u ON u.id = p.pemutus_id
                         WHERE p.judul_id = ?
                         ORDER BY p.id DESC');
    $st->execute([$judulId]);
    return $st->fetchAll();
}

/**
 * Mengambil riwayat permohonan ganti pembimbing untuk satu ID judul skripsi.
 */
function riwayat_ganti_pembimbing(PDO $pdo, int $judulId): array
{
    $st = $pdo->prepare('SELECT g.*, d.nama AS nama_pembimbing_baru
                         FROM ganti_pembimbing g
                         LEFT JOIN users d ON d.id = g.pembimbing_baru_id
                         WHERE g.judul_id = ?
                         ORDER BY g.id DESC');
    $st->execute([$judulId]);
    return $st->fetchAll();
}

/**
 * Memindahkan pembimbing aktif pada judul disetujui tanpa menghapus progres bimbingan.
 *
 * @return array{ok: bool, pesan: string}
 */
function terapkan_ganti_pembimbing(
    PDO $pdo,
    array $judulRow,
    int $pembimbingBaruId,
    int $adminId,
    string $alasan,
    ?int $requestId = null
): array {
    if ($pembimbingBaruId <= 0) {
        return ['ok' => false, 'pesan' => 'Pilih dosen pembimbing pengganti terlebih dahulu.'];
    }
    $pembimbingLamaId = (int) ($judulRow['pembimbing_id'] ?? 0);
    if ($pembimbingBaruId === $pembimbingLamaId) {
        return ['ok' => false, 'pesan' => 'Dosen pembimbing pengganti harus berbeda dari pembimbing saat ini.'];
    }

    $stDosen = $pdo->prepare("SELECT u.id, u.nama
                              FROM users u
                              JOIN user_roles r ON r.user_id = u.id
                              WHERE u.id = ? AND r.role = 'dosen' AND u.aktif = 1
                              LIMIT 1");
    $stDosen->execute([$pembimbingBaruId]);
    $dosenBaru = $stDosen->fetch();
    if (!$dosenBaru) {
        return ['ok' => false, 'pesan' => 'Dosen pembimbing pengganti tidak ditemukan atau tidak aktif.'];
    }

    $stKuota = $pdo->prepare("SELECT COUNT(*) FROM judul_skripsi
                              WHERE pembimbing_id = ? AND status = 'disetujui'");
    $stKuota->execute([$pembimbingBaruId]);
    if ((int) $stKuota->fetchColumn() >= KUOTA_PEMBIMBING) {
        return ['ok' => false, 'pesan' => 'Kuota bimbingan dosen pengganti sudah penuh.'];
    }

    $judulId = (int) $judulRow['id'];
    $mhsId   = (int) $judulRow['mahasiswa_id'];
    $namaMhs = (string) ($judulRow['nama_mahasiswa'] ?? 'Mahasiswa');

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE judul_skripsi SET pembimbing_id = ? WHERE id = ?')
            ->execute([$pembimbingBaruId, $judulId]);

        if ($requestId !== null) {
            $pdo->prepare("UPDATE ganti_pembimbing
                           SET status = 'disetujui', pembimbing_baru_id = ?
                           WHERE id = ?")
                ->execute([$pembimbingBaruId, $requestId]);
        } else {
            $pdo->prepare("INSERT INTO ganti_pembimbing (judul_id, alasan, status, pembimbing_baru_id)
                           VALUES (?, ?, 'disetujui', ?)")
                ->execute([$judulId, $alasan, $pembimbingBaruId]);
        }

        kirim_notifikasi($mhsId, 'Dosen pembimbing Anda diganti menjadi ' . $dosenBaru['nama'] . '. Progres bimbingan tetap utuh.', 'mahasiswa/judul.php');
        kirim_notifikasi($pembimbingBaruId, 'Anda ditetapkan sebagai pembimbing pengganti untuk ' . $namaMhs . '.', 'dosen/bimbingan.php');
        if ($pembimbingLamaId > 0) {
            kirim_notifikasi($pembimbingLamaId, 'Pembimbingan untuk ' . $namaMhs . ' dialihkan ke ' . $dosenBaru['nama'] . ' oleh Admin Prodi.', 'dosen/bimbingan.php');
        }
        audit_log($adminId, 'GANTI_PEMBIMBING', 'Judul ID ' . $judulId . ' pindah ke pembimbing ID ' . $pembimbingBaruId . ': ' . $alasan);
        $pdo->commit();
        return ['ok' => true, 'pesan' => 'Dosen pembimbing berhasil diganti ke ' . $dosenBaru['nama'] . '.'];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'pesan' => 'Gagal menyimpan penggantian pembimbing.'];
    }
}
