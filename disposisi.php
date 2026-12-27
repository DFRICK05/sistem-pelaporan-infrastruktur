<?php
/**
 * Modul Disposisi & Penerbitan Surat Tugas (Admin Kelurahan - Tahap 3)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['admin']);
$tab = $_GET['tab'] ?? 'siap';

if ($tab === 'surat') {
    $suratList = $pdo->query(
        "SELECT st.*, l.kode_tiket, l.judul, l.status AS status_laporan, d.singkatan AS dinas_singkatan,
                u_p.nama AS petugas_nama, u_a.nama AS admin_nama
         FROM surat_tugas st
         JOIN laporan l ON l.id = st.laporan_id
         JOIN dinas_instansi d ON d.id = st.dinas_id
         JOIN users u_p ON u_p.id = st.petugas_id
         JOIN users u_a ON u_a.id = st.diterbitkan_oleh
         ORDER BY st.created_at DESC"
    )->fetchAll();
} else {
    $statusFilter = $tab === 'proses' ? "('dijadwalkan','dikerjakan')" : "('terverifikasi')";
    $rows = $pdo->query(
        "SELECT * FROM v_laporan_lengkap
         WHERE status IN {$statusFilter}
         ORDER BY FIELD(prioritas,'darurat','tinggi','normal','rendah'), created_at ASC"
    )->fetchAll();
}

render_app_header('Disposisi & Surat Tugas', $user, ['nav' => 'disposisi']);
?>

<div class="mb-2">
    <h2 style="font-size:1.3rem">Disposisi &amp; Penerbitan Surat Tugas</h2>
    <p style="font-size:.88rem;color:var(--text-muted)">Jadwalkan penanganan dan terbitkan nomor surat tugas resmi ke dinas pelaksana untuk setiap laporan yang sudah disetujui (Approved).</p>
</div>

<div class="tabs">
    <a class="tab-link <?= $tab === 'siap' ? 'active' : '' ?>" href="?tab=siap">Siap Disposisi</a>
    <a class="tab-link <?= $tab === 'proses' ? 'active' : '' ?>" href="?tab=proses">Sedang Ditangani</a>
    <a class="tab-link <?= $tab === 'surat' ? 'active' : '' ?>" href="?tab=surat">Arsip Surat Tugas</a>
</div>

<div class="card card-flush">
    <div class="table-wrap">
    <?php if ($tab === 'surat'): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nomor Surat</th>
                    <th>Tiket Terkait</th>
                    <th>Dinas &amp; Petugas</th>
                    <th>Target Selesai</th>
                    <th>Status</th>
                    <th>Cetak</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suratList as $st): ?>
                <tr>
                    <td class="mono" style="font-weight:600;color:var(--navy)"><?= e($st['nomor_surat']) ?></td>
                    <td>
                        <a class="ticket-link" href="<?= e(url('laporan_detail.php?id=' . (int)$st['laporan_id'])) ?>"><?= e($st['kode_tiket']) ?></a>
                        <div style="font-size:.82rem;color:var(--text-muted)"><?= e($st['judul']) ?></div>
                    </td>
                    <td><?= e($st['petugas_nama']) ?><div style="font-size:.76rem;color:var(--text-muted)"><?= e($st['dinas_singkatan']) ?></div></td>
                    <td><?= e(format_tanggal($st['target_selesai'])) ?></td>
                    <td><span class="badge badge-<?= $st['status_tugas'] === 'selesai' ? 'done' : ($st['status_tugas'] === 'dikerjakan' ? 'progress' : 'scheduled') ?>"><?= e(ucfirst($st['status_tugas'])) ?></span></td>
                    <td><a class="btn btn-outline btn-sm" target="_blank" href="<?= e(url('surat_tugas_cetak.php?id=' . (int)$st['id'])) ?>">Cetak Surat</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <?php if (!$rows): ?>
            <div class="empty-state">
                <h3>Antrean kosong</h3>
                <p>Tidak ada laporan pada tahap ini saat ini.</p>
            </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Judul &amp; Alamat</th>
                    <th>Kategori</th>
                    <th>Wilayah</th>
                    <th>Prioritas</th>
                    <th>Surat Tugas</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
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
                    <td class="mono" style="font-size:.8rem"><?= $r['nomor_surat_tugas'] ? e($r['nomor_surat_tugas']) : '<span style="color:var(--text-light)">Belum terbit</span>' ?></td>
                    <td><a href="<?= e(url('laporan_detail.php?id=' . (int)$r['id'])) ?>" class="btn <?= $r['status'] === 'terverifikasi' ? 'btn-teal' : 'btn-outline' ?> btn-sm"><?= $r['status'] === 'terverifikasi' ? 'Disposisikan' : 'Detail' ?></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div>

<?php render_app_footer(); ?>
