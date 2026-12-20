<?php
/**
 * Helper umum: escaping XSS, CSRF, flash message, upload gambar,
 * formatter tanggal/rupiah/status, kode tiket, notifikasi, dan audit log.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $clean;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function asset_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    return url(ltrim($path, '/'));
}

// -----------------------------------------------------------------------------
// CSRF Protection
// -----------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($submitted) && !empty($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $submitted);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

// -----------------------------------------------------------------------------
// Flash Messages
// -----------------------------------------------------------------------------
function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

// -----------------------------------------------------------------------------
// Formatters & Metadata Label
// -----------------------------------------------------------------------------
function format_tanggal(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $out = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ', ' . date('H:i', $ts) . ' WIB';
    }
    return $out;
}

function format_rupiah($angka): string
{
    if ($angka === null || $angka === '') {
        return '-';
    }
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function status_meta(string $status): array
{
    $map = [
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'short' => 'Menunggu', 'class' => 'badge-pending', 'color' => '#B45309', 'step' => 1],
        'terverifikasi'       => ['label' => 'Terverifikasi RT/RW', 'short' => 'Terverifikasi', 'class' => 'badge-verified', 'color' => '#0369A1', 'step' => 2],
        'dijadwalkan'         => ['label' => 'Dijadwalkan', 'short' => 'Dijadwalkan', 'class' => 'badge-scheduled', 'color' => '#4338CA', 'step' => 3],
        'dikerjakan'          => ['label' => 'Dalam Penanganan', 'short' => 'Dikerjakan', 'class' => 'badge-progress', 'color' => '#D98218', 'step' => 4],
        'selesai'             => ['label' => 'Selesai Diperbaiki', 'short' => 'Selesai', 'class' => 'badge-done', 'color' => '#0D7A6D', 'step' => 5],
        'ditolak'             => ['label' => 'Ditolak', 'short' => 'Ditolak', 'class' => 'badge-rejected', 'color' => '#C9362E', 'step' => 0],
    ];
    return $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'short' => $status, 'class' => 'badge-pending', 'color' => '#4F6276', 'step' => 0];
}

function prioritas_meta(string $prioritas): array
{
    $map = [
        'rendah'  => ['label' => 'Rendah', 'class' => 'prio-low', 'color' => '#4F6276'],
        'normal'  => ['label' => 'Normal', 'class' => 'prio-normal', 'color' => '#0369A1'],
        'tinggi'  => ['label' => 'Tinggi', 'class' => 'prio-high', 'color' => '#D98218'],
        'darurat' => ['label' => 'Darurat', 'class' => 'prio-critical', 'color' => '#C9362E'],
    ];
    return $map[$prioritas] ?? ['label' => ucfirst($prioritas), 'class' => 'prio-normal', 'color' => '#0369A1'];
}

function role_label(string $role): string
{
    return match ($role) {
        'pelapor' => 'Warga (Pelapor)',
        'rt_rw'   => 'Ketua RT/RW',
        'admin'   => 'Admin Kelurahan',
        'petugas' => 'Petugas Teknis',
        default   => ucfirst($role),
    };
}

function waktu_lalu(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' mnt lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return format_tanggal($datetime);
}

// -----------------------------------------------------------------------------
// Pengaturan Sistem
// -----------------------------------------------------------------------------
function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = $pdo->query("SELECT kunci, nilai FROM pengaturan_sistem")->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['kunci']] = $row['nilai'];
            }
        } catch (Throwable $e) {
            // abaikan jika tabel belum dibuat
        }
    }
    return $cache[$key] ?? $default;
}

// -----------------------------------------------------------------------------
// Generator Kode Tiket & Nomor Surat Tugas
// -----------------------------------------------------------------------------
function generate_kode_tiket(PDO $pdo): string
{
    $prefix = 'INF-' . date('Ymd') . '-';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE kode_tiket LIKE ?");
    $stmt->execute([$prefix . '%']);
    $seq = (int)$stmt->fetchColumn() + 1;
    do {
        $candidate = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
        $chk = $pdo->prepare("SELECT id FROM laporan WHERE kode_tiket = ? LIMIT 1");
        $chk->execute([$candidate]);
        $exists = (bool)$chk->fetchColumn();
        $seq++;
    } while ($exists);
    return $candidate;
}

function generate_nomor_surat(PDO $pdo): string
{
    $suffix = '/KEC-KCD/' . date('m/Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM surat_tugas WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?");
    $stmt->execute([(int)date('Y'), (int)date('n')]);
    $seq = (int)$stmt->fetchColumn() + 1;
    do {
        $candidate = 'ST-' . str_pad((string)$seq, 3, '0', STR_PAD_LEFT) . $suffix;
        $chk = $pdo->prepare("SELECT id FROM surat_tugas WHERE nomor_surat = ? LIMIT 1");
        $chk->execute([$candidate]);
        $exists = (bool)$chk->fetchColumn();
        $seq++;
    } while ($exists);
    return $candidate;
}

// -----------------------------------------------------------------------------
// Upload Foto Aman (validasi MIME asli, ekstensi, ukuran, nama acak)
// -----------------------------------------------------------------------------
function upload_foto(array $file, string $prefix = 'img'): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Tidak ada file foto yang diunggah.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Unggah foto gagal (kode error: ' . (int)$file['error'] . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 5 MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format file harus JPG, PNG, atau WEBP.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $allowedMimes[$mime];
    $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return [
        'ok' => true,
        'path' => 'uploads/' . $filename,
        'mime' => $mime,
        'size' => (int)$file['size'],
    ];
}

// -----------------------------------------------------------------------------
// Audit Log, Riwayat Status, dan Notifikasi
// -----------------------------------------------------------------------------
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
}

function log_aktivitas(PDO $pdo, ?int $userId, string $aksi, ?string $entitas = null, ?int $entitasId = null, ?string $detail = null): void
{
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO log_aktivitas (user_id, aksi, entitas, entitas_id, detail, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $stmt->execute([$userId, $aksi, $entitas, $entitasId, $detail, client_ip(), $ua]);
    } catch (Throwable $e) {
        // Jangan gagalkan alur utama karena log
    }
}

function tambah_riwayat(PDO $pdo, int $laporanId, ?int $userId, ?string $statusLama, string $statusBaru, string $catatan): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO riwayat_status (laporan_id, user_id, status_lama, status_baru, catatan, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$laporanId, $userId, $statusLama, $statusBaru, $catatan, client_ip()]);
}

function kirim_notifikasi(PDO $pdo, int $userId, ?int $laporanId, string $judul, string $pesan, string $tipe = 'info'): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO notifikasi (user_id, laporan_id, judul, pesan, tipe)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $laporanId, $judul, $pesan, $tipe]);
}

function kirim_notifikasi_role(PDO $pdo, string $role, ?int $laporanId, string $judul, string $pesan, string $tipe = 'info', ?int $wilayahId = null): void
{
    if ($wilayahId !== null) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND is_active = 1 AND (wilayah_id = ? OR wilayah_id IS NULL)");
        $stmt->execute([$role, $wilayahId]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND is_active = 1");
        $stmt->execute([$role]);
    }
    foreach ($stmt->fetchAll() as $row) {
        kirim_notifikasi($pdo, (int)$row['id'], $laporanId, $judul, $pesan, $tipe);
    }
}

function unread_notif_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
