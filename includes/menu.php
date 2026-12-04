<?php
// Daftar menu navigasi per peran, lengkap dengan ikon Material Symbols.
// Format tiap entri: [$label, $path, $tahap, $ikon].

function menu_untuk(string $peran): array
{
    $menu = [
        'mahasiswa' => [
            ['Dashboard',             'mahasiswa/dashboard.php', 1, 'grid_view'],
            ['Pengajuan Judul',       'mahasiswa/judul.php',     2, 'article'],
            ['Logbook Bimbingan',     'mahasiswa/logbook.php',   3, 'menu_book'],
            ['Dokumen Bab',           'mahasiswa/bab.php',       3, 'description'],
            ['Sidang',                'mahasiswa/sidang.php',    4, 'event_available'],
            ['Revisi & Naskah Final', 'mahasiswa/revisi.php',    6, 'edit_document'],
            ['Surat & Template',      'mahasiswa/surat.php',     7, 'folder_open'],
        ],
        'dosen' => [
            ['Dashboard',             'dosen/dashboard.php',     1, 'grid_view'],
            ['Mahasiswa Bimbingan',   'dosen/bimbingan.php',     3, 'groups'],
            ['Validasi Logbook',      'dosen/logbook.php',       3, 'fact_check'],
            ['Review Bab',            'dosen/bab.php',           3, 'rate_review'],
            ['Maju Sidang',           'dosen/maju-sidang.php',   4, 'verified'],
            ['Menguji & Penilaian',   'dosen/menguji.php',       5, 'gavel'],
            ['Revisi Pasca-Sidang',   'dosen/revisi.php',        6, 'edit_document'],
        ],
        'admin' => [
            ['Dashboard',             'admin/dashboard.php',     1, 'analytics'],
            ['Verifikasi Judul',      'admin/judul.php',         2, 'rule'],
            ['Berkas & Pustaka',      'admin/berkas.php',        4, 'folder_check'],
            ['Penguji & Jadwal',      'admin/jadwal.php',        5, 'calendar_month'],
            ['Antrean Surat',         'admin/surat.php',         7, 'qr_code_2'],
            ['Naskah Final',          'admin/naskah.php',        6, 'inventory_2'],
            ['Pengguna & Peran',      'admin/pengguna.php',      8, 'manage_accounts'],
            ['Data Master',           'admin/master.php',        8, 'tune'],
            ['Rekap & Perhatian',     'admin/rekap.php',         9, 'monitoring'],
            ['Hak Akses',             'admin/hak-akses.php',     9, 'admin_panel_settings'],
            ['Audit Log',             'admin/audit-log.php',     8, 'history'],
        ],
    ];
    return $menu[$peran] ?? [];
}
