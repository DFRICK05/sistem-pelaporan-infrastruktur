<?php
/**
 * Dasbor Verifikasi & Eskalasi Wilayah Ketua RT/RW (Tahap 2)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['rt_rw', 'admin']);
$tab = $_GET['tab'] ?? 'menunggu_verifikasi';
$validTabs = ['menunggu_verifikasi', 'terverifikasi', 'ditolak', 'semua'];
if (!in_array($tab, $validTabs, true)) $tab = 'menunggu_verifikasi';

$where = [];
$params = [];
if ($user['role'] === 'rt_rw' && $user['wilayah_id']) {
    $where[] = 'wilayah_id = ?';
    $params[] = (int)$user['wilayah_id'];
}
if ($tab !== 'semua') {
    $where[] = 'status = ?';
    $params[] = $tab;
}

$sql = "SELECT * FROM v_laporan_lengkap "
     . ($where ? 'WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY FIELD(prioritas,'darurat','tinggi','normal','rendah'), created_at ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_app_header('Verifikasi Wilayah RT/RW', $user, ['nav' => 'verifikasi']);
?>

<div class="mb-2">
    <h2 style="font-size:1.3rem">Antrean Verifikasi Laporan <?= $user['rw'] ? '(RW ' . e($user['rw']) . '/RT ' . e($user['rt']) . ')' : '(Semua Wilayah)' ?></h2>
    <p style="font-size:.88rem;color:var(--text-muted)">Diurutkan berdasarkan tingkat prioritas (Darurat &rsaquo; Tinggi &rsaquo; Normal &rsaquo; Rendah). Klik <strong>Tinjau</strong> untuk menyetujui atau menolak laporan.</p>
</div>

<div class="tabs">
    <a class="tab-link <?= $tab === 'menunggu_verifikasi' ? 'active' : '' ?>" href="?tab=menunggu_verifikasi">Menunggu Verifikasi</a>
    <a class="tab-link <?= $tab === 'terverifikasi' ? 'active' : '' ?>" href="?tab=terverifikasi">Sudah Diverifikasi</a>
    <a class="tab-link <?= $tab === 'ditolak' ? 'active' : '' ?>" href="?tab=ditolak">Ditolak</a>
    <a class="tab-link <?= $tab === 'semua' ? 'active' : '' ?>" href="?tab=semua">Semua Laporan</a>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <?php if (!$rows): ?>
            <div class="empty-state">
                <h3>Tidak ada laporan pada kategori ini</h3>
                <p>Semua laporan yang perlu diverifikasi di wilayah Anda sudah ditangani.</p>
            </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Kode &amp; Laporan</th>
                    <th>Pelapor</th>
                    <th>Wilayah</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Dukungan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $sm = status_meta($r['status']);
                    $pm = prioritas_meta($r['prioritas']);
                ?>
                <tr>
                    <td style="width:76px"><img src="<?= e(asset_url($r['foto_laporan'])) ?>" alt="" style="width:62px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--border)"></td>
                    <td>
                        <a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['kode_tiket']) ?></a>
                        <div style="font-weight:600;color:var(--navy)"><?= e($r['judul']) ?></div>
                        <div style="font-size:.78rem;color:var(--text-muted)"><?= e($r['kategori_nama']) ?> &bull; <?= e(waktu_lalu($r['created_at'])) ?></div>
                    </td>
                    <td><?= e($r['pelapor_nama']) ?></td>
                    <td>RW <?= e($r['rw']) ?>/RT <?= e($r['rt']) ?></td>
                    <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                    <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                    <td><?= (int)$r['dukungan_count'] ?></td>
                    <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn <?= $r['status'] === 'menunggu_verifikasi' ? 'btn-amber' : 'btn-outline' ?> btn-sm"><?= $r['status'] === 'menunggu_verifikasi' ? 'Tinjau' : 'Detail' ?></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php render_app_footer(); ?>
