<?php
/**
 * Daftar Laporan Saya (Warga / Pelapor)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['pelapor', 'admin']);
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

$where = ['user_id = ?'];
$params = [(int)$user['id']];
if ($status !== '' && in_array($status, ['menunggu_verifikasi', 'terverifikasi', 'dijadwalkan', 'dikerjakan', 'selesai', 'ditolak'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(kode_tiket LIKE ? OR judul LIKE ? OR alamat LIKE ?)';
    array_push($params, $like, $like, $like);
}

$stmt = $pdo->prepare("SELECT * FROM v_laporan_lengkap WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_app_header('Laporan Saya', $user, ['nav' => 'saya']);
?>

<form class="filter-bar" method="get">
    <div class="form-group" style="flex:1.6">
        <label>Cari tiket atau judul</label>
        <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Kode tiket, jalan, atau deskripsi...">
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            <?php foreach (['menunggu_verifikasi', 'terverifikasi', 'dijadwalkan', 'dikerjakan', 'selesai', 'ditolak'] as $st): ?>
                <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(status_meta($st)['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-navy">Saring</button>
    <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal">+ Buat Laporan</a>
</form>

<div class="card card-flush">
    <div class="table-wrap">
        <?php if (!$rows): ?>
            <div class="empty-state">
                <h3>Belum ada laporan yang cocok</h3>
                <p>Klik tombol di bawah untuk melaporkan kerusakan infrastruktur di sekitar Anda.</p>
                <a href="<?= e(url('laporan_buat.php')) ?>" class="btn btn-teal btn-sm">Buat Laporan Baru</a>
            </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Bukti After</th>
                    <th>Rating</th>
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
                        <div style="font-size:.78rem;color:var(--text-muted)"><?= e(format_tanggal($r['created_at'])) ?> &bull; <?= e($r['alamat']) ?></div>
                    </td>
                    <td><?= e($r['kategori_nama']) ?></td>
                    <td><span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                    <td><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                    <td><?= $r['foto_perbaikan'] ? '<span style="color:var(--teal);font-weight:600">Tersedia</span>' : '<span style="color:var(--text-light)">-</span>' ?></td>
                    <td><?= $r['rating_skor'] ? str_repeat('&#9733;', (int)$r['rating_skor']) : '-' ?></td>
                    <td><a class="btn btn-outline btn-sm" href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>">Detail</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php render_app_footer(); ?>
