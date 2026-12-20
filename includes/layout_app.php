<?php
/**
 * Layout Aplikasi (Sidebar + Topbar) untuk Pengguna Login (4 Peran)
 */
function render_app_header(string $title, array $user, array $options = []): void
{
    global $pdo;
    $active = $options['nav'] ?? '';
    $useLeaflet = !empty($options['leaflet']);
    $useCharts = !empty($options['charts']);
    $unread = unread_notif_count($pdo, (int)$user['id']);
    $flashes = get_flashes();

    $pendingVerif = 0;
    $pendingDisposisi = 0;
    $activeTugas = 0;
    if (in_array($user['role'], ['rt_rw', 'admin'], true)) {
        if ($user['role'] === 'rt_rw' && $user['wilayah_id']) {
            $s = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE status = 'menunggu_verifikasi' AND wilayah_id = ?");
            $s->execute([(int)$user['wilayah_id']]);
            $pendingVerif = (int)$s->fetchColumn();
        } else {
            $pendingVerif = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'menunggu_verifikasi'")->fetchColumn();
        }
    }
    if ($user['role'] === 'admin') {
        $pendingDisposisi = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'terverifikasi'")->fetchColumn();
    }
    if ($user['role'] === 'petugas') {
        $s = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE petugas_id = ? AND status IN ('dijadwalkan','dikerjakan')");
        $s->execute([(int)$user['id']]);
        $activeTugas = (int)$s->fetchColumn();
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230D7A6D'/%3E%3Cpath d='M16 5L6 10v12l10 5 10-5V10L16 5z' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <?php if ($useLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="app-body">
    <div class="app-shell" id="app-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?= e(url('dashboard.php')) ?>" class="brand">
                    <span class="brand-mark">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/><path d="M12 22V12"/><path d="M3 7l9 5 9-5"/></svg>
                    </span>
                    <span class="brand-text">
                        <strong><?= e(APP_NAME) ?></strong>
                        <span>Kec. Kiaracondong</span>
                    </span>
                </a>
                <button class="sidebar-close" type="button" data-toggle="sidebar" aria-label="Tutup sidebar">&times;</button>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-group-label">Utama</div>
                <a href="<?= e(url('dashboard.php')) ?>" class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dasbor</span>
                </a>
                <a href="<?= e(url('peta.php')) ?>" class="sidebar-link <?= $active === 'peta' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
                    <span>Peta Sebaran</span>
                </a>
                <a href="<?= e(url('lacak.php')) ?>" class="sidebar-link <?= $active === 'lacak' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <span>Lacak Tiket</span>
                </a>

                <?php if ($user['role'] === 'pelapor'): ?>
                <div class="nav-group-label">Pelaporan Warga</div>
                <a href="<?= e(url('laporan_buat.php')) ?>" class="sidebar-link <?= $active === 'buat' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    <span>Buat Laporan</span>
                </a>
                <a href="<?= e(url('laporan_saya.php')) ?>" class="sidebar-link <?= $active === 'saya' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Laporan Saya</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($user['role'], ['rt_rw', 'admin'], true)): ?>
                <div class="nav-group-label">Verifikasi &amp; Disposisi</div>
                <a href="<?= e(url('verifikasi.php')) ?>" class="sidebar-link <?= $active === 'verifikasi' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Verifikasi RT/RW</span>
                    <?php if ($pendingVerif > 0): ?><span class="nav-badge warn"><?= $pendingVerif ?></span><?php endif; ?>
                </a>
                <?php endif; ?>

                <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url('disposisi.php')) ?>" class="sidebar-link <?= $active === 'disposisi' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Disposisi &amp; Tugas</span>
                    <?php if ($pendingDisposisi > 0): ?><span class="nav-badge"><?= $pendingDisposisi ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('laporan_buat.php')) ?>" class="sidebar-link <?= $active === 'buat' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    <span>Input Laporan</span>
                </a>
                <?php endif; ?>

                <?php if ($user['role'] === 'petugas'): ?>
                <div class="nav-group-label">Lapangan</div>
                <a href="<?= e(url('penugasan.php')) ?>" class="sidebar-link <?= $active === 'penugasan' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    <span>Tugas Lapangan</span>
                    <?php if ($activeTugas > 0): ?><span class="nav-badge warn"><?= $activeTugas ?></span><?php endif; ?>
                </a>
                <?php endif; ?>

                <?php if (in_array($user['role'], ['admin', 'rt_rw'], true)): ?>
                <div class="nav-group-label">Evaluasi &amp; Data</div>
                <a href="<?= e(url('rekapitulasi.php')) ?>" class="sidebar-link <?= $active === 'rekap' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span>Rekapitulasi</span>
                </a>
                <?php endif; ?>

                <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url('master_data.php')) ?>" class="sidebar-link <?= $active === 'master' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                    <span>Master Data</span>
                </a>
                <a href="<?= e(url('log_aktivitas.php')) ?>" class="sidebar-link <?= $active === 'log' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Log Aktivitas</span>
                </a>
                <?php endif; ?>

                <div class="nav-group-label">Akun</div>
                <a href="<?= e(url('notifikasi.php')) ?>" class="sidebar-link <?= $active === 'notif' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Notifikasi</span>
                    <?php if ($unread > 0): ?><span class="nav-badge danger"><?= $unread ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('profil.php')) ?>" class="sidebar-link <?= $active === 'profil' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Profil Saya</span>
                </a>
                <a href="<?= e(url('logout.php')) ?>" class="sidebar-link sidebar-logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-chip">
                    <div class="avatar"><?= e(strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
                    <div class="user-chip-info">
                        <strong><?= e($user['nama']) ?></strong>
                        <span><?= e(role_label($user['role'])) ?></span>
                    </div>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="topbar-menu-btn" type="button" data-toggle="sidebar" aria-label="Buka navigasi">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title"><?= e($title) ?></h1>
                </div>
                <div class="topbar-right">
                    <span class="role-pill role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
                    <?php if ($user['rw']): ?>
                        <span class="meta-pill">RW <?= e($user['rw']) ?>/RT <?= e($user['rt']) ?></span>
                    <?php elseif ($user['dinas_singkatan']): ?>
                        <span class="meta-pill"><?= e($user['dinas_singkatan']) ?></span>
                    <?php endif; ?>
                    <a href="<?= e(url('notifikasi.php')) ?>" class="icon-btn" title="Notifikasi">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if ($unread > 0): ?><span class="icon-badge"><?= $unread ?></span><?php endif; ?>
                    </a>
                    <a href="<?= e(url('index.php')) ?>" class="btn btn-outline btn-sm hide-sm">Beranda Publik</a>
                </div>
            </header>

            <main class="app-content">
                <?php if ($flashes): ?>
                <div class="flash-stack">
                    <?php foreach ($flashes as $f): ?>
                        <div class="alert alert-<?= e($f['type']) ?>" role="alert">
                            <span><?= e($f['message']) ?></span>
                            <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
<?php
}

function render_app_footer(array $options = []): void
{
    $useLeaflet = !empty($options['leaflet']);
    $useCharts = !empty($options['charts']);
    $extraScripts = $options['scripts'] ?? '';
?>
            </main>
        </div>
    </div>

    <div class="sidebar-backdrop" id="sidebar-backdrop" data-toggle="sidebar"></div>

    <?php if ($useLeaflet): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <?php endif; ?>
    <?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin=""></script>
    <?php endif; ?>
    <script>window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>; window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
    <?= $extraScripts ?>
</body>
</html>
<?php
}
