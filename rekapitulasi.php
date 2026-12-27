<?php
/**
 * Rekapitulasi Bulanan, Evaluasi Musrenbang, Grafik Chart.js, Cetak PDF & Ekspor CSV
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['admin']);

// Ekspor CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_infrastruktur_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Tiket', 'Judul', 'Kategori', 'Kelurahan', 'RW', 'RT', 'Prioritas', 'Status', 'Pelapor', 'Petugas', 'Surat Tugas', 'Estimasi Biaya', 'Dukungan', 'Rating', 'Tanggal Lapor', 'Tanggal Selesai']);
    $rows = $pdo->query("SELECT kode_tiket, judul, kategori_nama, kelurahan, rw, rt, prioritas, status, pelapor_nama, petugas_nama, nomor_surat_tugas, estimasi_biaya, dukungan_count, rating_skor, created_at, tgl_selesai FROM v_laporan_lengkap ORDER BY created_at DESC")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out);
    log_aktivitas($pdo, (int)$user['id'], 'export_csv', 'rekapitulasi', null, 'Mengunduh rekapitulasi CSV');
    exit;
}

$summary = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
            COALESCE(SUM(estimasi_biaya), 0) AS total_biaya,
            ROUND(AVG(CASE WHEN tgl_selesai IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, tgl_selesai) END), 1) AS avg_jam
     FROM laporan"
)->fetch();

$perKategori = $pdo->query("SELECT * FROM v_statistik_kategori ORDER BY total_laporan DESC")->fetchAll();
$perWilayah = $pdo->query("SELECT * FROM v_statistik_wilayah ORDER BY total_laporan DESC")->fetchAll();
$perDinas = $pdo->query(
    "SELECT d.singkatan, d.nama_dinas,
            COUNT(l.id) AS total_ditugaskan,
            SUM(CASE WHEN l.status IN ('dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS sedang_aktif,
            SUM(CASE WHEN l.status = 'selesai' THEN 1 ELSE 0 END) AS total_selesai,
            ROUND(AVG(r.skor), 2) AS rata_rating
     FROM dinas_instansi d
     LEFT JOIN laporan l ON l.dinas_id = d.id
     LEFT JOIN rating_penanganan r ON r.laporan_id = l.id
     GROUP BY d.id, d.singkatan, d.nama_dinas
     ORDER BY total_ditugaskan DESC"
)->fetchAll();

render_app_header('Rekapitulasi & Laporan Musrenbang', $user, ['nav' => 'rekap', 'charts' => true]);
?>

<div class="between mb-2 no-print">
    <div>
        <h2 style="font-size:1.35rem">Rekapitulasi &amp; Statistik Infrastruktur</h2>
        <p style="font-size:.88rem;color:var(--text-muted)">Ringkasan berbasis view SQL (<code>v_statistik_kategori</code>, <code>v_statistik_wilayah</code>) dan agregasi dinas pelaksana untuk bahan evaluasi Musrenbang.</p>
    </div>
    <div class="row">
        <a href="?export=csv" class="btn btn-outline btn-sm">Ekspor CSV</a>
        <button onclick="window.print()" class="btn btn-navy btn-sm">Cetak Laporan / PDF</button>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label">Total Tiket</div><div class="kpi-value"><?= (int)$summary['total'] ?></div><div class="kpi-sub">Ditolak: <?= (int)$summary['ditolak'] ?></div></div>
    <div class="kpi-card teal"><div class="kpi-label">Tingkat Penyelesaian</div><div class="kpi-value"><?= $summary['total'] ? round(($summary['selesai'] / $summary['total']) * 100) : 0 ?>%</div><div class="kpi-sub"><?= (int)$summary['selesai'] ?> laporan tuntas</div></div>
    <div class="kpi-card amber"><div class="kpi-label">Rata-rata Waktu Tuntas</div><div class="kpi-value"><?= e((string)($summary['avg_jam'] ?: 0)) ?>j</div><div class="kpi-sub">Dari lapor hingga selesai</div></div>
    <div class="kpi-card blue"><div class="kpi-label">Estimasi Anggaran</div><div class="kpi-value" style="font-size:1.35rem"><?= e(format_rupiah($summary['total_biaya'])) ?></div><div class="kpi-sub">Total disposisi tercatat</div></div>
</div>

<div class="grid-2 mb-3">
    <div class="card">
        <h3 style="font-size:.98rem;margin-bottom:.75rem">Grafik Total vs Selesai per Kategori</h3>
        <div style="height:250px;position:relative"><canvas id="rekapKatChart"></canvas></div>
    </div>
    <div class="card">
        <h3 style="font-size:.98rem;margin-bottom:.75rem">Grafik Beban Laporan per RW/RT</h3>
        <div style="height:250px;position:relative"><canvas id="rekapWilChart"></canvas></div>
    </div>
</div>

<div class="card card-flush mb-3">
    <div class="card-header"><h3>Rekapitulasi per Kategori Kerusakan</h3></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Kategori</th><th>Dinas Terkait</th><th>Total</th><th>Aktif</th><th>Selesai</th><th>Ditolak</th><th>Dukungan</th><th>% Tuntas</th></tr></thead>
            <tbody>
                <?php foreach ($perKategori as $k): ?>
                <tr>
                    <td><strong><?= e($k['nama']) ?></strong></td>
                    <td><?= e($k['dinas_singkatan'] ?: '-') ?></td>
                    <td><?= (int)$k['total_laporan'] ?></td>
                    <td><?= (int)$k['aktif'] ?></td>
                    <td><?= (int)$k['selesai'] ?></td>
                    <td><?= (int)$k['ditolak'] ?></td>
                    <td><?= (int)$k['total_dukungan'] ?></td>
                    <td><strong style="color:var(--teal)"><?= e((string)$k['persen_tuntas']) ?>%</strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="stack">
    <div class="card card-flush">
        <div class="card-header"><h3>Rekapitulasi per Wilayah RW/RT</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Wilayah</th><th>Ketua</th><th>Total</th><th>Selesai</th><th>Rata Jam</th><th>Rating</th></tr></thead>
                <tbody>
                    <?php foreach ($perWilayah as $w): ?>
                    <tr>
                        <td style="white-space:nowrap"><strong>RW <?= e($w['rw']) ?> / RT <?= e($w['rt']) ?></strong></td>
                        <td><?= e($w['nama_ketua']) ?></td>
                        <td><?= (int)$w['total_laporan'] ?></td>
                        <td><?= (int)$w['selesai'] ?></td>
                        <td><?= e((string)($w['rata_jam_selesai'] ?: '-')) ?></td>
                        <td style="white-space:nowrap"><?= $w['rata_rating'] ? e((string)$w['rata_rating']) . ' &#9733;' : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-flush">
        <div class="card-header"><h3>Rekapitulasi per Dinas Pelaksana</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Dinas / Unit</th><th>Ditugaskan</th><th>Aktif</th><th>Selesai</th><th>Rating</th></tr></thead>
                <tbody>
                    <?php foreach ($perDinas as $p): ?>
                    <tr>
                        <td><strong><?= e($p['singkatan']) ?></strong><div style="font-size:.75rem;color:var(--text-muted)"><?= e($p['nama_dinas']) ?></div></td>
                        <td><?= (int)$p['total_ditugaskan'] ?></td>
                        <td><?= (int)$p['sedang_aktif'] ?></td>
                        <td><?= (int)$p['total_selesai'] ?></td>
                        <td style="white-space:nowrap"><?= $p['rata_rating'] ? e((string)$p['rata_rating']) . ' &#9733;' : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$katL = json_encode(array_column($perKategori, 'nama'));
$katT = json_encode(array_map('intval', array_column($perKategori, 'total_laporan')));
$katS = json_encode(array_map('intval', array_column($perKategori, 'selesai')));
$wilL = json_encode(array_map(fn($w) => 'RW ' . $w['rw'] . '/RT ' . $w['rt'], $perWilayah));
$wilT = json_encode(array_map('intval', array_column($perWilayah, 'total_laporan')));
$scripts = <<<JS
<script>
new Chart(document.getElementById('rekapKatChart'), {
  type: 'bar',
  data: { labels: {$katL}, datasets: [
    { label: 'Total', data: {$katT}, backgroundColor: '#0F2744', borderRadius: 4 },
    { label: 'Selesai', data: {$katS}, backgroundColor: '#0D7A6D', borderRadius: 4 }
  ]},
  options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
new Chart(document.getElementById('rekapWilChart'), {
  type: 'bar',
  data: { labels: {$wilL}, datasets: [{ label: 'Total Laporan', data: {$wilT}, backgroundColor: '#D98218', borderRadius: 4 }] },
  options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
</script>
JS;
render_app_footer(['charts' => true, 'scripts' => $scripts]);
