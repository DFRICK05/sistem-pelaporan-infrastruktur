<?php
/**
 * Halaman Utama Publik: Hero Split dengan Peta Leaflet Live + Quick Track + Alur 5 Tahap + Laporan Terbaru
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';

// Statistik ringkas publik
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
        SUM(CASE WHEN status IN ('terverifikasi','dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS diproses,
        SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu
     FROM laporan WHERE is_publik = 1"
)->fetch();

$avgRating = $pdo->query("SELECT COALESCE(ROUND(AVG(skor), 1), 0) FROM rating_penanganan")->fetchColumn();

// 6 laporan terbaru publik
$recent = $pdo->query(
    "SELECT id, kode_tiket, judul, status, prioritas, kategori_nama, kategori_warna,
            rw, rt, alamat, foto_laporan, foto_perbaikan, dukungan_count, created_at
     FROM v_laporan_lengkap
     WHERE is_publik = 1
     ORDER BY created_at DESC
     LIMIT 6"
)->fetchAll();

$centerLat = (float)get_setting($pdo, 'peta_lat', '-6.9236');
$centerLng = (float)get_setting($pdo, 'peta_lng', '107.6462');

render_public_header('Beranda', ['nav' => 'home', 'leaflet' => true]);
?>

<section class="hero-split fx-grain-local">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>Lapor kerusakan infrastruktur, pantau sampai tuntas.</h1>
            <p>Laporkan jalan berlubang, lampu PJU padam, saluran drainase tersumbat, dan fasilitas umum rusak lengkap dengan foto dan titik peta. Setiap tiket melewati verifikasi berjenjang hingga bukti perbaikan before&ndash;after.</p>
            <div class="hero-cta">
                <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal btn-lg fx-magnetic">Buat Laporan Baru</a>
                <a href="<?= e(url('peta.php')) ?>" class="btn btn-ghost-light btn-lg">Buka Peta Penuh</a>
            </div>
            <form class="hero-track" action="<?= e(url('lacak.php')) ?>" method="get">
                <input type="text" name="kode" placeholder="Masukkan kode tiket (mis. INF-20261202-0001)" aria-label="Kode tiket">
                <button type="submit" class="btn btn-amber btn-sm">Lacak Tiket</button>
            </form>
        </div>

        <div class="hero-map-card">
            <div class="hero-map-bar">
                <strong>Sebaran Laporan Aktif &mdash; Kec. Kiaracondong</strong>
                <span id="hero-map-count">Memuat titik...</span>
            </div>
            <div id="hero-map"></div>
        </div>
    </div>
</section>

<div class="container stats-ribbon">
    <div class="stats-ribbon-inner">
        <div class="ribbon-stat">
            <div class="num"><?= (int)$stats['total'] ?></div>
            <div class="lbl">Total laporan tercatat</div>
        </div>
        <div class="ribbon-stat">
            <div class="num teal"><?= (int)$stats['selesai'] ?></div>
            <div class="lbl">Selesai diperbaiki</div>
        </div>
        <div class="ribbon-stat">
            <div class="num amber"><?= (int)$stats['diproses'] + (int)$stats['menunggu'] ?></div>
            <div class="lbl">Dalam antrean &amp; pengerjaan</div>
        </div>
        <div class="ribbon-stat">
            <div class="num"><?= number_format((float)$avgRating, 1) ?> / 5</div>
            <div class="lbl">Indeks kepuasan warga</div>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Alur kerja berjenjang lima tahap</h2>
                <p>Status tiket dikunci berurutan di level aplikasi maupun basis data agar setiap perbaikan tervalidasi dan terdokumentasi dengan foto before&ndash;after.</p>
            </div>
        </div>
        <div class="workflow-strip bento-desktop fx-reveal">
            <div class="wf-step active-accent">
                <div class="wf-num">Tahap 1</div>
                <h3>Pengaduan warga</h3>
                <p>Pilih kategori, tandai titik koordinat pada peta, dan unggah foto awal kondisi kerusakan.</p>
                <span class="wf-actor">Warga / User</span>
            </div>
            <div class="wf-step">
                <div class="wf-num">Tahap 2</div>
                <h3>Cek &amp; verifikasi</h3>
                <p>Admin memeriksa laporan, menetapkan tingkat prioritas, menyetujui, atau menolak disertai alasan.</p>
                <span class="wf-actor">Administrator</span>
            </div>
            <div class="wf-step">
                <div class="wf-num">Tahap 3</div>
                <h3>Penjadwalan &amp; surat</h3>
                <p>Penerbitan nomor surat tugas resmi, penunjukan dinas terkait, dan penetapan target selesai.</p>
                <span class="wf-actor">Administrator</span>
            </div>
            <div class="wf-step">
                <div class="wf-num">Tahap 4</div>
                <h3>Penanganan lapangan</h3>
                <p>Admin memperbarui status pengerjaan, mencatat progres perbaikan, dan kendala teknis.</p>
                <span class="wf-actor">Administrator</span>
            </div>
            <div class="wf-step active-accent">
                <div class="wf-num">Tahap 5</div>
                <h3>Bukti selesai</h3>
                <p>Wajib unggah foto kondisi akhir sebelum penutupan tiket, lalu warga memberi rating.</p>
                <span class="wf-actor">Admin &amp; Warga</span>
            </div>
        </div>
        <p class="swipe-hint">&larr; Geser kartu ke samping untuk melihat semua tahap &rarr;</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head fx-reveal">
            <div>
                <h2>Laporan terbaru di wilayah Anda</h2>
                <p>Pantau aduan masyarakat secara terbuka dan klik salah satu kartu untuk melihat linimasa penanganan lengkap.</p>
            </div>
            <a href="<?= e(url('peta.php')) ?>" class="btn btn-outline btn-sm">Lihat semua di peta</a>
        </div>

        <?php if (!$recent): ?>
        <div class="card empty-state">
            <h3>Belum ada laporan tercatat</h3>
            <p>Database masih kosong. Jadilah yang pertama melaporkan kerusakan infrastruktur atau fasilitas umum di wilayah Anda.</p>
            <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal">Buat Laporan Pertama</a>
        </div>
        <?php else: ?>
        <div class="report-grid">
            <?php foreach ($recent as $r):
                $sm = status_meta($r['status']);
            ?>
            <article class="report-card fx-tilt fx-reveal">
                <a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="report-thumb">
                    <img src="<?= e(asset_url($r['foto_laporan'])) ?>" alt="<?= e($r['judul']) ?>" loading="lazy">
                    <span class="badge <?= e($sm['class']) ?> status-float"><?= e($sm['short']) ?></span>
                    <?php if (!empty($r['foto_perbaikan'])): ?>
                        <span class="ba-pill">Before&ndash;After</span>
                    <?php endif; ?>
                </a>
                <div class="report-body">
                    <div class="report-meta">
                        <span class="mono"><?= e($r['kode_tiket']) ?></span>
                        <span>RW <?= e($r['rw']) ?>/RT <?= e($r['rt']) ?></span>
                    </div>
                    <h3><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['judul']) ?></a></h3>
                    <p class="report-addr"><?= e($r['alamat']) ?></p>
                    <div class="report-foot">
                        <span><?= e($r['kategori_nama']) ?></span>
                        <span><?= (int)$r['dukungan_count'] ?> dukungan</span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
$scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const map = window.createKcdMap('hero-map', { center: [{$centerLat}, {$centerLng}], zoom: 14, scrollWheelZoom: false });

  try {
    const res = await fetch((window.APP_BASE_URL || '') + '/api/laporan_map.php');
    const json = await res.json();
    const countEl = document.getElementById('hero-map-count');
    if (countEl) countEl.textContent = json.count + ' titik laporan';
    const bounds = [];
    (json.data || []).forEach((item) => {
      const marker = L.marker([item.lat, item.lng], {
        icon: window.createCivicMarker(item.status_color)
      }).addTo(map);
      marker.bindPopup(
        '<div class="map-popup">' +
          '<img src="' + item.foto + '" alt="">' +
          '<div style="font-size:11px;color:#4f6276;font-family:monospace">' + item.kode_tiket + '</div>' +
          '<h4>' + item.judul + '</h4>' +
          '<p>' + item.status_label + ' &bull; ' + item.wilayah + '</p>' +
          '<a href="' + item.detail_url + '" class="btn btn-teal btn-sm btn-block">Buka detail tiket</a>' +
        '</div>'
      );
      bounds.push([item.lat, item.lng]);
    });
    if (bounds.length > 1) map.fitBounds(bounds, { padding: [24, 24] });
  } catch (e) {
    console.error(e);
  }
});
</script>
JS;
render_public_footer(['leaflet' => true, 'scripts' => $scripts]);
