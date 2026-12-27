<?php
/**
 * Halaman Pembuka (Splash Screen):
 * Peta interaktif penuh Kecamatan Kiaracondong, Kota Bandung
 * dengan identitas SIPRASKU dan tombol "Mulai" di tengah layar.
 */
require_once __DIR__ . '/config/app.php';

$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
     FROM laporan WHERE is_publik = 1"
)->fetch();

$centerLat = (float)get_setting($pdo, 'peta_lat', (string)MAP_CENTER_LAT);
$centerLng = (float)get_setting($pdo, 'peta_lng', (string)MAP_CENTER_LNG);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#071322">
    <meta name="mobile-web-app-capable" content="yes">
    <title><?= e(APP_NAME) ?> — Kec. Kiaracondong, Kota Bandung</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230D7A6D'/%3E%3Cpath d='M16 5L6 10v12l10 5 10-5V10L16 5z' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/effects.css')) ?>">
</head>
<body class="splash-body fx-grain">
    <div id="splash-map" aria-hidden="true"></div>
    <div class="splash-overlay" aria-hidden="true"></div>

    <main class="splash-stage">
        <div class="splash-center splash-spotlight-card">
            <div class="splash-emblem" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L3 7v10l9 5 9-5V7l-9-5z"/>
                    <path d="M12 22V12"/>
                    <path d="M3 7l9 5 9-5"/>
                    <circle cx="12" cy="12" r="1.6" fill="currentColor"/>
                </svg>
            </div>
            <h1 class="splash-title"><?= e(APP_NAME) ?></h1>
            <p class="splash-subtitle">Sistem Pelaporan Kerusakan Infrastruktur &amp; Fasilitas Umum<br>Kecamatan Kiaracondong, Kota Bandung</p>
            <a href="<?= e(url('beranda.php')) ?>" class="splash-start-btn fx-magnetic">Mulai</a>
        </div>

        <footer class="splash-footer">
            <span class="splash-pill">
                <span class="status-dot-live"></span>
                <span><?= (int)$stats['total'] ?> laporan tercatat &bull; <?= (int)$stats['selesai'] ?> selesai &bull; 6 Kelurahan</span>
            </span>
        </footer>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
    <script src="<?= e(url('assets/js/app.js')) ?>"></script>
    <script src="<?= e(url('assets/js/effects.js')) ?>"></script>
    <script>
    document.addEventListener('DOMContentLoaded', async () => {
      const map = window.createKcdMap('splash-map', {
        center: [<?= $centerLat ?>, <?= $centerLng ?>],
        zoom: 14,
        scrollWheelZoom: false
      });
      if (map.zoomControl) map.zoomControl.remove();
      map.dragging.disable();
      map.touchZoom.disable();
      map.doubleClickZoom.disable();
      map.boxZoom.disable();
      map.keyboard.disable();

      try {
        const res = await fetch((window.APP_BASE_URL || '') + '/api/laporan_map.php');
        const json = await res.json();
        (json.data || []).forEach((item) => {
          L.marker([item.lat, item.lng], {
            icon: window.createCivicMarker(item.status_color),
            interactive: false
          }).addTo(map);
        });
      } catch (e) {
        // Biarkan peta latar tetap tampil
      }
    });
    </script>
</body>
</html>
