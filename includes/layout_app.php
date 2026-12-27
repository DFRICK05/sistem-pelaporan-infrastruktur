<?php
/**
 * Layout Aplikasi (Sidebar + Topbar) untuk Pengguna Login (4 Peran)
 */
function render_app_header(string $title, array $user, array $options = []): void
{
    global $pdo, $_APP_ACTIVE_NAV, $_APP_IS_CITIZEN;
    $user = current_user($pdo);
    $active = $options['nav'] ?? '';
    $_APP_ACTIVE_NAV = $active;
    $_APP_IS_CITIZEN = ($user && $user['role'] === 'pelapor');
    $useLeaflet = !empty($options['leaflet']);
    $useCharts = !empty($options['charts']);
    $unread = unread_notif_count($pdo, (int)$user['id']);
    $flashes = get_flashes();

    $pendingVerif = 0;
    $pendingDisposisi = 0;
    $activeTugas = 0;
    if ($user['role'] === 'admin') {
        $pendingVerif = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'menunggu_verifikasi'")->fetchColumn();
        $pendingDisposisi = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status = 'terverifikasi'")->fetchColumn();
        $activeTugas = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status IN ('dijadwalkan','dikerjakan')")->fetchColumn();
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="<?= $user['role'] === 'admin' ? '#071322' : '#0D7A6D' ?>">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230D7A6D'/%3E%3Cpath d='M16 5L6 10v12l10 5 10-5V10L16 5z' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <?php if ($useLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <?php if ($user['role'] === 'pelapor'): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/effects.css')) ?>">
    <?php endif; ?>
</head>
<body class="app-body role-theme-<?= e($user['role']) ?>">
    <div class="app-shell" id="app-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?= e(url('dashboard.php')) ?>" class="brand">
                    <span class="brand-mark">
                        <?php if ($user['role'] === 'admin'): ?>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                        <?php else: ?>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/><path d="M12 22V12"/><path d="M3 7l9 5 9-5"/></svg>
                        <?php endif; ?>
                    </span>
                    <span class="brand-text">
                        <strong><?= $user['role'] === 'admin' ? 'SIPRASKU OPS' : e(APP_NAME) ?></strong>
                        <span><?= $user['role'] === 'admin' ? 'Panel Administrator' : 'Portal Layanan Warga' ?></span>
                    </span>
                </a>
                <button class="sidebar-close" type="button" data-toggle="sidebar" aria-label="Tutup sidebar">&times;</button>
            </div>
            <?php if ($user['role'] === 'admin'): ?>
            <div class="admin-status-strip">
                <span class="status-dot-live"></span>
                <span>Sistem Aktif &bull; Kiaracondong</span>
            </div>
            <?php endif; ?>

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

                <?php if ($user['role'] === 'admin'): ?>
                <div class="nav-group-label">Kelola Laporan</div>
                <a href="<?= e(url('verifikasi.php')) ?>" class="sidebar-link <?= $active === 'verifikasi' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Verifikasi / Approve</span>
                    <?php if ($pendingVerif > 0): ?><span class="nav-badge warn"><?= $pendingVerif ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('disposisi.php')) ?>" class="sidebar-link <?= $active === 'disposisi' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Disposisi &amp; Surat</span>
                    <?php if ($pendingDisposisi > 0): ?><span class="nav-badge"><?= $pendingDisposisi ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('penugasan.php')) ?>" class="sidebar-link <?= $active === 'penugasan' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    <span>Penanganan &amp; Selesai</span>
                    <?php if ($activeTugas > 0): ?><span class="nav-badge warn"><?= $activeTugas ?></span><?php endif; ?>
                </a>
                <a href="<?= e(url('laporan_buat.php')) ?>" class="sidebar-link <?= $active === 'buat' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    <span>Input Laporan</span>
                </a>

                <div class="nav-group-label">Evaluasi &amp; Data</div>
                <a href="<?= e(url('rekapitulasi.php')) ?>" class="sidebar-link <?= $active === 'rekap' ? 'active' : '' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span>Rekapitulasi</span>
                </a>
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
                    <?php if ($user['role'] === 'admin'): ?>
                    <form class="admin-topbar-search hide-sm" action="<?= e(url('lacak.php')) ?>" method="get">
                        <input type="text" name="kode" placeholder="Cari kode tiket (INF-...)" aria-label="Cari kode tiket">
                    </form>
                    <?php endif; ?>
                </div>
                <div class="topbar-right">
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="<?= e(url('rekapitulasi.php?export=csv')) ?>" class="btn btn-ghost-light btn-sm hide-sm">Ekspor CSV</a>
                        <span class="role-pill role-admin-ops">ADMINISTRATOR</span>
                    <?php elseif ($user['role'] === 'pelapor'): ?>
                        <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal btn-sm hide-sm">+ Buat Laporan</a>
                        <span class="role-pill role-pelapor">Portal Warga</span>
                    <?php else: ?>
                        <span class="role-pill role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
                        <?php if ($user['rw']): ?>
                            <span class="meta-pill">RW <?= e($user['rw']) ?>/RT <?= e($user['rt']) ?></span>
                        <?php elseif ($user['dinas_singkatan']): ?>
                            <span class="meta-pill"><?= e($user['dinas_singkatan']) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a href="<?= e(url('notifikasi.php')) ?>" class="icon-btn" title="Notifikasi">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if ($unread > 0): ?><span class="icon-badge"><?= $unread ?></span><?php endif; ?>
                    </a>
                    <a href="<?= e(url('beranda.php')) ?>" class="btn <?= $user['role'] === 'admin' ? 'btn-ghost-light' : 'btn-outline' ?> btn-sm hide-sm">Beranda Publik</a>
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
    global $_APP_ACTIVE_NAV, $_APP_IS_CITIZEN;
    $active = $_APP_ACTIVE_NAV ?? '';
    $isCitizen = !empty($_APP_IS_CITIZEN);
    $useLeaflet = !empty($options['leaflet']);
    $useCharts = !empty($options['charts']);
    $extraScripts = $options['scripts'] ?? '';
?>
            </main>
        </div>
    </div>

    <div class="sidebar-backdrop" id="sidebar-backdrop" data-toggle="sidebar"></div>

    <?php if ($isCitizen): ?>
    <nav class="mobile-bottom-nav" aria-label="Navigasi Cepat Warga">
        <a href="<?= e(url('dashboard.php')) ?>" class="mbn-item <?= $active === 'dashboard' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
            <span>Beranda</span>
        </a>
        <a href="<?= e(url('peta.php')) ?>" class="mbn-item <?= $active === 'peta' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
            <span>Peta</span>
        </a>
        <a href="<?= e(url('laporan_buat.php')) ?>" class="mbn-item mbn-cta <?= $active === 'buat' ? 'active' : '' ?>" aria-label="Buat Laporan Baru">
            <span class="mbn-fab">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </span>
            <span>Lapor</span>
        </a>
        <a href="<?= e(url('laporan_saya.php')) ?>" class="mbn-item <?= $active === 'saya' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span>Laporan</span>
        </a>
        <a href="<?= e(url('profil.php')) ?>" class="mbn-item <?= $active === 'profil' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Akun</span>
        </a>
    </nav>
    <?php endif; ?>

    <?php if ($useLeaflet): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <?php endif; ?>
    <?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin=""></script>
    <?php endif; ?>
    <script>window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>; window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
    <?php if ($isCitizen): ?>
    <script src="<?= e(url('assets/js/effects.js')) ?>"></script>
    <?php endif; ?>
    <?= $extraScripts ?>
</body>
</html>
<?php
}
