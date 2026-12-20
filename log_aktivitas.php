<?php
/**
 * Audit Log Aktivitas & Keamanan Sistem (Admin)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['admin']);
$logs = $pdo->query(
    "SELECT l.*, u.nama, u.role
     FROM log_aktivitas l
     LEFT JOIN users u ON u.id = l.user_id
     ORDER BY l.created_at DESC
     LIMIT 100"
)->fetchAll();

render_app_header('Log Aktivitas Sistem', $user, ['nav' => 'log']);
?>

<div class="card card-flush">
    <div class="card-header"><h3>100 Aktivitas Terakhir</h3></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
                <?php foreach ($logs as $lg): ?>
                <tr>
                    <td style="white-space:nowrap;font-size:.8rem;color:var(--text-muted)"><?= e(format_tanggal($lg['created_at'], true)) ?></td>
                    <td><?= $lg['nama'] ? e($lg['nama']) . ' <span style="font-size:.74rem;color:var(--text-muted)">(' . e($lg['role']) . ')</span>' : 'Anonim' ?></td>
                    <td class="mono" style="font-size:.78rem"><?= e($lg['aksi']) ?></td>
                    <td><?= e($lg['entitas'] ?: '-') ?><?= $lg['entitas_id'] ? ' #' . (int)$lg['entitas_id'] : '' ?></td>
                    <td style="font-size:.83rem"><?= e($lg['detail']) ?></td>
                    <td class="mono" style="font-size:.76rem;color:var(--text-muted)"><?= e($lg['ip_address']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
