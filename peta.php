<?php
/**
 * Peta Publik Sebaran Laporan Kerusakan Infrastruktur (Leaflet.js + Filter Dinamis)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';

$kategoris = $pdo->query("SELECT id, nama FROM kategori_kerusakan WHERE is_active = 1 ORDER BY nama")->fetchAll();
$wilayahs = $pdo->query("SELECT id, rw, rt FROM wilayah WHERE is_active = 1 ORDER BY rw, rt")->fetchAll();
$centerLat = (float)get_setting($pdo, 'peta_lat', '-6.9236');
$centerLng = (float)get_setting($pdo, 'peta_lng', '107.6462');

render_public_header('Peta Sebaran Laporan', ['nav' => 'peta', 'leaflet' => true]);
?>

<main class="container section" style="padding-top:1.75rem">
    <div class="section-head">
        <div>
            <h1 style="font-size:1.7rem">Peta sebaran kerusakan infrastruktur</h1>
            <p>Saring laporan berdasarkan status, kategori kerusakan, prioritas, atau wilayah RT/RW untuk memantau sebaran titik secara langsung.</p>
        </div>
        <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal">Laporkan Titik Baru</a>
    </div>

    <form class="filter-bar" id="map-filter-form">
        <div class="form-group" style="flex:1.4">
            <label for="f-q">Kata kunci / kode tiket</label>
            <input type="text" id="f-q" class="form-control" placeholder="Cari jalan, PJU, atau kode tiket...">
        </div>
        <div class="form-group">
            <label for="f-status">Status</label>
            <select id="f-status" class="form-control">
                <option value="">Semua status</option>
                <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                <option value="terverifikasi">Disetujui Admin</option>
                <option value="dijadwalkan">Dijadwalkan</option>
                <option value="dikerjakan">Dalam Penanganan</option>
                <option value="selesai">Selesai Diperbaiki</option>
                <option value="ditolak">Ditolak</option>
            </select>
        </div>
        <div class="form-group">
            <label for="f-kat">Kategori</label>
            <select id="f-kat" class="form-control">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoris as $k): ?>
                    <option value="<?= (int)$k['id'] ?>"><?= e($k['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="f-wil">Wilayah</label>
            <select id="f-wil" class="form-control">
                <option value="">Semua RW/RT</option>
                <?php foreach ($wilayahs as $w): ?>
                    <option value="<?= (int)$w['id'] ?>">RW <?= e($w['rw']) ?> / RT <?= e($w['rt']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="f-prio">Prioritas</label>
            <select id="f-prio" class="form-control">
                <option value="">Semua prioritas</option>
                <option value="darurat">Darurat</option>
                <option value="tinggi">Tinggi</option>
                <option value="normal">Normal</option>
                <option value="rendah">Rendah</option>
            </select>
        </div>
        <button type="submit" class="btn btn-navy">Terapkan Filter</button>
    </form>

    <div class="between mb-2">
        <div class="map-legend">
            <span class="legend-item"><span class="legend-dot" style="background:#B45309"></span>Menunggu Verifikasi</span>
            <span class="legend-item"><span class="legend-dot" style="background:#0369A1"></span>Terverifikasi</span>
            <span class="legend-item"><span class="legend-dot" style="background:#4338CA"></span>Dijadwalkan</span>
            <span class="legend-item"><span class="legend-dot" style="background:#D98218"></span>Dalam Penanganan</span>
            <span class="legend-item"><span class="legend-dot" style="background:#0D7A6D"></span>Selesai</span>
            <span class="legend-item"><span class="legend-dot" style="background:#C9362E"></span>Ditolak</span>
        </div>
        <strong id="map-result-count" style="font-size:.88rem;color:var(--navy)">Memuat data...</strong>
    </div>

    <div class="map-box map-lg" id="public-map"></div>

    <div class="card card-flush mt-3">
        <div class="card-header">
            <h3>Daftar titik sesuai filter</h3>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Tiket</th>
                        <th>Judul Kerusakan</th>
                        <th>Kategori</th>
                        <th>Wilayah</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Dukungan</th>
                    </tr>
                </thead>
                <tbody id="map-table-body">
                    <tr><td colspan="7"><span class="skel-bar" style="width:100%"></span></td></tr>
                    <tr><td colspan="7"><span class="skel-bar" style="width:82%"></span></td></tr>
                    <tr><td colspan="7"><span class="skel-bar" style="width:92%"></span></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php
$scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', () => {
  const map = window.createKcdMap('public-map', { center: [{$centerLat}, {$centerLng}], zoom: 14 });
  const layerGroup = L.layerGroup().addTo(map);

  const esc = (s) => String(s || '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

  async function loadMarkers() {
    const params = new URLSearchParams();
    const q = document.getElementById('f-q').value.trim();
    const st = document.getElementById('f-status').value;
    const kat = document.getElementById('f-kat').value;
    const wil = document.getElementById('f-wil').value;
    const prio = document.getElementById('f-prio').value;
    if (q) params.set('q', q);
    if (st) params.set('status', st);
    if (kat) params.set('kategori_id', kat);
    if (wil) params.set('wilayah_id', wil);
    if (prio) params.set('prioritas', prio);

    const res = await fetch((window.APP_BASE_URL || '') + '/api/laporan_map.php?' + params.toString());
    const json = await res.json();
    layerGroup.clearLayers();
    const tbody = document.getElementById('map-table-body');
    const cnt = document.getElementById('map-result-count');
    const data = json.data || [];
    cnt.textContent = data.length + ' titik ditemukan';

    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:1.5rem;color:#4f6276">Tidak ada laporan yang cocok dengan filter ini.</td></tr>';
      return;
    }

    const bounds = [];
    const rows = [];
    data.forEach((item) => {
      const m = L.marker([item.lat, item.lng], { icon: window.createCivicMarker(item.status_color) }).addTo(layerGroup);
      m.bindPopup(
        '<div class="map-popup">' +
          '<img src="' + esc(item.foto) + '" alt="">' +
          '<div style="font-size:11px;color:#4f6276;font-family:monospace">' + esc(item.kode_tiket) + '</div>' +
          '<h4>' + esc(item.judul) + '</h4>' +
          '<p>' + esc(item.status_label) + ' &bull; ' + esc(item.wilayah) + (item.has_after ? ' &bull; Before-After' : '') + '</p>' +
          '<a href="' + esc(item.detail_url) + '" class="btn btn-teal btn-sm btn-block">Detail &amp; linimasa</a>' +
        '</div>'
      );
      bounds.push([item.lat, item.lng]);
      rows.push(
        '<tr>' +
          '<td><a class="ticket-link" href="' + esc(item.detail_url) + '">' + esc(item.kode_tiket) + '</a></td>' +
          '<td><a href="' + esc(item.detail_url) + '" style="color:var(--navy);font-weight:500">' + esc(item.judul) + '</a><div style="font-size:12px;color:#4f6276">' + esc(item.alamat) + '</div></td>' +
          '<td>' + esc(item.kategori_nama) + '</td>' +
          '<td>' + esc(item.wilayah) + '</td>' +
          '<td><span class="prio prio-' + (item.prioritas === 'darurat' ? 'critical' : item.prioritas === 'tinggi' ? 'high' : item.prioritas === 'rendah' ? 'low' : 'normal') + '">' + esc(item.prioritas_label) + '</span></td>' +
          '<td><span class="badge" style="background:' + item.status_color + '1A;color:' + item.status_color + '">' + esc(item.status_label) + '</span></td>' +
          '<td>' + item.dukungan + '</td>' +
        '</tr>'
      );
    });
    tbody.innerHTML = rows.join('');
    if (bounds.length > 0) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 16 });
  }

  document.getElementById('map-filter-form').addEventListener('submit', (e) => {
    e.preventDefault();
    loadMarkers();
  });
  ['f-status', 'f-kat', 'f-wil', 'f-prio'].forEach((id) => {
    document.getElementById(id).addEventListener('change', loadMarkers);
  });
  loadMarkers();
});
</script>
JS;
render_public_footer(['leaflet' => true, 'scripts' => $scripts]);
