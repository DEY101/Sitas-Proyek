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
