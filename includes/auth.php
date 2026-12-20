<?php
/**
 * Autentikasi, Kontrol Akses Berbasis Peran (RBAC), dan Mesin Status Sekuensial
 */

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(PDO $pdo, bool $refresh = false): ?array
{
    static $user = null;
    if (!is_logged_in()) {
        $user = null;
        return null;
    }
    if ($user !== null && !$refresh) {
        return $user;
    }
    $stmt = $pdo->prepare(
        "SELECT u.id, u.role_id, u.role, u.wilayah_id, u.dinas_id, u.nik, u.nip,
                u.nama, u.email, u.no_hp, u.alamat, u.jabatan, u.is_active, u.last_login_at,
                w.kelurahan, w.rw, w.rt, w.kode_wilayah,
                d.nama_dinas, d.singkatan AS dinas_singkatan
         FROM users u
         LEFT JOIN wilayah w ON w.id = u.wilayah_id
         LEFT JOIN dinas_instansi d ON d.id = u.dinas_id
         WHERE u.id = ? AND u.is_active = 1
         LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        logout_user($pdo, false);
        $user = null;
        return null;
    }
    $user = $row;
    return $user;
}

function login_user(PDO $pdo, array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$userRow['id'];
    $_SESSION['user_role'] = $userRow['role'];
    $_SESSION['login_time'] = time();

    $stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
    $stmt->execute([(int)$userRow['id']]);
    log_aktivitas($pdo, (int)$userRow['id'], 'login', 'users', (int)$userRow['id'], 'Pengguna berhasil masuk sebagai ' . $userRow['role']);
}

function logout_user(PDO $pdo, bool $log = true): void
{
    if ($log && !empty($_SESSION['user_id'])) {
        log_aktivitas($pdo, (int)$_SESSION['user_id'], 'logout', 'users', (int)$_SESSION['user_id'], 'Pengguna keluar dari sistem');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if (!$user) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }
    return $user;
}

function require_role(PDO $pdo, array $allowedRoles): array
{
    $user = require_login($pdo);
    if (!in_array($user['role'], $allowedRoles, true)) {
        set_flash('error', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        redirect('dashboard.php');
    }
    return $user;
}

function has_role(array $user, array $roles): bool
{
    return in_array($user['role'], $roles, true);
}

/**
 * Validasi aturan transisi status sekuensial (Tahap 1 -> 5) di sisi PHP
 * (Dilengkapi trigger MySQL trg_laporan_before_update_validate di sisi DB)
 */
function allowed_next_statuses(string $currentStatus, string $role): array
{
    $map = [
        'menunggu_verifikasi' => [
            'rt_rw' => ['terverifikasi', 'ditolak'],
            'admin' => ['terverifikasi', 'ditolak'],
        ],
        'terverifikasi' => [
            'admin' => ['dijadwalkan', 'ditolak'],
        ],
        'dijadwalkan' => [
            'petugas' => ['dikerjakan'],
            'admin'   => ['dikerjakan', 'ditolak'],
        ],
        'dikerjakan' => [
            'petugas' => ['selesai'],
            'admin'   => ['selesai'],
        ],
        'selesai' => [],
        'ditolak' => [],
    ];
    return $map[$currentStatus][$role] ?? [];
}

function can_view_laporan(array $laporan, ?array $user): bool
{
    if ((int)$laporan['is_publik'] === 1) {
        return true;
    }
    if (!$user) {
        return false;
    }
    if (in_array($user['role'], ['admin', 'rt_rw', 'petugas'], true)) {
        return true;
    }
    return (int)$laporan['user_id'] === (int)$user['id'];
}
