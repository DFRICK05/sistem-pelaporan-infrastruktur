<?php
/**
 * Pelacakan Tiket Publik berdasarkan Kode Tiket Unik
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';

$kode = trim($_GET['kode'] ?? '');
$laporan = null;
$riwayat = [];

if ($kode !== '') {
    $stmt = $pdo->prepare("SELECT * FROM v_laporan_lengkap WHERE kode_tiket = ? LIMIT 1");
    $stmt->execute([$kode]);
    $laporan = $stmt->fetch();
    if ($laporan) {
        $rs = $pdo->prepare(
            "SELECT r.*, u.nama AS aktor_nama, u.role AS aktor_role
             FROM riwayat_status r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.laporan_id = ?
             ORDER BY r.created_at ASC, r.id ASC"
        );
        $rs->execute([(int)$laporan['id']]);
        $riwayat = $rs->fetchAll();
    }
}

$contoh = $pdo->query("SELECT kode_tiket, judul, status FROM laporan WHERE is_publik = 1 ORDER BY id ASC LIMIT 5")->fetchAll();

render_public_header('Lacak Tiket', ['nav' => 'lacak']);
?>

<main class="container section" style="padding-top:2rem;max-width:920px">
    <h1 style="font-size:1.7rem;margin-bottom:.35rem">Lacak status tiket laporan</h1>
    <p style="color:var(--text-muted);margin-bottom:1.25rem">Masukkan kode tiket unik untuk melihat posisi tahap penanganan, surat tugas, serta perbandingan foto sebelum dan sesudah perbaikan.</p>

    <form class="card mb-3" method="get" action="<?= e(url('lacak.php')) ?>">
        <div class="row" style="align-items:stretch">
            <input type="text" name="kode" class="form-control mono" style="flex:1;min-width:220px"
                   value="<?= e($kode) ?>" placeholder="Contoh: INF-20261202-0001" required>
            <button type="submit" class="btn btn-teal">Cari Tiket</button>
        </div>
        <?php if ($contoh): ?>
        <div class="mt-1" style="font-size:.8rem;color:var(--text-muted)">
            Coba cepat:
            <?php foreach ($contoh as $c): ?>
                <a class="mono" style="margin-right:.65rem" href="<?= e(url('lacak.php?kode=' . urlencode($c['kode_tiket']))) ?>"><?= e($c['kode_tiket']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </form>

    <?php if ($kode !== '' && !$laporan): ?>
        <div class="card empty-state">
            <h3>Kode tiket tidak ditemukan</h3>
            <p>Pastikan penulisan kode <code class="mono"><?= e($kode) ?></code> sudah benar (huruf kapital dan tanda hubung).</p>
        </div>
    <?php elseif ($laporan):
        $sm = status_meta($laporan['status']);
        $pm = prioritas_meta($laporan['prioritas']);
        $steps = [
            1 => 'Laporan Diterima',
            2 => 'Verifikasi RT/RW',
            3 => 'Dijadwalkan',
            4 => 'Dikerjakan',
            5 => 'Selesai',
        ];
    ?>
        <div class="card stack">
            <div class="between">
                <div>
                    <div class="mono" style="color:var(--teal);font-weight:600"><?= e($laporan['kode_tiket']) ?></div>
                    <h2 style="font-size:1.35rem;margin-top:.2rem"><?= e($laporan['judul']) ?></h2>
                    <div style="font-size:.85rem;color:var(--text-muted);margin-top:.2rem">
                        <?= e($laporan['kategori_nama']) ?> &bull; RW <?= e($laporan['rw']) ?>/RT <?= e($laporan['rt']) ?> &bull; <?= e(format_tanggal($laporan['created_at'], true)) ?>
                    </div>
                </div>
                <div class="row">
                    <span class="prio <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span>
                    <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
                </div>
            </div>

            <div class="stepper">
                <?php foreach ($steps as $num => $lbl):
                    $cls = '';
                    if ($laporan['status'] === 'ditolak') {
                        $cls = $num === 1 ? 'done' : ($num === 2 ? 'rejected' : '');
                    } elseif ($sm['step'] > $num || ($sm['step'] === 5 && $num === 5)) {
                        $cls = 'done';
                    } elseif ($sm['step'] === $num) {
                        $cls = 'current';
                    }
                ?>
                    <div class="step-item <?= $cls ?>">
                        <strong>Tahap <?= $num ?></strong>
                        <span><?= e($lbl) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($laporan['status'] === 'ditolak' && $laporan['alasan_tolak']): ?>
                <div class="alert alert-error">
                    <span><strong>Alasan penolakan:</strong> <?= e($laporan['alasan_tolak']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($laporan['foto_perbaikan'])): ?>
                <div>
                    <h3 style="font-size:1rem;margin-bottom:.6rem">Perbandingan foto before&ndash;after</h3>
                    <div class="ba-slider">
                        <img src="<?= e(asset_url($laporan['foto_laporan'])) ?>" alt="Sebelum perbaikan">
                        <div class="ba-after-wrap">
                            <img src="<?= e(asset_url($laporan['foto_perbaikan'])) ?>" alt="Sesudah perbaikan">
                        </div>
                        <span class="ba-tag ba-tag-before">Sebelum</span>
                        <span class="ba-tag ba-tag-after">Sesudah</span>
                        <div class="ba-handle"><div class="ba-handle-knob">&harr;</div></div>
                        <input type="range" min="0" max="100" value="50" class="ba-range" aria-label="Geser perbandingan foto sebelum dan sesudah">
                    </div>
                </div>
            <?php endif; ?>

            <div>
                <h3 style="font-size:1rem;margin-bottom:.75rem">Riwayat log status</h3>
                <div class="timeline">
                    <?php foreach ($riwayat as $row):
                        $ns = status_meta($row['status_baru']);
                    ?>
                    <div class="tl-item">
                        <span class="tl-dot" style="background:<?= e($ns['color']) ?>"></span>
                        <div class="tl-head">
                            <span class="badge <?= e($ns['class']) ?>"><?= e($ns['label']) ?></span>
                            <span class="tl-time"><?= e(format_tanggal($row['created_at'], true)) ?></span>
                        </div>
                        <p class="tl-note"><?= e($row['catatan']) ?></p>
                        <?php if ($row['aktor_nama']): ?>
                            <div class="tl-actor">Oleh: <?= e($row['aktor_nama']) ?> (<?= e(role_label($row['aktor_role'])) ?>)</div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="between" style="padding-top:.75rem;border-top:1px solid var(--border)">
                <span style="font-size:.84rem;color:var(--text-muted)">
                    <?= $laporan['nomor_surat_tugas'] ? 'Nomor Surat Tugas: <strong class="mono">' . e($laporan['nomor_surat_tugas']) . '</strong>' : 'Belum ada surat tugas diterbitkan.' ?>
                </span>
                <a href="<?= e(url('laporan_detail.php?id=' . (int)$laporan['id'])) ?>" class="btn btn-navy btn-sm">Buka halaman detail lengkap</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php render_public_footer(); ?>
