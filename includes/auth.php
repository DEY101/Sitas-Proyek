<?php
// Sesi login, peran aktif, dan penjaga akses halaman.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const NAMA_PERAN = [
    'mahasiswa' => 'Mahasiswa',
    'dosen'     => 'Dosen Pembimbing',
    'admin'     => 'Admin',
];

function pengguna_login(): ?array
{
    if (empty($_SESSION['user'])) {
        return null;
    }
    static $disegarkan = false;
    $perluMuat = !array_key_exists('nim_nidn', $_SESSION['user'])
        || !array_key_exists('foto_path', $_SESSION['user'])
        || (!$disegarkan && empty($_SESSION['user']['nim_nidn']));
    if ($perluMuat && !empty($_SESSION['user']['id'])) {
        $disegarkan = true;
        try {
            $st = db()->prepare('SELECT u.nim_nidn, p.foto_path FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.id = ? LIMIT 1');
            $st->execute([(int) $_SESSION['user']['id']]);
            $row = $st->fetch();
        } catch (Throwable $e) {
            $st = db()->prepare('SELECT nim_nidn FROM users WHERE id = ? LIMIT 1');
            $st->execute([(int) $_SESSION['user']['id']]);
            $row = $st->fetch();
        }
        $_SESSION['user']['nim_nidn']  = $row ? ($row['nim_nidn'] ?? null) : null;
        $_SESSION['user']['foto_path'] = $row ? ($row['foto_path'] ?? null) : null;
    }
    return $_SESSION['user'];
}

function peran_aktif(): ?string
{
    return $_SESSION['peran_aktif'] ?? null;
}

function daftar_peran(): array
{
    return $_SESSION['peran'] ?? [];
}

// Simpan data pengguna ke sesi setelah password terverifikasi.
function proses_login(array $user, array $peran): void
{
    session_regenerate_id(true); // cegah session fixation
    $fotoPath = null;
    try {
        $stFoto = db()->prepare('SELECT foto_path FROM user_profiles WHERE user_id = ? LIMIT 1');
        $stFoto->execute([(int) $user['id']]);
        $fotoPath = $stFoto->fetchColumn() ?: null;
    } catch (Throwable $e) {
        $fotoPath = null;
    }

    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'nama'      => $user['nama'],
        'email'     => $user['email'],
        'nim_nidn'  => $user['nim_nidn'] ?? null,
        'foto_path' => $fotoPath,
    ];
    $_SESSION['peran'] = $peran;
    // Kalau hanya punya satu peran, langsung aktif. Kalau lebih, harus memilih (FR-02).
    $_SESSION['peran_aktif'] = count($peran) === 1 ? $peran[0] : null;
}

function proses_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function url_beranda_peran(string $peran): string
{
    return $peran . '/dashboard.php';
}

// Setelah login atau ganti peran: arahkan ke tujuan yang tepat.
function arahkan_setelah_login(): void
{
    $peran = peran_aktif();
    redirect($peran ? url_beranda_peran($peran) : 'pilih-peran.php');
}

function wajib_login(): void
{
    if (!pengguna_login()) {
        redirect('login.php');
    }
}

// Penjaga akses sisi server (NFR-07, BR-15): panggil di baris pertama tiap halaman peran.
function wajib_peran(string $peran): void
{
    wajib_login();

    if (peran_aktif() === $peran) {
        return;
    }
    if (in_array($peran, daftar_peran(), true)) {
        flash('info', 'Pilih peran "' . NAMA_PERAN[$peran] . '" untuk membuka halaman itu.');
        redirect('pilih-peran.php');
    }
    http_response_code(403);
    exit('Akses ditolak. Anda tidak memiliki peran ' . e(NAMA_PERAN[$peran] ?? $peran) . '.');
}
