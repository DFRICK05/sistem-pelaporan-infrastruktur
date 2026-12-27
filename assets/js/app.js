/**
 * SIPRASKU Frontend Interactive Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  // Alert dismiss
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });

  // Mobile public navigation toggle
  document.querySelectorAll('[data-toggle="public-nav"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const nav = document.getElementById('public-nav');
      if (nav) nav.classList.toggle('open');
    });
  });

  // Dashboard sidebar toggle
  document.querySelectorAll('[data-toggle="sidebar"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const shell = document.getElementById('app-shell');
      if (shell) shell.classList.toggle('sidebar-open');
    });
  });

  // Interactive Before–After Slider
  document.querySelectorAll('.ba-slider').forEach((slider) => {
    const range = slider.querySelector('.ba-range');
    const afterWrap = slider.querySelector('.ba-after-wrap');
    const handle = slider.querySelector('.ba-handle');
    if (!range || !afterWrap || !handle) return;

    const update = (val) => {
      const pct = Math.max(0, Math.min(100, Number(val)));
      afterWrap.style.clipPath = `inset(0 0 0 ${pct}%)`;
      handle.style.left = `${pct}%`;
    };
    range.addEventListener('input', (e) => update(e.target.value));
    update(range.value || 50);
  });

  // Dropzone image preview
  document.querySelectorAll('.dropzone').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const preview = zone.querySelector('.dropzone-preview');
    const label = zone.querySelector('.dropzone-label');
    if (!input) return;

    zone.addEventListener('click', (e) => {
      if (e.target !== input) input.click();
    });

    ['dragenter', 'dragover'].forEach((evt) => {
      zone.addEventListener(evt, (e) => {
        e.preventDefault();
        zone.classList.add('dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      zone.addEventListener(evt, (e) => {
        e.preventDefault();
        zone.classList.remove('dragover');
      });
    });
    zone.addEventListener('drop', (e) => {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
      }
    });

    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      if (label) label.textContent = `File dipilih: ${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
      if (preview) {
        const reader = new FileReader();
        reader.onload = (ev) => {
          preview.src = ev.target.result;
          preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // Demo quick-fill buttons on Login page
  document.querySelectorAll('.demo-btn[data-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const emailInput = document.getElementById('login-email');
      const passInput = document.getElementById('login-password');
      if (emailInput) emailInput.value = btn.dataset.email;
      if (passInput) passInput.value = btn.dataset.password || 'password123';
    });
  });

  // Dukungan (upvote) AJAX toggle
  document.querySelectorAll('[data-dukungan-id]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.dukunganId;
      btn.disabled = true;
      try {
        const res = await fetch(`${window.APP_BASE_URL || ''}/api/dukungan_toggle.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.CSRF_TOKEN || '',
          },
          body: JSON.stringify({ laporan_id: Number(id) }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          alert(data.message || 'Silakan masuk terlebih dahulu untuk memberi dukungan.');
          return;
        }
        const countEl = btn.querySelector('.dukungan-count');
        if (countEl) countEl.textContent = data.count;
        btn.classList.toggle('btn-teal', !!data.supported);
        btn.classList.toggle('btn-outline', !data.supported);
        const textEl = btn.querySelector('.dukungan-text');
        if (textEl) textEl.textContent = data.supported ? 'Didukung' : 'Saya Juga Terdampak';
      } catch (err) {
        alert('Gagal memperbarui dukungan. Periksa koneksi Anda.');
      } finally {
        btn.disabled = false;
      }
    });
  });
});

/**
 * Helper membuat marker Leaflet custom berdasarkan status laporan
 */
window.createCivicMarker = function (color) {
  return L.divIcon({
    className: 'civic-pin-wrapper',
    html: `<div class="civic-pin" style="background:${color};"></div>`,
    iconSize: [24, 24],
    iconAnchor: [12, 24],
    popupAnchor: [0, -22],
  });
};

window.statusColorMap = {
  menunggu_verifikasi: '#B45309',
  terverifikasi: '#0369A1',
  dijadwalkan: '#4338CA',
  dikerjakan: '#D98218',
  selesai: '#0D7A6D',
  ditolak: '#C9362E',
};

/**
 * Batas peta khusus Kecamatan Kiaracondong, Kota Bandung
 * Mencegah zoom out ke seluruh dunia / geser keluar wilayah layanan.
 */
window.KCD_BOUNDS = [
  [-6.9460, 107.6280], // Barat-Daya (SW)
  [-6.8960, 107.6680], // Timur-Laut (NE)
];
window.KCD_CENTER = [-6.9236, 107.6462];
window.KCD_MIN_ZOOM = 13;
window.KCD_MAX_ZOOM = 18;

window.isInKiaracondong = function (lat, lng) {
  return (
    lat >= window.KCD_BOUNDS[0][0] &&
    lat <= window.KCD_BOUNDS[1][0] &&
    lng >= window.KCD_BOUNDS[0][1] &&
    lng <= window.KCD_BOUNDS[1][1]
  );
};

window.createKcdMap = function (elId, options) {
  const opts = options || {};
  const center = opts.center || window.KCD_CENTER;
  const zoom = Math.max(window.KCD_MIN_ZOOM, Math.min(window.KCD_MAX_ZOOM, opts.zoom || 14));
  const mapOpts = {
    center: center,
    zoom: zoom,
    minZoom: window.KCD_MIN_ZOOM,
    maxZoom: window.KCD_MAX_ZOOM,
    maxBounds: window.KCD_BOUNDS,
    maxBoundsViscosity: 1.0,
    worldCopyJump: false,
    scrollWheelZoom: opts.scrollWheelZoom !== undefined ? opts.scrollWheelZoom : true,
  };

  const map = L.map(elId, mapOpts);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    minZoom: window.KCD_MIN_ZOOM,
    maxZoom: window.KCD_MAX_ZOOM,
    noWrap: true,
    attribution: '&copy; OpenStreetMap &bull; Area Layanan Kec. Kiaracondong',
  }).addTo(map);

  // Garis batas tipis area layanan Kec. Kiaracondong
  L.rectangle(window.KCD_BOUNDS, {
    color: '#0D7A6D',
    weight: 2,
    dashArray: '6, 6',
    fill: false,
    opacity: 0.65,
    interactive: false,
  }).addTo(map);

  return map;
};
