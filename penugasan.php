<?php
/**
 * Daftar Penugasan Lapangan Petugas Teknis (Tahap 4 & 5)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['admin']);
$tab = $_GET['tab'] ?? 'aktif';

$params = [];
$where = [];
if ($user['role'] === 'petugas') {
    $where[] = 'petugas_id = ?';
    $params[] = (int)$user['id'];
}
if ($tab === 'aktif') {
    $where[] = "status IN ('dijadwalkan','dikerjakan')";
} elseif ($tab === 'selesai') {
    $where[] = "status = 'selesai'";
}

$sql = "SELECT * FROM v_laporan_lengkap "
     . ($where ? 'WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY FIELD(status,'dikerjakan','dijadwalkan','selesai'), FIELD(prioritas,'darurat','tinggi','normal','rendah')";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_app_header('Penanganan & Selesai', $user, ['nav' => 'penugasan']);
?>

<div class="mb-2">
    <h2 style="font-size:1.3rem">Penanganan &amp; Penyelesaian Laporan</h2>
    <p style="font-size:.88rem;color:var(--text-muted)">Perbarui progres perbaikan di lapangan dan wajib lampirkan foto bukti kondisi akhir (after) sebelum menutup tiket menjadi Selesai.</p>
</div>

<div class="tabs">
    <a class="tab-link <?= $tab === 'aktif' ? 'active' : '' ?>" href="?tab=aktif">Tugas Aktif</a>
    <a class="tab-link <?= $tab === 'selesai' ? 'active' : '' ?>" href="?tab=selesai">Riwayat Selesai</a>
    <a class="tab-link <?= $tab === 'semua' ? 'active' : '' ?>" href="?tab=semua">Semua Tugas</a>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <?php if (!$rows): ?>
            <div class="empty-state">
                <h3>Belum ada penugasan pada daftar ini</h3>
                <p>Surat tugas baru dari Admin Kelurahan akan otomatis muncul di sini.</p>
            </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Surat Tugas</th>
                    <th>Tiket &amp; Lokasi</th>
                    <th>Prioritas</th>
                    <th>Target Selesai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $sm = status_meta($r['status']);
                    $pm = prioritas_meta($r['prioritas']);
                ?>
                <tr>
                    <td class="mono" style="font-size:.8rem"><?= e($r['nomor_surat_tugas'] ?: '-') ?></td>
                    <td>
                        <a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['kode_tiket']) ?></a>
                        <div style="font-weight:600;color:var(--navy)"><?= e($r['judul']) ?></div>
                        <div style="font-size:.78rem;color:var(--text-muted)"><?= e($r['alamat']) ?></div>
                    </td>
                    <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                    <td><?= e(format_tanggal($r['estimasi_selesai'])) ?></td>
                    <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                    <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn btn-teal btn-sm">Tangani</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php render_app_footer(); ?>
