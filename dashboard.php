<?php
/**
 * Dasbor Cerdas Multi-Peran (Warga, Ketua RT/RW, Admin Kelurahan, Petugas Teknis)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_login($pdo);
$role = $user['role'];

$kpi = [];
$listTitle = 'Laporan Terbaru';
$rows = [];
$chartData = null;

if ($role === 'pelapor') {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status IN ('terverifikasi','dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
         FROM laporan WHERE user_id = ?"
    );
    $stmt->execute([(int)$user['id']]);
    $kpi = $stmt->fetch();

    $list = $pdo->prepare("SELECT * FROM v_laporan_lengkap WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
    $list->execute([(int)$user['id']]);
    $rows = $list->fetchAll();
    $listTitle = 'Laporan Saya Terbaru';
} elseif ($role === 'rt_rw') {
    $wId = (int)($user['wilayah_id'] ?? 0);
    $whereW = $wId ? "WHERE wilayah_id = {$wId}" : "";
    $kpi = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'terverifikasi' THEN 1 ELSE 0 END) AS terverifikasi,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
         FROM laporan {$whereW}"
    )->fetch();

    $sql = "SELECT * FROM v_laporan_lengkap {$whereW}
            ORDER BY FIELD(status,'menunggu_verifikasi','terverifikasi','dijadwalkan','dikerjakan','selesai','ditolak'),
                     FIELD(prioritas,'darurat','tinggi','normal','rendah'),
                     created_at DESC
            LIMIT 10";
    $rows = $pdo->query($sql)->fetchAll();
    $listTitle = 'Antrean Verifikasi Wilayah ' . ($user['rw'] ? 'RW ' . $user['rw'] : '');
} elseif ($role === 'petugas') {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'dijadwalkan' THEN 1 ELSE 0 END) AS terjadwal,
                SUM(CASE WHEN status = 'dikerjakan' THEN 1 ELSE 0 END) AS dikerjakan,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
         FROM laporan WHERE petugas_id = ?"
    );
    $stmt->execute([(int)$user['id']]);
    $kpi = $stmt->fetch();

    $list = $pdo->prepare(
        "SELECT * FROM v_laporan_lengkap
         WHERE petugas_id = ?
         ORDER BY FIELD(status,'dikerjakan','dijadwalkan','selesai'), FIELD(prioritas,'darurat','tinggi','normal','rendah')
         LIMIT 10"
    );
    $list->execute([(int)$user['id']]);
    $rows = $list->fetchAll();
    $listTitle = 'Daftar Surat Tugas Lapangan Saya';
} else {
    // admin
    $kpi = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'terverifikasi' THEN 1 ELSE 0 END) AS siap_disposisi,
                SUM(CASE WHEN status IN ('dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
         FROM laporan"
    )->fetch();

    $rows = $pdo->query(
        "SELECT * FROM v_laporan_lengkap
         ORDER BY FIELD(status,'terverifikasi','menunggu_verifikasi','dikerjakan','dijadwalkan','selesai','ditolak'),
                  FIELD(prioritas,'darurat','tinggi','normal','rendah'),
                  created_at DESC
         LIMIT 10"
    )->fetchAll();
    $listTitle = 'Prioritas Tindak Lanjut Kelurahan';

    $catStats = $pdo->query("SELECT nama, total_laporan, selesai, warna_hex FROM v_statistik_kategori WHERE total_laporan > 0")->fetchAll();
    $statusStats = $pdo->query("SELECT status, COUNT(*) AS jml FROM laporan GROUP BY status")->fetchAll();
    $chartData = ['kategori' => $catStats, 'status' => $statusStats];
}

render_app_header('Dasbor', $user, ['nav' => 'dashboard', 'charts' => ($role === 'admin')]);
?>

<div class="between mb-2">
    <div>
        <h2 style="font-size:1.35rem">Halo, <?= e($user['nama']) ?></h2>
        <p style="color:var(--text-muted);font-size:.9rem">
            <?= e(role_label($role)) ?>
            <?php if ($user['rw']): ?> &bull; Wilayah RW <?= e($user['rw']) ?>/RT <?= e($user['rt']) ?><?php endif; ?>
            <?php if ($user['dinas_singkatan']): ?> &bull; <?= e($user['dinas_singkatan']) ?><?php endif; ?>
        </p>
    </div>
    <div class="row">
        <?php if ($role === 'pelapor' || $role === 'admin'): ?>
            <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal">+ Buat Laporan Baru</a>
        <?php elseif ($role === 'rt_rw'): ?>
            <a href="<?= e(url('verifikasi.php')) ?>" class="btn btn-amber">Buka Antrean Verifikasi</a>
        <?php elseif ($role === 'petugas'): ?>
            <a href="<?= e(url('penugasan.php')) ?>" class="btn btn-teal">Lihat Tugas Aktif</a>
        <?php endif; ?>
    </div>
</div>

<div class="kpi-grid">
    <?php if ($role === 'pelapor'): ?>
        <div class="kpi-card"><div class="kpi-label">Total Laporan Saya</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Semua tiket yang pernah dikirim</div></div>
        <div class="kpi-card amber"><div class="kpi-label">Menunggu Verifikasi</div><div class="kpi-value"><?= (int)$kpi['menunggu'] ?></div><div class="kpi-sub">Antrean pengecekan RT/RW</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Sedang Diproses</div><div class="kpi-value"><?= (int)$kpi['diproses'] ?></div><div class="kpi-sub">Terverifikasi / Dikerjakan</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Diperbaiki</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Lengkap dengan bukti foto</div></div>
    <?php elseif ($role === 'rt_rw'): ?>
        <div class="kpi-card"><div class="kpi-label">Total di Wilayah</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Laporan masuk RW Anda</div></div>
        <div class="kpi-card red"><div class="kpi-label">Perlu Diverifikasi</div><div class="kpi-value"><?= (int)$kpi['menunggu'] ?></div><div class="kpi-sub">Menunggu tinjauan lapangan</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Diteruskan ke Kelurahan</div><div class="kpi-value"><?= (int)$kpi['terverifikasi'] ?></div><div class="kpi-sub">Menunggu disposisi admin</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Tuntas</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Telah ditutup petugas</div></div>
    <?php elseif ($role === 'petugas'): ?>
        <div class="kpi-card"><div class="kpi-label">Total Penugasan</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Berdasarkan surat tugas</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Dijadwalkan</div><div class="kpi-value"><?= (int)$kpi['terjadwal'] ?></div><div class="kpi-sub">Siap dimulai di lapangan</div></div>
        <div class="kpi-card amber"><div class="kpi-label">Sedang Dikerjakan</div><div class="kpi-value"><?= (int)$kpi['dikerjakan'] ?></div><div class="kpi-sub">Wajib unggah bukti selesai</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Dikerjakan</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Dokumentasi lengkap</div></div>
    <?php else: ?>
        <div class="kpi-card"><div class="kpi-label">Total Laporan</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Menunggu verifikasi: <?= (int)$kpi['menunggu'] ?></div></div>
        <div class="kpi-card red"><div class="kpi-label">Siap Disposisi</div><div class="kpi-value"><?= (int)$kpi['siap_disposisi'] ?></div><div class="kpi-sub">Perlu penerbitan surat tugas</div></div>
        <div class="kpi-card amber"><div class="kpi-label">Dalam Penanganan</div><div class="kpi-value"><?= (int)$kpi['diproses'] ?></div><div class="kpi-sub">Dijadwalkan &amp; dikerjakan</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Diperbaiki</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Terverifikasi foto before-after</div></div>
    <?php endif; ?>
</div>

<?php if ($role === 'admin' && $chartData): ?>
<div class="grid-2 mb-3">
    <div class="card">
        <h3 style="font-size:.98rem;margin-bottom:.75rem">Laporan per Kategori Kerusakan</h3>
        <div style="height:240px;position:relative"><canvas id="chartKategori"></canvas></div>
    </div>
    <div class="card">
        <h3 style="font-size:.98rem;margin-bottom:.75rem">Distribusi Status Tiket</h3>
        <div style="height:240px;position:relative"><canvas id="chartStatus"></canvas></div>
    </div>
</div>
<?php endif; ?>

<div class="card card-flush">
    <div class="card-header">
        <h3><?= e($listTitle) ?></h3>
        <?php if ($role === 'pelapor'): ?>
            <a href="<?= e(url('laporan_saya.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua</a>
        <?php elseif ($role === 'admin'): ?>
            <a href="<?= e(url('rekapitulasi.php')) ?>" class="btn btn-outline btn-sm">Rekapitulasi &amp; Cetak</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
        <?php if (!$rows): ?>
            <div class="empty-state">
                <h3>Belum ada laporan</h3>
                <p>Data laporan yang relevan dengan peran Anda akan tampil di sini.</p>
                <?php if ($role === 'pelapor'): ?>
                    <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal btn-sm">Buat Laporan Pertama</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Judul &amp; Lokasi</th>
                    <th>Kategori</th>
                    <th>Wilayah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $sm = status_meta($r['status']);
                    $pm = prioritas_meta($r['prioritas']);
                ?>
                <tr>
                    <td><a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['kode_tiket']) ?></a></td>
                    <td>
                        <div style="font-weight:600;color:var(--navy)"><?= e($r['judul']) ?></div>
                        <div style="font-size:.78rem;color:var(--text-muted)"><?= e($r['alamat']) ?></div>
                    </td>
                    <td><?= e($r['kategori_nama']) ?></td>
                    <td>RW <?= e($r['rw']) ?>/RT <?= e($r['rt']) ?></td>
                    <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                    <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                    <td style="white-space:nowrap;font-size:.82rem;color:var(--text-muted)"><?= e(format_tanggal($r['created_at'])) ?></td>
                    <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn btn-outline btn-sm">Detail</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php
$scripts = '';
if ($role === 'admin' && $chartData) {
    $katLabels = json_encode(array_column($chartData['kategori'], 'nama'));
    $katTotal = json_encode(array_map('intval', array_column($chartData['kategori'], 'total_laporan')));
    $katDone = json_encode(array_map('intval', array_column($chartData['kategori'], 'selesai')));
    $stLabels = json_encode(array_map(fn($x) => status_meta($x['status'])['short'], $chartData['status']));
    $stCounts = json_encode(array_map('intval', array_column($chartData['status'], 'jml')));
    $stColors = json_encode(array_map(fn($x) => status_meta($x['status'])['color'], $chartData['status']));

    $scripts = <<<JS
<script>
new Chart(document.getElementById('chartKategori'), {
  type: 'bar',
  data: {
    labels: {$katLabels},
    datasets: [
      { label: 'Total', data: {$katTotal}, backgroundColor: '#0F2744', borderRadius: 4 },
      { label: 'Selesai', data: {$katDone}, backgroundColor: '#0D7A6D', borderRadius: 4 }
    ]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
new Chart(document.getElementById('chartStatus'), {
  type: 'doughnut',
  data: {
    labels: {$stLabels},
    datasets: [{ data: {$stCounts}, backgroundColor: {$stColors}, borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
});
</script>
JS;
}
render_app_footer(['charts' => ($role === 'admin'), 'scripts' => $scripts]);
