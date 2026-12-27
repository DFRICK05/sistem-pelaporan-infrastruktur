<?php
/**
 * Layout Publik: Landing page, Peta Sebaran, Lacak Tiket, Login, Register
 */
function render_public_header(string $title, array $options = []): void
{
    global $pdo;
    $user = current_user($pdo);
    $activeNav = $options['nav'] ?? '';
    $bodyClass = $options['body_class'] ?? '';
    $useLeaflet = !empty($options['leaflet']);
    $flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0F2744">
    <meta name="mobile-web-app-capable" content="yes">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230D7A6D'/%3E%3Cpath d='M16 5L6 10v12l10 5 10-5V10L16 5z' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <?php if ($useLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/effects.css')) ?>">
</head>
<body class="public-body <?= e($bodyClass) ?>">
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(url('beranda.php')) ?>" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/>
                        <path d="M12 22V12"/>
                        <path d="M3 7l9 5 9-5"/>
                        <circle cx="12" cy="12" r="1.5" fill="currentColor"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong><?= e(APP_NAME) ?></strong>
                    <span>Kec. Kiaracondong</span>
                </span>
            </a>

            <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" data-toggle="public-nav">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>

            <nav class="site-nav" id="public-nav">
                <span class="sheet-handle" aria-hidden="true"></span>
                <a href="<?= e(url('beranda.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a>
                <a href="<?= e(url('peta.php')) ?>" class="<?= $activeNav === 'peta' ? 'active' : '' ?>">Peta Sebaran</a>
                <a href="<?= e(url('lacak.php')) ?>" class="<?= $activeNav === 'lacak' ? 'active' : '' ?>">Lacak Tiket</a>
                <div class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle" aria-haspopup="true">
                        <span>Layanan</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= e(url('laporan_buat.php')) ?>">Buat Laporan Baru</a>
                        <a href="<?= e(url('peta.php')) ?>">Peta Kiaracondong</a>
                        <a href="<?= e(url('lacak.php')) ?>">Cek Status Tiket</a>
                        <a href="<?= e(url('index.php')) ?>">Layar Pembuka Peta</a>
                    </div>
                </div>
                <div class="nav-actions">
                    <?php if ($user): ?>
                        <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-teal btn-sm">Dasbor <?= e(explode(' ', $user['nama'])[0]) ?></a>
                    <?php else: ?>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-ghost-light btn-sm">Masuk</a>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-teal btn-sm">Daftar Warga</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php if ($flashes): ?>
    <div class="flash-stack container">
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

function render_public_footer(array $options = []): void
{
    $useLeaflet = !empty($options['leaflet']);
    $extraScripts = $options['scripts'] ?? '';
?>
    <footer class="site-footer footer-hybrid">
        <div class="container footer-grid-4">
            <div class="footer-col-brand">
                <div class="brand footer-brand">
                    <span class="brand-mark">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/><path d="M12 22V12"/><path d="M3 7l9 5 9-5"/></svg>
                    </span>
                    <span class="brand-text">
                        <strong><?= e(APP_NAME) ?></strong>
                        <span>Kecamatan Kiaracondong</span>
                    </span>
                </div>
                <p class="footer-copy">Kanal aduan resmi terpadu untuk jalan berlubang, PJU padam, saluran drainase tersumbat, dan kerusakan fasilitas umum di 6 kelurahan wilayah Kecamatan Kiaracondong, Kota Bandung.</p>
                <span class="footer-scope-pill">
                    <span class="status-dot-live"></span>
                    <span>Area Layanan: Babakansari &bull; Cicaheum &bull; Sukapura</span>
                </span>
            </div>
            <div>
                <h4>Layanan Publik</h4>
                <ul>
                    <li><a href="<?= e(url('beranda.php')) ?>">Beranda</a></li>
                    <li><a href="<?= e(url('peta.php')) ?>">Peta sebaran kerusakan</a></li>
                    <li><a href="<?= e(url('lacak.php')) ?>">Lacak status tiket</a></li>
                    <li><a href="<?= e(url('laporan_buat.php')) ?>">Buat laporan baru</a></li>
                    <li><a href="<?= e(url('register.php')) ?>">Registrasi warga</a></li>
                </ul>
            </div>
            <div>
                <h4>Kontak Kantor</h4>
                <ul>
                    <li>Jl. Ibrahim Adjie No. 329, Kota Bandung</li>
                    <li class="mono" style="font-size:.82rem">(022) 731-4412</li>
                    <li>pelayanan@kiaracondong.bandung.go.id</li>
                    <li>Senin &ndash; Jumat, 08.00 &ndash; 16.00 WIB</li>
                </ul>
            </div>
            <div>
                <h4>Tim Pengembang</h4>
                <ul>
                    <li>Muhamad Dhaffa Ardisa Pratama<br><span class="footer-nim mono">NIM 124111022</span></li>
                    <li>Nanda Cahya Kusuma<br><span class="footer-nim mono">NIM 124111029</span></li>
                    <li>Informatika &mdash; UNIBI 2026</li>
                </ul>
            </div>
        </div>

        <div class="container footer-giant-wrap" aria-hidden="true">
            <div class="footer-giant-brand"><?= e(APP_NAME) ?></div>
        </div>

        <div class="container footer-bottom footer-bottom-bar">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; Sistem Pelaporan Infrastruktur Kec. Kiaracondong.</span>
            <div class="footer-bottom-links">
                <a href="<?= e(url('index.php')) ?>">Layar Pembuka</a>
                <a href="<?= e(url('login.php')) ?>">Masuk</a>
                <a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Ke atas &uarr;</a>
            </div>
        </div>
    </footer>

    <div class="sheet-backdrop" id="sheet-backdrop" aria-hidden="true"></div>

    <?php if ($useLeaflet): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <?php endif; ?>
    <script>window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>; window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
    <script src="<?= e(url('assets/js/effects.js')) ?>"></script>
    <?= $extraScripts ?>
</body>
</html>
<?php
}
