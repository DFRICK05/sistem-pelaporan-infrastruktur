<?php
/**
 * Dasbor Berbeda Sesuai Peran:
 * - Admin: Pusat Kendali Eksekutif (Command Console + Analytics + Action Center + Audit Feed)
 * - Warga (Pelapor): Portal Layanan Warga yang ramah & berbasis kartu progres visual
 * - Ketua RT/RW & Petugas: Dasbor antrean kerja sesuai wewenang
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_login($pdo);
$role = $user['role'];

$kpi = [];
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

    $list = $pdo->prepare("SELECT * FROM v_laporan_lengkap WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
    $list->execute([(int)$user['id']]);
    $rows = $list->fetchAll();

    render_app_header('Portal Warga', $user, ['nav' => 'dashboard']);
?>
    <div class="citizen-hero">
        <div>
            <h2>Selamat datang, <?= e(explode(' ', $user['nama'])[0]) ?>!</h2>
            <p>Laporkan jalan berlubang, lampu PJU mati, atau drainase tersumbat di wilayah Anda dan pantau langsung progres perbaikannya sampai foto bukti selesai.</p>
        </div>
        <div class="row">
            <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-amber btn-lg">+ Buat Laporan Baru</a>
            <a href="<?= e(url('peta.php')) ?>" class="btn btn-ghost-light">Lihat Peta</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card teal"><div class="kpi-label">Total Laporan Saya</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Semua aduan terkirim</div></div>
        <div class="kpi-card amber"><div class="kpi-label">Menunggu Verifikasi</div><div class="kpi-value"><?= (int)$kpi['menunggu'] ?></div><div class="kpi-sub">Dicek oleh Administrator</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Sedang Diproses</div><div class="kpi-value"><?= (int)$kpi['diproses'] ?></div><div class="kpi-sub">Terverifikasi / Dikerjakan</div></div>
        <div class="kpi-card"><div class="kpi-label">Sudah Selesai</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Dengan bukti before&ndash;after</div></div>
    </div>

    <div class="between mb-2">
        <h3 style="font-size:1.1rem">Laporan Terakhir Saya</h3>
        <a href="<?= e(url('laporan_saya.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua Laporan</a>
    </div>

    <?php if (!$rows): ?>
        <div class="card empty-state">
            <h3>Anda belum mengirim laporan</h3>
            <p>Temukan kerusakan fasilitas umum di sekitar Kiaracondong? Laporkan sekarang lengkap dengan foto &amp; titik peta.</p>
            <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal">Buat Laporan Pertama</a>
        </div>
    <?php else: ?>
        <div class="citizen-report-list">
            <?php foreach ($rows as $r):
                $sm = status_meta($r['status']);
                $pct = $r['status'] === 'ditolak' ? 100 : ($sm['step'] * 20);
            ?>
            <div class="citizen-report-card">
                <img class="citizen-report-thumb" src="<?= e(asset_url($r['foto_laporan'])) ?>" alt="<?= e($r['judul']) ?>">
                <div style="flex:1;min-width:0">
                    <div class="between" style="gap:.4rem;margin-bottom:.25rem">
                        <span class="mono" style="font-size:.75rem;color:var(--text-muted)"><?= e($r['kode_tiket']) ?></span>
                        <span class="badge <?= e($sm['class']) ?>"><?= e($sm['short']) ?></span>
                    </div>
                    <h4 style="font-size:.96rem;margin-bottom:.2rem"><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" style="color:var(--navy)"><?= e($r['judul']) ?></a></h4>
                    <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.5rem"><?= e($r['alamat']) ?></div>
                    <div style="display:flex;align-items:center;gap:.6rem">
                        <div class="mini-bar-track" style="flex:1;margin:0">
                            <div class="mini-bar-fill" style="width:<?= $pct ?>%;background:<?= e($sm['color']) ?>"></div>
                        </div>
                        <span style="font-size:.74rem;font-weight:600;color:var(--text-muted)"><?= $r['status'] === 'ditolak' ? 'Ditolak' : 'Tahap ' . $sm['step'] . '/5' ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php
    render_app_footer();
    exit;
}

if ($role === 'admin') {
    $kpi = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'terverifikasi' THEN 1 ELSE 0 END) AS siap_disposisi,
                SUM(CASE WHEN status IN ('dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN prioritas = 'darurat' AND status NOT IN ('selesai','ditolak') THEN 1 ELSE 0 END) AS darurat_aktif,
                COALESCE(SUM(estimasi_biaya), 0) AS total_biaya
         FROM laporan"
    )->fetch();

    $slaOver = (int)$pdo->query("SELECT COUNT(*) FROM v_laporan_lengkap WHERE status_sla IN ('terlambat','melewati_sla')")->fetchColumn();
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();

    $rows = $pdo->query(
        "SELECT * FROM v_laporan_lengkap
         ORDER BY FIELD(status,'terverifikasi','menunggu_verifikasi','dikerjakan','dijadwalkan','selesai','ditolak'),
                  FIELD(prioritas,'darurat','tinggi','normal','rendah'),
                  created_at DESC
         LIMIT 8"
    )->fetchAll();

    $catStats = $pdo->query("SELECT nama, total_laporan, selesai, warna_hex FROM v_statistik_kategori WHERE total_laporan > 0")->fetchAll();
    $statusStats = $pdo->query("SELECT status, COUNT(*) AS jml FROM laporan GROUP BY status")->fetchAll();
    $wilStats = $pdo->query("SELECT kelurahan, rw, total_laporan, selesai FROM v_statistik_wilayah ORDER BY total_laporan DESC, kelurahan ASC")->fetchAll();
    $dinasStats = $pdo->query(
        "SELECT d.singkatan, d.nama_dinas,
                COUNT(l.id) AS total_tiket,
                SUM(CASE WHEN l.status IN ('dijadwalkan','dikerjakan') THEN 1 ELSE 0 END) AS sedang_aktif,
                SUM(CASE WHEN l.status = 'selesai' THEN 1 ELSE 0 END) AS total_selesai
         FROM dinas_instansi d
         LEFT JOIN laporan l ON l.dinas_id = d.id
         GROUP BY d.id, d.singkatan, d.nama_dinas
         ORDER BY sedang_aktif DESC, total_selesai DESC"
    )->fetchAll();
    $recentLogs = $pdo->query(
        "SELECT l.aksi, l.detail, l.created_at, u.nama, u.role
         FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id
         ORDER BY l.created_at DESC LIMIT 6"
    )->fetchAll();

    $persenTuntas = (int)$kpi['total'] > 0 ? round(((int)$kpi['selesai'] / (int)$kpi['total']) * 100) : 0;

    render_app_header('Pusat Kendali Admin', $user, ['nav' => 'dashboard', 'charts' => true]);
?>
    <div class="admin-banner">
        <div>
            <h2>Pusat Kendali Operasional &mdash; Kec. Kiaracondong</h2>
            <p>Admin: <strong><?= e($user['nama']) ?></strong> &bull; <?= e(format_tanggal(date('Y-m-d H:i:s'), true)) ?> &bull; <?= $totalUsers ?> akun aktif terdaftar</p>
        </div>
        <div class="row">
            <a href="<?= e(url('disposisi.php')) ?>" class="btn btn-amber btn-sm">Antrean Disposisi (<?= (int)$kpi['siap_disposisi'] ?>)</a>
            <a href="<?= e(url('verifikasi.php')) ?>" class="btn btn-ghost-light btn-sm">Verifikasi (<?= (int)$kpi['menunggu'] ?>)</a>
            <a href="<?= e(url('rekapitulasi.php')) ?>" class="btn btn-ghost-light btn-sm">Rekap Musrenbang</a>
        </div>
    </div>

    <div class="admin-kpi-5">
        <div class="kpi-card"><div class="kpi-label">Total Tiket</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Anggaran: <?= e(format_rupiah($kpi['total_biaya'])) ?></div></div>
        <div class="kpi-card amber"><div class="kpi-label">Menunggu Approve</div><div class="kpi-value"><?= (int)$kpi['menunggu'] ?></div><div class="kpi-sub">Perlu cek &amp; verifikasi admin</div></div>
        <div class="kpi-card red"><div class="kpi-label">Siap Disposisi</div><div class="kpi-value"><?= (int)$kpi['siap_disposisi'] ?></div><div class="kpi-sub">Darurat aktif: <?= (int)$kpi['darurat_aktif'] ?></div></div>
        <div class="kpi-card blue"><div class="kpi-label">Dalam Penanganan</div><div class="kpi-value"><?= (int)$kpi['diproses'] ?></div><div class="kpi-sub">Lewat SLA: <?= $slaOver ?> tiket</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Tuntas</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Tingkat tuntas: <?= $persenTuntas ?>%</div></div>
    </div>

    <div class="admin-analytics-grid">
        <div class="card">
            <h3 style="font-size:.96rem;margin-bottom:.75rem">Beban per Kategori Kerusakan</h3>
            <div style="height:220px;position:relative">
                <?php if ($catStats): ?><canvas id="chartKategori"></canvas><?php else: ?><div class="empty-state" style="padding:2rem 0"><p>Belum ada data grafik.</p></div><?php endif; ?>
            </div>
        </div>
        <div class="card">
            <h3 style="font-size:.96rem;margin-bottom:.75rem">Distribusi Status Tiket</h3>
            <div style="height:220px;position:relative">
                <?php if ($statusStats): ?><canvas id="chartStatus"></canvas><?php else: ?><div class="empty-state" style="padding:2rem 0"><p>Belum ada distribusi status.</p></div><?php endif; ?>
            </div>
        </div>
        <div class="card">
            <h3 style="font-size:.96rem;margin-bottom:.75rem">Pusat Aksi Administrator</h3>
            <div class="ops-action-list">
                <a href="<?= e(url('disposisi.php')) ?>" class="ops-action-item">
                    <span>Siap Terbit Surat Tugas</span>
                    <span class="ops-count <?= (int)$kpi['siap_disposisi'] > 0 ? 'hot' : '' ?>"><?= (int)$kpi['siap_disposisi'] ?></span>
                </a>
                <a href="<?= e(url('verifikasi.php')) ?>" class="ops-action-item">
                    <span>Antrean Verifikasi / Approve</span>
                    <span class="ops-count <?= (int)$kpi['menunggu'] > 0 ? 'warn' : '' ?>"><?= (int)$kpi['menunggu'] ?></span>
                </a>
                <a href="<?= e(url('peta.php')) ?>" class="ops-action-item">
                    <span>Monitoring Peta Sebaran</span>
                    <span class="ops-count"><?= (int)$kpi['total'] ?></span>
                </a>
                <a href="<?= e(url('master_data.php')) ?>" class="ops-action-item">
                    <span>Kelola Master &amp; Pengguna</span>
                    <span class="ops-count"><?= $totalUsers ?></span>
                </a>
                <a href="<?= e(url('log_aktivitas.php')) ?>" class="ops-action-item">
                    <span>Audit Log Keamanan</span>
                    <span class="ops-count">Lihat</span>
                </a>
            </div>
        </div>
    </div>

    <div class="grid-detail">
        <div class="card card-flush">
            <div class="card-header">
                <h3>Antrean Prioritas &amp; Tindak Lanjut</h3>
                <a href="<?= e(url('rekapitulasi.php')) ?>" class="btn btn-outline btn-sm">Rekap Lengkap</a>
            </div>
            <div class="table-wrap">
                <?php if (!$rows): ?>
                    <div class="empty-state">
                        <h3>Belum ada tiket masuk</h3>
                        <p>Semua laporan baru dari warga Kecamatan Kiaracondong akan muncul di panel kendali ini.</p>
                    </div>
                <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr><th>Tiket</th><th>Laporan &amp; Kelurahan</th><th>Prioritas</th><th>Status</th><th>Tindakan</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r):
                            $sm = status_meta($r['status']);
                            $pm = prioritas_meta($r['prioritas']);
                            $actLabel = $r['status'] === 'terverifikasi' ? 'Disposisi' : ($r['status'] === 'menunggu_verifikasi' ? 'Verifikasi' : 'Detail');
                            $actBtn = $r['status'] === 'terverifikasi' ? 'btn-amber' : ($r['status'] === 'menunggu_verifikasi' ? 'btn-navy' : 'btn-outline');
                        ?>
                        <tr>
                            <td><a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['kode_tiket']) ?></a></td>
                            <td>
                                <div style="font-weight:600;color:var(--navy)"><?= e($r['judul']) ?></div>
                                <div style="font-size:.76rem;color:var(--text-muted)"><?= e($r['kelurahan']) ?> &bull; RW <?= e($r['rw']) ?>/RT <?= e($r['rt']) ?> &bull; <?= e($r['kategori_nama']) ?></div>
                            </td>
                            <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                            <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['short']) ?></span></td>
                            <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn <?= $actBtn ?> btn-sm"><?= $actLabel ?></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <h3 style="font-size:.96rem;margin-bottom:.7rem">Beban 6 Kelurahan Kiaracondong</h3>
                <div class="stack" style="gap:.55rem">
                    <?php $maxW = max(1, ...array_map(fn($x) => (int)$x['total_laporan'], $wilStats)); ?>
                    <?php foreach ($wilStats as $ws): ?>
                    <div>
                        <div class="between" style="font-size:.82rem">
                            <span><strong><?= e($ws['kelurahan']) ?></strong> (RW <?= e($ws['rw']) ?>)</span>
                            <span class="mono" style="font-size:.76rem;color:var(--text-muted)"><?= (int)$ws['selesai'] ?>/<?= (int)$ws['total_laporan'] ?></span>
                        </div>
                        <div class="mini-bar-track"><div class="mini-bar-fill" style="width:<?= round(((int)$ws['total_laporan'] / $maxW) * 100) ?>%"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h3 style="font-size:.96rem;margin-bottom:.7rem">Dinas / Unit Pelaksana</h3>
                <div class="mini-feed">
                    <?php foreach ($dinasStats as $ds): ?>
                    <div class="mini-feed-item between">
                        <div>
                            <strong style="color:var(--navy)"><?= e($ds['singkatan']) ?></strong>
                            <div style="font-size:.75rem;color:var(--text-muted)"><?= e($ds['nama_dinas']) ?></div>
                        </div>
                        <span class="ops-count <?= (int)$ds['sedang_aktif'] > 0 ? 'warn' : '' ?>"><?= (int)$ds['sedang_aktif'] ?> aktif &bull; <?= (int)$ds['total_selesai'] ?> selesai</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <div class="between mb-2">
                    <h3 style="font-size:.96rem">Log Aktivitas Terbaru</h3>
                    <a href="<?= e(url('log_aktivitas.php')) ?>" style="font-size:.78rem">Semua &rarr;</a>
                </div>
                <div class="mini-feed">
                    <?php if (!$recentLogs): ?>
                        <div style="font-size:.82rem;color:var(--text-muted)">Belum ada aktivitas tercatat.</div>
                    <?php else: foreach ($recentLogs as $lg): ?>
                        <div class="mini-feed-item">
                            <div class="between">
                                <strong class="mono" style="font-size:.74rem;color:var(--navy)"><?= e($lg['aksi']) ?></strong>
                                <span style="font-size:.72rem;color:var(--text-light)"><?= e(waktu_lalu($lg['created_at'])) ?></span>
                            </div>
                            <div style="font-size:.78rem;color:var(--text-muted)"><?= e($lg['nama'] ?: 'Sistem') ?> &mdash; <?= e($lg['detail']) ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php
    $scripts = '';
    if ($catStats) {
        $katLabels = json_encode(array_column($catStats, 'nama'));
        $katTotal = json_encode(array_map('intval', array_column($catStats, 'total_laporan')));
        $katDone = json_encode(array_map('intval', array_column($catStats, 'selesai')));
        $scripts .= "<script>new Chart(document.getElementById('chartKategori'),{type:'bar',data:{labels:{$katLabels},datasets:[{label:'Total',data:{$katTotal},backgroundColor:'#0B1C32',borderRadius:4},{label:'Selesai',data:{$katDone},backgroundColor:'#D98218',borderRadius:4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});</script>";
    }
    if ($statusStats) {
        $stLabels = json_encode(array_map(fn($x) => status_meta($x['status'])['short'], $statusStats));
        $stCounts = json_encode(array_map('intval', array_column($statusStats, 'jml')));
        $stColors = json_encode(array_map(fn($x) => status_meta($x['status'])['color'], $statusStats));
        $scripts .= "<script>new Chart(document.getElementById('chartStatus'),{type:'doughnut',data:{labels:{$stLabels},datasets:[{data:{$stCounts},backgroundColor:{$stColors},borderWidth:2,borderColor:'#fff'}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'right'}}}});</script>";
    }
    render_app_footer(['charts' => true, 'scripts' => $scripts]);
    exit;
}

// RT/RW & Petugas Dashboards
if ($role === 'rt_rw') {
    $wId = (int)($user['wilayah_id'] ?? 0);
    $whereW = $wId ? "WHERE wilayah_id = {$wId}" : "";
    $kpi = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'terverifikasi' THEN 1 ELSE 0 END) AS terverifikasi,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai
         FROM laporan {$whereW}"
    )->fetch();
    $rows = $pdo->query(
        "SELECT * FROM v_laporan_lengkap {$whereW}
         ORDER BY FIELD(status,'menunggu_verifikasi','terverifikasi','dijadwalkan','dikerjakan','selesai','ditolak'),
                  FIELD(prioritas,'darurat','tinggi','normal','rendah'), created_at DESC LIMIT 10"
    )->fetchAll();
    $listTitle = 'Antrean Verifikasi Wilayah ' . ($user['rw'] ? 'RW ' . $user['rw'] : '');
} else {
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
        "SELECT * FROM v_laporan_lengkap WHERE petugas_id = ?
         ORDER BY FIELD(status,'dikerjakan','dijadwalkan','selesai'), FIELD(prioritas,'darurat','tinggi','normal','rendah') LIMIT 10"
    );
    $list->execute([(int)$user['id']]);
    $rows = $list->fetchAll();
    $listTitle = 'Daftar Surat Tugas Lapangan Saya';
}

render_app_header('Dasbor', $user, ['nav' => 'dashboard']);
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
    <a href="<?= e(url($role === 'rt_rw' ? 'verifikasi.php' : 'penugasan.php')) ?>" class="btn <?= $role === 'rt_rw' ? 'btn-amber' : 'btn-teal' ?>">
        <?= $role === 'rt_rw' ? 'Buka Antrean Verifikasi' : 'Lihat Tugas Aktif' ?>
    </a>
</div>

<div class="kpi-grid">
    <?php if ($role === 'rt_rw'): ?>
        <div class="kpi-card"><div class="kpi-label">Total di Wilayah</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Laporan masuk RW Anda</div></div>
        <div class="kpi-card red"><div class="kpi-label">Perlu Diverifikasi</div><div class="kpi-value"><?= (int)$kpi['menunggu'] ?></div><div class="kpi-sub">Menunggu tinjauan lapangan</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Diteruskan ke Kecamatan</div><div class="kpi-value"><?= (int)$kpi['terverifikasi'] ?></div><div class="kpi-sub">Menunggu disposisi admin</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Tuntas</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Telah ditutup petugas</div></div>
    <?php else: ?>
        <div class="kpi-card"><div class="kpi-label">Total Penugasan</div><div class="kpi-value"><?= (int)$kpi['total'] ?></div><div class="kpi-sub">Berdasarkan surat tugas</div></div>
        <div class="kpi-card blue"><div class="kpi-label">Dijadwalkan</div><div class="kpi-value"><?= (int)$kpi['terjadwal'] ?></div><div class="kpi-sub">Siap dimulai di lapangan</div></div>
        <div class="kpi-card amber"><div class="kpi-label">Sedang Dikerjakan</div><div class="kpi-value"><?= (int)$kpi['dikerjakan'] ?></div><div class="kpi-sub">Wajib unggah bukti selesai</div></div>
        <div class="kpi-card teal"><div class="kpi-label">Selesai Dikerjakan</div><div class="kpi-value"><?= (int)$kpi['selesai'] ?></div><div class="kpi-sub">Dokumentasi lengkap</div></div>
    <?php endif; ?>
</div>

<div class="card card-flush">
    <div class="card-header"><h3><?= e($listTitle) ?></h3></div>
    <div class="table-wrap">
        <?php if (!$rows): ?>
            <div class="empty-state"><h3>Belum ada tugas</h3><p>Data laporan yang relevan dengan peran Anda akan tampil di sini.</p></div>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>Kode Tiket</th><th>Judul &amp; Lokasi</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r): $sm = status_meta($r['status']); $pm = prioritas_meta($r['prioritas']); ?>
                <tr>
                    <td><a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['kode_tiket']) ?></a></td>
                    <td><strong><?= e($r['judul']) ?></strong><div style="font-size:.78rem;color:var(--text-muted)"><?= e($r['alamat']) ?></div></td>
                    <td><?= e($r['kategori_nama']) ?></td>
                    <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                    <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                    <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn btn-outline btn-sm">Tinjau</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php render_app_footer(); ?>
