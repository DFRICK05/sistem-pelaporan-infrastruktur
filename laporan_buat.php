<?php
/**
 * Form Pembuatan Laporan Kerusakan Baru (Tahap 1)
 * Dilengkapi penanda titik lokasi Leaflet.js, tombol GPS, dan validasi upload foto.
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['pelapor', 'admin']);

$kategoris = $pdo->query("SELECT id, nama, deskripsi, sla_jam_default FROM kategori_kerusakan WHERE is_active = 1 ORDER BY nama")->fetchAll();
$wilayahs = $pdo->query("SELECT id, kelurahan, rw, rt, latitude, longitude FROM wilayah WHERE is_active = 1 ORDER BY rw, rt")->fetchAll();
$defaultLat = (float)get_setting($pdo, 'peta_lat', '-6.9236');
$defaultLng = (float)get_setting($pdo, 'peta_lng', '107.6462');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $judul = trim($_POST['judul'] ?? '');
    $kategoriId = (int)($_POST['kategori_id'] ?? 0);
    $wilayahId = (int)($_POST['wilayah_id'] ?? 0);
    $prioritas = in_array($_POST['prioritas'] ?? 'normal', ['rendah', 'normal', 'tinggi', 'darurat'], true) ? $_POST['prioritas'] : 'normal';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $patokan = trim($_POST['patokan'] ?? '');
    $lat = (float)str_replace(',', '.', trim((string)($_POST['latitude'] ?? 0)));
    $lng = (float)str_replace(',', '.', trim((string)($_POST['longitude'] ?? 0)));
    $isPublik = isset($_POST['is_publik']) ? 1 : 0;

    if (mb_strlen($judul) < 6) $errors[] = 'Judul laporan minimal 6 karakter.';
    if ($kategoriId <= 0) $errors[] = 'Pilih kategori kerusakan infrastruktur.';
    if ($wilayahId <= 0) $errors[] = 'Pilih wilayah RW/RT lokasi kejadian.';
    if (mb_strlen($deskripsi) < 15) $errors[] = 'Deskripsi kerusakan minimal 15 karakter agar mudah diverifikasi.';
    if (mb_strlen($alamat) < 6) $errors[] = 'Alamat detail lokasi wajib diisi.';
    if ($lat == 0.0 || $lng == 0.0) {
        $errors[] = 'Tentukan titik lokasi kerusakan pada peta.';
    } elseif (!is_in_kiaracondong($lat, $lng)) {
        $errors[] = 'Koordinat berada di luar wilayah layanan Kecamatan Kiaracondong, Kota Bandung (Lat -6.946 s.d. -6.896, Lng 107.628 s.d. 107.668).';
    }

    $upload = null;
    if (!$errors) {
        $upload = upload_foto($_FILES['foto_laporan'] ?? [], 'before');
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        }
    }

    if (!$errors && $upload) {
        $kodeTiket = generate_kode_tiket($pdo);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO laporan
                  (kode_tiket, user_id, kategori_id, wilayah_id, judul, deskripsi, alamat, patokan,
                   latitude, longitude, prioritas, status, foto_laporan, is_publik)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_verifikasi', ?, ?)"
            );
            $stmt->execute([
                $kodeTiket, (int)$user['id'], $kategoriId, $wilayahId, $judul, $deskripsi,
                $alamat, $patokan, $lat, $lng, $prioritas, $upload['path'], $isPublik
            ]);
            $laporanId = (int)$pdo->lastInsertId();

            $lf = $pdo->prepare(
                "INSERT INTO lampiran_foto (laporan_id, uploaded_by, jenis, file_path, caption, mime_type, file_size)
                 VALUES (?, ?, 'before', ?, ?, ?, ?)"
            );
            $lf->execute([$laporanId, (int)$user['id'], $upload['path'], 'Foto kondisi awal: ' . $judul, $upload['mime'], $upload['size']]);

            tambah_riwayat($pdo, $laporanId, (int)$user['id'], null, 'menunggu_verifikasi', 'Laporan dikirim melalui formulir digital lengkap dengan foto awal dan koordinat lokasi.');
            kirim_notifikasi_role($pdo, 'admin', $laporanId, 'Laporan Warga Baru Masuk', "Tiket baru {$kodeTiket} ({$judul}) menunggu pengecekan & persetujuan Anda.", 'warning');
            log_aktivitas($pdo, (int)$user['id'], 'buat_laporan', 'laporan', $laporanId, "Membuat tiket {$kodeTiket}");

            $pdo->commit();
            set_flash('success', "Laporan berhasil dikirim dengan kode tiket {$kodeTiket}. Pantau progres verifikasi di halaman ini.");
            redirect('laporan_detail.php?id=' . $laporanId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan laporan: ' . $e->getMessage();
        }
    }
}

$initLat = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : $defaultLat;
$initLng = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : $defaultLng;

render_app_header('Buat Laporan Baru', $user, ['nav' => 'buat', 'leaflet' => true]);
?>

<div class="between mb-2">
    <div>
        <h2 style="font-size:1.3rem">Formulir Pengaduan Infrastruktur (Tahap 1)</h2>
        <p style="font-size:.88rem;color:var(--text-muted)">Setelah dikirim, sistem menerbitkan kode tiket unik dan mengirim notifikasi otomatis ke Administrator untuk diperiksa &amp; disetujui.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error mb-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('laporan_buat.php')) ?>" enctype="multipart/form-data" class="grid-detail">
    <?= csrf_field() ?>

    <div class="card stack">
        <h3 style="font-size:1rem">Informasi Kerusakan</h3>
        <div class="form-grid">
            <div class="form-group full">
                <label for="judul">Judul laporan <span class="req">*</span></label>
                <input type="text" id="judul" name="judul" class="form-control" required maxlength="160"
                       value="<?= e($_POST['judul'] ?? '') ?>" placeholder="Contoh: Jalan berlubang lebar di Jl. Ibrahim Adjie depan Pasar Kiaracondong">
            </div>

            <div class="form-group">
                <label for="kategori_id">Kategori kerusakan <span class="req">*</span></label>
                <select id="kategori_id" name="kategori_id" class="form-control" required>
                    <option value="">-- Pilih kategori --</option>
                    <?php foreach ($kategoris as $k): ?>
                        <option value="<?= (int)$k['id'] ?>" <?= (int)($_POST['kategori_id'] ?? 0) === (int)$k['id'] ? 'selected' : '' ?>>
                            <?= e($k['nama']) ?> (SLA <?= (int)$k['sla_jam_default'] ?> jam)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="wilayah_id">Wilayah RW/RT <span class="req">*</span></label>
                <select id="wilayah_id" name="wilayah_id" class="form-control" required>
                    <option value="">-- Pilih RW/RT --</option>
                    <?php foreach ($wilayahs as $w): ?>
                        <option value="<?= (int)$w['id'] ?>"
                                data-lat="<?= e($w['latitude']) ?>" data-lng="<?= e($w['longitude']) ?>"
                                <?= (int)($_POST['wilayah_id'] ?? $user['wilayah_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>>
                            Kel. <?= e($w['kelurahan']) ?> &mdash; RW <?= e($w['rw']) ?> / RT <?= e($w['rt']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="prioritas">Perkiraan tingkat urgensi</label>
                <select id="prioritas" name="prioritas" class="form-control">
                    <option value="normal" <?= ($_POST['prioritas'] ?? 'normal') === 'normal' ? 'selected' : '' ?>>Normal &mdash; Perlu perbaikan rutin</option>
                    <option value="tinggi" <?= ($_POST['prioritas'] ?? '') === 'tinggi' ? 'selected' : '' ?>>Tinggi &mdash; Mengganggu aktivitas warga</option>
                    <option value="darurat" <?= ($_POST['prioritas'] ?? '') === 'darurat' ? 'selected' : '' ?>>Darurat &mdash; Membahayakan keselamatan</option>
                    <option value="rendah" <?= ($_POST['prioritas'] ?? '') === 'rendah' ? 'selected' : '' ?>>Rendah &mdash; Kerusakan minor</option>
                </select>
                <span class="form-hint">Prioritas akhir ditetapkan oleh Administrator saat pengecekan &amp; approve.</span>
            </div>

            <div class="form-group">
                <label for="patokan">Patokan lokasi terdekat</label>
                <input type="text" id="patokan" name="patokan" class="form-control"
                       value="<?= e($_POST['patokan'] ?? '') ?>" placeholder="Mis. Sebelah minimarket / depan mushola">
            </div>

            <div class="form-group full">
                <label for="alamat">Alamat lengkap lokasi <span class="req">*</span></label>
                <input type="text" id="alamat" name="alamat" class="form-control" required
                       value="<?= e($_POST['alamat'] ?? '') ?>" placeholder="Otomatis terisi saat titik peta / koordinat dipilih">
                <span class="form-hint" id="alamat-status">Klik peta, geser pin, atau isi koordinat manual — alamat akan terisi otomatis.</span>
            </div>

            <div class="form-group full">
                <label for="deskripsi">Deskripsi kondisi kerusakan <span class="req">*</span></label>
                <textarea id="deskripsi" name="deskripsi" class="form-control" required
                          placeholder="Jelaskan ukuran, tingkat keparahan, sejak kapan terjadi, dan dampaknya bagi warga sekitar..."><?= e($_POST['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-group full">
                <label>Foto bukti kondisi awal (before) <span class="req">*</span></label>
                <div class="dropzone">
                    <input type="file" name="foto_laporan" accept="image/jpeg,image/png,image/webp" required>
                    <div class="dropzone-label"><strong>Klik untuk pilih foto</strong> atau seret gambar ke sini (JPG, PNG, WEBP &bull; maks. 5 MB)</div>
                    <img class="dropzone-preview" alt="Pratinjau foto" style="display:none">
                </div>
            </div>

            <div class="form-group full">
                <label style="display:flex;align-items:center;gap:.5rem;font-weight:500">
                    <input type="checkbox" name="is_publik" value="1" <?= !isset($_POST['judul']) || isset($_POST['is_publik']) ? 'checked' : '' ?>>
                    Tampilkan laporan ini pada peta publik sebaran kerusakan
                </label>
            </div>
        </div>
    </div>

    <div class="card stack">
        <div class="between">
            <h3 style="font-size:1rem">Penanda Titik Lokasi Peta</h3>
            <button type="button" class="btn btn-outline btn-sm" id="btn-gps">Gunakan GPS Saya</button>
        </div>
        <p class="form-hint">Klik peta, geser pin, atau <strong>ketik/tempel koordinat manual</strong> (contoh: <code class="mono">-6.9236, 107.6462</code>).</p>
        <div id="picker-map" class="map-box" style="height:340px"></div>
        <div class="form-grid">
            <div class="form-group">
                <label for="latitude">Latitude</label>
                <input type="text" id="latitude" name="latitude" inputmode="decimal" class="form-control mono" required value="<?= e((string)$initLat) ?>" placeholder="-6.92360000">
            </div>
            <div class="form-group">
                <label for="longitude">Longitude</label>
                <input type="text" id="longitude" name="longitude" inputmode="decimal" class="form-control mono" required value="<?= e((string)$initLng) ?>" placeholder="107.64620000">
            </div>
        </div>
        <button type="button" class="btn btn-navy btn-sm btn-block" id="btn-go-coord">Pindah ke Koordinat &amp; Isi Alamat Otomatis</button>
        <span class="form-hint" id="coord-status" style="margin-top:-.5rem"></span>
        <button type="submit" class="btn btn-teal btn-lg btn-block mt-1">Kirim Laporan &amp; Terbitkan Tiket</button>
    </div>
</form>

<?php
$scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', () => {
  const latInput = document.getElementById('latitude');
  const lngInput = document.getElementById('longitude');
  const alamatInput = document.getElementById('alamat');
  const alamatStatus = document.getElementById('alamat-status');
  const coordStatus = document.getElementById('coord-status');
  const wilayahSelect = document.getElementById('wilayah_id');

  const map = window.createKcdMap('picker-map', { center: [{$initLat}, {$initLng}], zoom: 15 });

  const marker = L.marker([{$initLat}, {$initLng}], { draggable: true }).addTo(map);
  let geocodeTimer = null;
  let lastReqId = 0;

  const normalizeNum = (val) => parseFloat(String(val || '').trim().replace(',', '.'));

  const autoMatchWilayah = (kelName) => {
    if (!kelName || !wilayahSelect) return;
    const target = kelName.toLowerCase().replace(/\s+/g, '');
    Array.from(wilayahSelect.options).forEach((opt) => {
      if (!opt.value) return;
      const optText = opt.textContent.toLowerCase().replace(/\s+/g, '');
      if (optText.includes(target)) {
        wilayahSelect.value = opt.value;
      }
    });
  };

  const reverseGeocode = async (lat, lng) => {
    const reqId = ++lastReqId;
    if (alamatStatus) {
      alamatStatus.textContent = 'Mengambil alamat otomatis dari koordinat...';
      alamatStatus.style.color = 'var(--teal)';
    }
    try {
      const url = (window.APP_BASE_URL || '') + '/api/reverse_geocode.php?lat=' + encodeURIComponent(lat) + '&lng=' + encodeURIComponent(lng);
      const res = await fetch(url);
      const data = await res.json();
      if (reqId !== lastReqId) return;
      if (data.ok && data.alamat) {
        alamatInput.value = data.alamat;
        if (data.kelurahan) autoMatchWilayah(data.kelurahan);
        if (alamatStatus) {
          alamatStatus.textContent = 'Alamat terisi otomatis. Anda masih bisa mengeditnya jika perlu detail lebih spesifik.';
          alamatStatus.style.color = 'var(--teal-dark)';
        }
      } else {
        if (alamatStatus) {
          alamatStatus.textContent = data.message || 'Alamat otomatis tidak ditemukan, silakan lengkapi manual.';
          alamatStatus.style.color = 'var(--amber)';
        }
      }
    } catch (err) {
      if (reqId !== lastReqId) return;
      if (alamatStatus) {
        alamatStatus.textContent = 'Gagal terhubung ke layanan alamat. Silakan isi alamat secara manual.';
        alamatStatus.style.color = 'var(--amber)';
      }
    }
  };

  const setCoord = (lat, lng, options = {}) => {
    if (!window.isInKiaracondong(lat, lng)) {
      if (coordStatus) {
        coordStatus.textContent = 'Lokasi di luar wilayah layanan Kecamatan Kiaracondong, Kota Bandung.';
        coordStatus.style.color = 'var(--red)';
      }
      marker.setLatLng([normalizeNum(latInput.value) || window.KCD_CENTER[0], normalizeNum(lngInput.value) || window.KCD_CENTER[1]]);
      return false;
    }
    const pan = options.pan === true;
    const zoom = options.zoom || 17;
    const geocode = options.geocode !== false;
    latInput.value = Number(lat).toFixed(8);
    lngInput.value = Number(lng).toFixed(8);
    marker.setLatLng([lat, lng]);
    if (pan) map.setView([lat, lng], Math.min(window.KCD_MAX_ZOOM, Math.max(window.KCD_MIN_ZOOM, zoom)));
    if (coordStatus) coordStatus.textContent = '';
    if (geocode) {
      clearTimeout(geocodeTimer);
      geocodeTimer = setTimeout(() => reverseGeocode(lat, lng), 220);
    }
    return true;
  };

  const parsePairAndJump = (rawText) => {
    const match = String(rawText || '').trim().match(/^(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)$/);
    if (!match) return false;
    const la = normalizeNum(match[1]);
    const ln = normalizeNum(match[2]);
    if (!isNaN(la) && !isNaN(ln) && la >= -90 && la <= 90 && ln >= -180 && ln <= 180) {
      if (setCoord(la, ln, { pan: true, zoom: 17, geocode: true })) {
        if (coordStatus) {
          coordStatus.textContent = 'Peta dipindahkan ke koordinat ' + la.toFixed(6) + ', ' + ln.toFixed(6);
          coordStatus.style.color = 'var(--teal-dark)';
        }
      }
      return true;
    }
    return false;
  };

  const goToManualCoord = () => {
    // Cek jika user menempel pasangan lat,lng di kolom latitude
    if (parsePairAndJump(latInput.value)) return;
    const la = normalizeNum(latInput.value);
    const ln = normalizeNum(lngInput.value);
    if (isNaN(la) || isNaN(ln) || la < -90 || la > 90 || ln < -180 || ln > 180) {
      if (coordStatus) {
        coordStatus.textContent = 'Koordinat tidak valid. Contoh yang benar: Lat -6.9236, Lng 107.6462.';
        coordStatus.style.color = 'var(--red)';
      }
      return;
    }
    if (setCoord(la, ln, { pan: true, zoom: 17, geocode: true })) {
      if (coordStatus) {
        coordStatus.textContent = 'Peta dipindahkan ke koordinat ' + la.toFixed(6) + ', ' + ln.toFixed(6);
        coordStatus.style.color = 'var(--teal-dark)';
      }
    }
  };

  // Interaksi klik/drag peta
  marker.on('dragend', () => {
    const pos = marker.getLatLng();
    setCoord(pos.lat, pos.lng, { pan: false, geocode: true });
  });
  map.on('click', (e) => setCoord(e.latlng.lat, e.latlng.lng, { pan: false, geocode: true }));

  // Input manual koordinat (tombol, Enter, blur, dan paste Google Maps pair)
  document.getElementById('btn-go-coord').addEventListener('click', goToManualCoord);
  [latInput, lngInput].forEach((el) => {
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        goToManualCoord();
      }
    });
    el.addEventListener('change', goToManualCoord);
    el.addEventListener('paste', (e) => {
      const txt = (e.clipboardData || window.clipboardData).getData('text');
      if (parsePairAndJump(txt)) {
        e.preventDefault();
      }
    });
  });

  wilayahSelect.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    if (opt && opt.dataset.lat && opt.dataset.lng) {
      const la = parseFloat(opt.dataset.lat), ln = parseFloat(opt.dataset.lng);
      setCoord(la, ln, { pan: true, zoom: 16, geocode: true });
    }
  });

  document.getElementById('btn-gps').addEventListener('click', () => {
    if (!navigator.geolocation) return alert('Peramban tidak mendukung geolokasi.');
    navigator.geolocation.getCurrentPosition(
      (pos) => setCoord(pos.coords.latitude, pos.coords.longitude, { pan: true, zoom: 17, geocode: true }),
      () => alert('Tidak dapat mengambil lokasi GPS. Silakan klik titik atau ketik koordinat manual.')
    );
  });
});
</script>
JS;
render_app_footer(['leaflet' => true, 'scripts' => $scripts]);
