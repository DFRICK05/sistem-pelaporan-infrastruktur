<?php
/**
 * Pusat Notifikasi Pengguna
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE user_id = ?")->execute([(int)$user['id']]);
    set_flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    redirect('notifikasi.php');
}

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([(int)$user['id']]);
$items = $stmt->fetchAll();

render_app_header('Notifikasi', $user, ['nav' => 'notif']);
?>

<div class="between mb-2">
    <h2 style="font-size:1.3rem">Notifikasi Sistem</h2>
    <form method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-sm">Tandai Semua Dibaca</button>
    </form>
</div>

<div class="card card-flush">
    <?php if (!$items): ?>
        <div class="empty-state"><h3>Belum ada notifikasi</h3><p>Pembaruan status laporan akan tampil di sini.</p></div>
    <?php else: ?>
        <?php foreach ($items as $n): ?>
        <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
            <div>
                <div style="font-weight:600;color:var(--navy)"><?= e($n['judul']) ?></div>
                <p style="font-size:.87rem;color:var(--text-muted);margin-top:.15rem"><?= e($n['pesan']) ?></p>
                <span style="font-size:.75rem;color:var(--text-light)"><?= e(format_tanggal($n['created_at'], true)) ?></span>
            </div>
            <?php if ($n['laporan_id']): ?>
                <a href="<?= e(url('laporan_detail.php?id=' . (int)$n['laporan_id'])) ?>" class="btn btn-outline btn-sm" style="align-self:center">Lihat Tiket</a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php render_app_footer(); ?>
