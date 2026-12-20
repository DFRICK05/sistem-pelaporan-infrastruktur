<?php
/**
 * Detail Tiket Lengkap:
 * - Stepper Tahap 1-5 + Perbandingan Before-After Interaktif
 * - Panel Aksi Terkunci Sesuai Peran:
 *   * Tahap 2 (RT/RW / Admin): Setujui + Prioritas + Catatan / Tolak (alasan wajib)
 *   * Tahap 3 (Admin): Disposisi + Terbitkan Surat Tugas resmi
 *   * Tahap 4 (Petugas / Admin): Mulai Pengerjaan + Catatan Kendala + Foto Progres
 *   * Tahap 5 (Petugas / Admin): Selesaikan (WAJIB upload foto after!)
 * - Dukungan warga (trigger MySQL), Komentar publik/internal, Rating kepuasan, Audit timeline
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';
require_once __DIR__ . '/includes/layout_app.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM v_laporan_lengkap WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$laporan = $stmt->fetch();
$user = current_user($pdo);

if (!$laporan || !can_view_laporan($laporan, $user)) {
    set_flash('error', 'Laporan tidak ditemukan atau bersifat privat.');
    redirect($user ? 'dashboard.php' : 'index.php');
}

// Tambah view counter sekali per session per tiket
$_SESSION['_viewed_tickets'] = $_SESSION['_viewed_tickets'] ?? [];
if (empty($_SESSION['_viewed_tickets'][$id])) {
    $pdo->prepare("UPDATE laporan SET views_count = views_count + 1 WHERE id = ?")->execute([$id]);
    $_SESSION['_viewed_tickets'][$id] = true;
}

// -----------------------------------------------------------------------------
// PROSES POST AKSI
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $role = $user['role'];

    try {
        if ($action === 'verifikasi_setujui' && in_array($role, ['rt_rw', 'admin'], true) && $laporan['status'] === 'menunggu_verifikasi') {
            if ($role === 'rt_rw' && $user['wilayah_id'] && (int)$user['wilayah_id'] !== (int)$laporan['wilayah_id']) {
                throw new RuntimeException('Anda hanya dapat memverifikasi laporan di wilayah RW Anda.');
            }
            $prioritas = in_array($_POST['prioritas'] ?? '', ['rendah', 'normal', 'tinggi', 'darurat'], true) ? $_POST['prioritas'] : $laporan['prioritas'];
            $catatan = trim($_POST['catatan_verifikasi'] ?? '');
            if (mb_strlen($catatan) < 5) throw new RuntimeException('Catatan hasil survei/verifikasi minimal 5 karakter.');

            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE laporan SET status='terverifikasi', prioritas=?, verifikator_id=?, catatan_verifikasi=?, tgl_verifikasi=NOW() WHERE id=?"
            )->execute([$prioritas, (int)$user['id'], $catatan, $id]);

            // Foto survei opsional
            if (!empty($_FILES['foto_survei']['name']) && $_FILES['foto_survei']['error'] === UPLOAD_ERR_OK) {
                $up = upload_foto($_FILES['foto_survei'], 'survei');
                if ($up['ok']) {
                    $pdo->prepare("INSERT INTO lampiran_foto (laporan_id, uploaded_by, jenis, file_path, caption, mime_type, file_size) VALUES (?, ?, 'survei', ?, ?, ?, ?)")
                        ->execute([$id, (int)$user['id'], $up['path'], 'Foto pengecekan lapangan', $up['mime'], $up['size']]);
                }
            }

            tambah_riwayat($pdo, $id, (int)$user['id'], 'menunggu_verifikasi', 'terverifikasi', "Diverifikasi dengan prioritas " . ucfirst($prioritas) . ". {$catatan}");
            kirim_notifikasi($pdo, (int)$laporan['user_id'], $id, 'Laporan Terverifikasi RT/RW', "Tiket {$laporan['kode_tiket']} telah disetujui dan diteruskan ke Kelurahan.", 'info');
            kirim_notifikasi_role($pdo, 'admin', $id, 'Siap Disposisi Kelurahan', "Tiket {$laporan['kode_tiket']} (prioritas {$prioritas}) siap diterbitkan surat tugas.", 'warning');
            log_aktivitas($pdo, (int)$user['id'], 'verifikasi_setujui', 'laporan', $id, "Menyetujui {$laporan['kode_tiket']} prioritas {$prioritas}");
            $pdo->commit();
            set_flash('success', 'Laporan berhasil diverifikasi dan diteruskan ke Admin Kelurahan.');
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'verifikasi_tolak' && in_array($role, ['rt_rw', 'admin'], true) && in_array($laporan['status'], ['menunggu_verifikasi', 'terverifikasi'], true)) {
            $alasan = trim($_POST['alasan_tolak'] ?? '');
            if (mb_strlen($alasan) < 10) throw new RuntimeException('Alasan penolakan wajib minimal 10 karakter.');
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE laporan SET status='ditolak', verifikator_id=?, alasan_tolak=?, tgl_verifikasi=NOW() WHERE id=?")
                ->execute([(int)$user['id'], $alasan, $id]);
            tambah_riwayat($pdo, $id, (int)$user['id'], $laporan['status'], 'ditolak', 'Laporan ditolak: ' . $alasan);
            kirim_notifikasi($pdo, (int)$laporan['user_id'], $id, 'Laporan Ditolak', "Tiket {$laporan['kode_tiket']} ditolak: {$alasan}", 'danger');
            log_aktivitas($pdo, (int)$user['id'], 'verifikasi_tolak', 'laporan', $id, "Menolak {$laporan['kode_tiket']}");
            $pdo->commit();
            set_flash('warning', 'Laporan telah ditolak dengan alasan tercatat.');
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'disposisi' && $role === 'admin' && $laporan['status'] === 'terverifikasi') {
            $dinasId = (int)($_POST['dinas_id'] ?? 0);
            $petugasId = (int)($_POST['petugas_id'] ?? 0);
            $targetSelesai = trim($_POST['target_selesai'] ?? '');
            $estimasiBiaya = $_POST['estimasi_biaya'] !== '' ? (float)$_POST['estimasi_biaya'] : null;
            $instruksi = trim($_POST['instruksi_kerja'] ?? '');
            if ($dinasId <= 0 || $petugasId <= 0 || $targetSelesai === '' || mb_strlen($instruksi) < 10) {
                throw new RuntimeException('Lengkapi dinas, petugas teknis, target selesai, dan instruksi kerja minimal 10 karakter.');
            }
            $nomorSurat = generate_nomor_surat($pdo);
            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE laporan SET status='dijadwalkan', dinas_id=?, admin_id=?, petugas_id=?, estimasi_biaya=?, estimasi_selesai=?, tgl_dijadwalkan=NOW() WHERE id=?"
            )->execute([$dinasId, (int)$user['id'], $petugasId, $estimasiBiaya, $targetSelesai . ' 17:00:00', $id]);

            $pdo->prepare(
                "INSERT INTO surat_tugas (nomor_surat, laporan_id, dinas_id, petugas_id, diterbitkan_oleh, instruksi_kerja, tanggal_tugas, target_selesai, prioritas_tugas, status_tugas)
                 VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 'aktif')"
            )->execute([$nomorSurat, $id, $dinasId, $petugasId, (int)$user['id'], $instruksi, $targetSelesai, $laporan['prioritas']]);

            tambah_riwayat($pdo, $id, (int)$user['id'], 'terverifikasi', 'dijadwalkan', "Diterbitkan Surat Tugas {$nomorSurat}. Target selesai: " . format_tanggal($targetSelesai) . ". {$instruksi}");
            kirim_notifikasi($pdo, $petugasId, $id, 'Surat Tugas Baru', "Anda ditugaskan pada {$nomorSurat} untuk tiket {$laporan['kode_tiket']}.", 'warning');
            kirim_notifikasi($pdo, (int)$laporan['user_id'], $id, 'Laporan Dijadwalkan', "Tiket {$laporan['kode_tiket']} telah dijadwalkan dengan Surat Tugas {$nomorSurat}.", 'info');
            log_aktivitas($pdo, (int)$user['id'], 'terbit_surat_tugas', 'laporan', $id, "Menerbitkan {$nomorSurat}");
            $pdo->commit();
            set_flash('success', "Disposisi berhasil! Surat Tugas {$nomorSurat} telah diterbitkan.");
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'mulai_kerja' && in_array($role, ['petugas', 'admin'], true) && $laporan['status'] === 'dijadwalkan') {
            if ($role === 'petugas' && (int)$laporan['petugas_id'] !== (int)$user['id']) {
                throw new RuntimeException('Tiket ini bukan penugasan Anda.');
            }
            $catatan = trim($_POST['catatan_petugas'] ?? 'Tim teknis tiba di lokasi dan memulai proses perbaikan.');
            $kendala = trim($_POST['kendala_teknis'] ?? '');
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE laporan SET status='dikerjakan', catatan_petugas=?, kendala_teknis=?, tgl_mulai_kerja=NOW() WHERE id=?")
                ->execute([$catatan, $kendala !== '' ? $kendala : null, $id]);
            $pdo->prepare("UPDATE surat_tugas SET status_tugas='dikerjakan', catatan_lapangan=? WHERE laporan_id=?")
                ->execute([$catatan, $id]);
            tambah_riwayat($pdo, $id, (int)$user['id'], 'dijadwalkan', 'dikerjakan', $catatan . ($kendala !== '' ? " (Kendala: {$kendala})" : ''));
            kirim_notifikasi($pdo, (int)$laporan['user_id'], $id, 'Perbaikan Sedang Dikerjakan', "Petugas telah memulai pengerjaan pada tiket {$laporan['kode_tiket']}.", 'info');
            log_aktivitas($pdo, (int)$user['id'], 'mulai_kerja', 'laporan', $id, "Memulai pekerjaan {$laporan['kode_tiket']}");
            $pdo->commit();
            set_flash('success', 'Status tiket diperbarui menjadi Dalam Penanganan.');
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'update_progres' && in_array($role, ['petugas', 'admin'], true) && $laporan['status'] === 'dikerjakan') {
            $catatan = trim($_POST['catatan_petugas'] ?? '');
            $kendala = trim($_POST['kendala_teknis'] ?? '');
            $pdo->prepare("UPDATE laporan SET catatan_petugas=?, kendala_teknis=? WHERE id=?")
                ->execute([$catatan, $kendala !== '' ? $kendala : null, $id]);
            if (!empty($_FILES['foto_progres']['name']) && $_FILES['foto_progres']['error'] === UPLOAD_ERR_OK) {
                $up = upload_foto($_FILES['foto_progres'], 'progress');
                if (!$up['ok']) throw new RuntimeException($up['error']);
                $pdo->prepare("INSERT INTO lampiran_foto (laporan_id, uploaded_by, jenis, file_path, caption, mime_type, file_size) VALUES (?, ?, 'progress', ?, ?, ?, ?)")
                    ->execute([$id, (int)$user['id'], $up['path'], $catatan ?: 'Dokumentasi progres lapangan', $up['mime'], $up['size']]);
            }
            log_aktivitas($pdo, (int)$user['id'], 'update_progres', 'laporan', $id, "Memperbarui catatan progres {$laporan['kode_tiket']}");
            set_flash('success', 'Catatan progres dan foto lapangan berhasil disimpan.');
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'selesaikan' && in_array($role, ['petugas', 'admin'], true) && $laporan['status'] === 'dikerjakan') {
            if ($role === 'petugas' && (int)$laporan['petugas_id'] !== (int)$user['id']) {
                throw new RuntimeException('Tiket ini bukan penugasan Anda.');
            }
            $catatan = trim($_POST['catatan_selesai'] ?? '');
            if (mb_strlen($catatan) < 10) throw new RuntimeException('Catatan penyelesaian minimal 10 karakter.');
            $up = upload_foto($_FILES['foto_perbaikan'] ?? [], 'after');
            if (!$up['ok']) throw new RuntimeException('Wajib unggah foto bukti perbaikan (after): ' . $up['error']);

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE laporan SET status='selesai', foto_perbaikan=?, catatan_petugas=?, tgl_selesai=NOW() WHERE id=?")
                ->execute([$up['path'], $catatan, $id]);
            $pdo->prepare("INSERT INTO lampiran_foto (laporan_id, uploaded_by, jenis, file_path, caption, mime_type, file_size) VALUES (?, ?, 'after', ?, ?, ?, ?)")
                ->execute([$id, (int)$user['id'], $up['path'], 'Bukti selesai: ' . $catatan, $up['mime'], $up['size']]);
            $pdo->prepare("UPDATE surat_tugas SET status_tugas='selesai', catatan_lapangan=? WHERE laporan_id=?")
                ->execute([$catatan, $id]);
            tambah_riwayat($pdo, $id, (int)$user['id'], 'dikerjakan', 'selesai', "Perbaikan selesai dengan foto bukti after. {$catatan}");
            kirim_notifikasi($pdo, (int)$laporan['user_id'], $id, 'Laporan Selesai Diperbaiki!', "Tiket {$laporan['kode_tiket']} telah tuntas. Lihat foto before-after dan berikan ulasan Anda.", 'success');
            kirim_notifikasi_role($pdo, 'admin', $id, 'Tiket Ditutup Selesai', "Petugas menyelesaikan tiket {$laporan['kode_tiket']} beserta bukti foto.", 'success');
            log_aktivitas($pdo, (int)$user['id'], 'selesaikan_laporan', 'laporan', $id, "Menyelesaikan {$laporan['kode_tiket']}");
            $pdo->commit();
            set_flash('success', 'Laporan resmi ditutup sebagai Selesai dengan bukti foto before–after!');
            redirect('laporan_detail.php?id=' . $id);
        }

        if ($action === 'komentar') {
            $pesan = trim($_POST['pesan'] ?? '');
            $isInternal = ($role !== 'pelapor' && !empty($_POST['is_internal'])) ? 1 : 0;
            if (mb_strlen($pesan) < 3) throw new RuntimeException('Komentar minimal 3 karakter.');
            $pdo->prepare("INSERT INTO komentar_laporan (laporan_id, user_id, pesan, is_internal) VALUES (?, ?, ?, ?)")
                ->execute([$id, (int)$user['id'], $pesan, $isInternal]);
            set_flash('success', 'Komentar berhasil dikirim.');
            redirect('laporan_detail.php?id=' . $id . '#komentar');
        }

        if ($action === 'rating' && $laporan['status'] === 'selesai' && (int)$laporan['user_id'] === (int)$user['id']) {
            $skor = (int)($_POST['skor'] ?? 0);
            $ulasan = trim($_POST['ulasan'] ?? '');
            if ($skor < 1 || $skor > 5) throw new RuntimeException('Pilih rating bintang 1 sampai 5.');
            $pdo->prepare(
                "INSERT INTO rating_penanganan (laporan_id, user_id, skor, ulasan)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE skor=VALUES(skor), ulasan=VALUES(ulasan)"
            )->execute([$id, (int)$user['id'], $skor, $ulasan]);
            set_flash('success', 'Terima kasih atas penilaian kepuasan Anda!');
            redirect('laporan_detail.php?id=' . $id);
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', $e->getMessage());
        redirect('laporan_detail.php?id=' . $id);
    }
}

// Ambil data pendukung detail
$rs = $pdo->prepare("SELECT r.*, u.nama AS aktor_nama, u.role AS aktor_role FROM riwayat_status r LEFT JOIN users u ON u.id = r.user_id WHERE r.laporan_id = ? ORDER BY r.created_at ASC, r.id ASC");
$rs->execute([$id]);
$riwayat = $rs->fetchAll();

$fotos = $pdo->prepare("SELECT lf.*, u.nama AS uploader FROM lampiran_foto lf JOIN users u ON u.id = lf.uploaded_by WHERE lf.laporan_id = ? ORDER BY lf.created_at ASC");
$fotos->execute([$id]);
$fotoList = $fotos->fetchAll();

$komSql = "SELECT k.*, u.nama, u.role FROM komentar_laporan k JOIN users u ON u.id = k.user_id WHERE k.laporan_id = ?";
if (!$user || $user['role'] === 'pelapor') {
    $komSql .= " AND k.is_internal = 0";
}
$komSql .= " ORDER BY k.created_at ASC";
$ks = $pdo->prepare($komSql);
$ks->execute([$id]);
$komentars = $ks->fetchAll();

$stStmt = $pdo->prepare("SELECT st.*, d.nama_dinas, u.nama AS petugas_nama FROM surat_tugas st JOIN dinas_instansi d ON d.id = st.dinas_id JOIN users u ON u.id = st.petugas_id WHERE st.laporan_id = ? ORDER BY st.id DESC LIMIT 1");
$stStmt->execute([$id]);
$suratTugas = $stStmt->fetch();

$isSupported = false;
if ($user) {
    $sup = $pdo->prepare("SELECT id FROM dukungan_laporan WHERE laporan_id = ? AND user_id = ?");
    $sup->execute([$id, (int)$user['id']]);
    $isSupported = (bool)$sup->fetchColumn();
}

$dinasList = [];
$petugasList = [];
if ($user && $user['role'] === 'admin' && $laporan['status'] === 'terverifikasi') {
    $dinasList = $pdo->query("SELECT id, nama_dinas, singkatan FROM dinas_instansi WHERE is_active = 1 ORDER BY nama_dinas")->fetchAll();
    $petugasList = $pdo->query("SELECT id, nama, dinas_id, jabatan FROM users WHERE role = 'petugas' AND is_active = 1 ORDER BY nama")->fetchAll();
}

$sm = status_meta($laporan['status']);
$pm = prioritas_meta($laporan['prioritas']);
$steps = [1 => 'Diterima', 2 => 'Verifikasi RT/RW', 3 => 'Dijadwalkan', 4 => 'Dikerjakan', 5 => 'Selesai'];

if ($user) {
    render_app_header('Detail Tiket ' . $laporan['kode_tiket'], $user, ['leaflet' => true]);
} else {
    render_public_header('Detail Tiket ' . $laporan['kode_tiket'], ['nav' => 'peta', 'leaflet' => true]);
    echo '<main class="container section" style="padding-top:1.75rem">';
}
?>

<div class="between mb-2">
    <div>
        <div class="row" style="margin-bottom:.25rem">
            <span class="mono" style="color:var(--teal);font-weight:700"><?= e($laporan['kode_tiket']) ?></span>
            <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
            <span class="prio <?= e($pm['class']) ?>">Prioritas: <?= e($pm['label']) ?></span>
        </div>
        <h2 style="font-size:1.5rem"><?= e($laporan['judul']) ?></h2>
        <p style="font-size:.87rem;color:var(--text-muted)">
            <?= e($laporan['kategori_nama']) ?> &bull; Kel. <?= e($laporan['kelurahan']) ?> RW <?= e($laporan['rw']) ?>/RT <?= e($laporan['rt']) ?> &bull; Dilaporkan <?= e(format_tanggal($laporan['created_at'], true)) ?>
        </p>
    </div>
    <div class="row">
        <button type="button" class="btn <?= $isSupported ? 'btn-teal' : 'btn-outline' ?> btn-sm" data-dukungan-id="<?= $id ?>">
            <span class="dukungan-text"><?= $isSupported ? 'Didukung' : 'Saya Juga Terdampak' ?></span>
            (<span class="dukungan-count"><?= (int)$laporan['dukungan_count'] ?></span>)
        </button>
        <?php if ($suratTugas && $user && in_array($user['role'], ['admin', 'petugas', 'rt_rw'], true)): ?>
            <a href="<?= e(url('surat_tugas_cetak.php?id=' . (int)$suratTugas['id'])) ?>" target="_blank" class="btn btn-navy btn-sm">Cetak Surat Tugas</a>
        <?php endif; ?>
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
        <div class="step-item <?= $cls ?>"><strong>Tahap <?= $num ?></strong><span><?= e($lbl) ?></span></div>
    <?php endforeach; ?>
</div>

<?php if ($laporan['status'] === 'ditolak' && $laporan['alasan_tolak']): ?>
    <div class="alert alert-error mb-2"><span><strong>Laporan ditolak:</strong> <?= e($laporan['alasan_tolak']) ?></span></div>
<?php endif; ?>

<div class="grid-detail">
    <!-- KOLOM KIRI -->
    <div class="stack">
        <!-- Dokumentasi Before-After -->
        <div class="card">
            <h3 style="font-size:1rem;margin-bottom:.75rem"><?= $laporan['foto_perbaikan'] ? 'Perbandingan Foto Before&ndash;After (Geser Pegangan)' : 'Foto Kondisi Awal (Before)' ?></h3>
            <?php if ($laporan['foto_perbaikan']): ?>
                <div class="ba-slider">
                    <img src="<?= e(asset_url($laporan['foto_laporan'])) ?>" alt="Sebelum perbaikan">
                    <div class="ba-after-wrap">
                        <img src="<?= e(asset_url($laporan['foto_perbaikan'])) ?>" alt="Sesudah perbaikan">
                    </div>
                    <span class="ba-tag ba-tag-before">Sebelum</span>
                    <span class="ba-tag ba-tag-after">Sesudah</span>
                    <div class="ba-handle"><div class="ba-handle-knob">&harr;</div></div>
                    <input type="range" min="0" max="100" value="50" class="ba-range" aria-label="Geser perbandingan before after">
                </div>
            <?php else: ?>
                <img src="<?= e(asset_url($laporan['foto_laporan'])) ?>" alt="<?= e($laporan['judul']) ?>" style="width:100%;max-height:420px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--border)">
            <?php endif; ?>

            <div class="mt-2">
                <h4 style="font-size:.9rem;margin-bottom:.35rem">Deskripsi Kerusakan</h4>
                <p style="color:var(--text);font-size:.92rem"><?= nl2br(e($laporan['deskripsi'])) ?></p>
            </div>

            <?php if (count($fotoList) > 1): ?>
            <div class="mt-2">
                <h4 style="font-size:.9rem;margin-bottom:.5rem">Galeri Dokumentasi (<?= count($fotoList) ?> foto)</h4>
                <div class="photo-grid">
                    <?php foreach ($fotoList as $fp): ?>
                        <div class="photo-tile">
                            <a href="<?= e(asset_url($fp['file_path'])) ?>" target="_blank"><img src="<?= e(asset_url($fp['file_path'])) ?>" alt=""></a>
                            <div class="cap"><strong><?= e(strtoupper($fp['jenis'])) ?></strong> &bull; <?= e($fp['uploader']) ?><?= $fp['caption'] ? '<br>' . e($fp['caption']) : '' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- PANEL AKSI SESUAI PERAN & TAHAP -->
        <?php if ($user && in_array($user['role'], ['rt_rw', 'admin'], true) && $laporan['status'] === 'menunggu_verifikasi'): ?>
        <div class="card" style="border-top:3px solid var(--amber)">
            <h3 style="font-size:1.05rem;margin-bottom:.75rem">Panel Verifikasi Wilayah (Tahap 2)</h3>
            <form method="post" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tetapkan Prioritas <span class="req">*</span></label>
                        <select name="prioritas" class="form-control">
                            <?php foreach (['darurat', 'tinggi', 'normal', 'rendah'] as $p): ?>
                                <option value="<?= $p ?>" <?= $laporan['prioritas'] === $p ? 'selected' : '' ?>><?= e(prioritas_meta($p)['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Foto Survei Lapangan (opsional)</label>
                        <input type="file" name="foto_survei" accept="image/jpeg,image/png,image/webp" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label>Catatan Hasil Verifikasi <span class="req">*</span></label>
                        <textarea name="catatan_verifikasi" class="form-control" placeholder="Hasil pengecekan kondisi di lapangan..."></textarea>
                    </div>
                </div>
                <button type="submit" name="action" value="verifikasi_setujui" class="btn btn-teal">Setujui &amp; Teruskan ke Kelurahan</button>
            </form>
            <hr style="border:none;border-top:1px solid var(--border);margin:1.1rem 0">
            <form method="post" class="stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Tolak Laporan (wajib isi alasan)</label>
                    <textarea name="alasan_tolak" class="form-control" style="min-height:66px" placeholder="Contoh: Duplikat dengan tiket INF-... atau di luar kewenangan kelurahan."></textarea>
                </div>
                <button type="submit" name="action" value="verifikasi_tolak" class="btn btn-danger btn-sm" style="align-self:flex-start">Tolak Laporan</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($user && $user['role'] === 'admin' && $laporan['status'] === 'terverifikasi'): ?>
        <div class="card" style="border-top:3px solid var(--indigo)">
            <h3 style="font-size:1.05rem;margin-bottom:.75rem">Disposisi &amp; Penerbitan Surat Tugas (Tahap 3)</h3>
            <form method="post" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="disposisi">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Dinas / Instansi Terkait <span class="req">*</span></label>
                        <select name="dinas_id" class="form-control" required>
                            <option value="">-- Pilih dinas --</option>
                            <?php foreach ($dinasList as $d): ?>
                                <option value="<?= (int)$d['id'] ?>"><?= e($d['singkatan']) ?> &mdash; <?= e($d['nama_dinas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tugaskan Petugas Teknis <span class="req">*</span></label>
                        <select name="petugas_id" class="form-control" required>
                            <option value="">-- Pilih petugas --</option>
                            <?php foreach ($petugasList as $pt): ?>
                                <option value="<?= (int)$pt['id'] ?>"><?= e($pt['nama']) ?> (<?= e($pt['jabatan']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Target Selesai <span class="req">*</span></label>
                        <input type="date" name="target_selesai" class="form-control" required value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Estimasi Biaya (Rp, opsional)</label>
                        <input type="number" name="estimasi_biaya" class="form-control" min="0" step="10000" placeholder="Mis. 1500000">
                    </div>
                    <div class="form-group full">
                        <label>Instruksi Kerja Lapangan <span class="req">*</span></label>
                        <textarea name="instruksi_kerja" class="form-control" required placeholder="Arahan teknis pengerjaan, standar perbaikan, dan pengamanan lokasi..."></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-navy">Terbitkan Surat Tugas &amp; Jadwalkan</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($user && in_array($user['role'], ['petugas', 'admin'], true) && $laporan['status'] === 'dijadwalkan'): ?>
        <div class="card" style="border-top:3px solid var(--amber)">
            <h3 style="font-size:1.05rem;margin-bottom:.75rem">Mulai Penanganan Lapangan (Tahap 4)</h3>
            <form method="post" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mulai_kerja">
                <div class="form-group">
                    <label>Catatan Awal Pengerjaan</label>
                    <textarea name="catatan_petugas" class="form-control" placeholder="Tim sudah tiba di lokasi dan menyiapkan material perbaikan..."></textarea>
                </div>
                <div class="form-group">
                    <label>Kendala Teknis (jika ada)</label>
                    <input type="text" name="kendala_teknis" class="form-control" placeholder="Cuaca hujan, lalu lintas padat, dsb.">
                </div>
                <button type="submit" class="btn btn-amber">Ubah Status ke Dalam Penanganan</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($user && in_array($user['role'], ['petugas', 'admin'], true) && $laporan['status'] === 'dikerjakan'): ?>
        <div class="card" style="border-top:3px solid var(--teal)">
            <h3 style="font-size:1.05rem;margin-bottom:.75rem">Selesaikan Pekerjaan &amp; Bukti Foto After (Tahap 5)</h3>
            <p class="form-hint mb-2">Aturan validasi aktif: tiket <strong>tidak dapat</strong> ditutup sebagai Selesai sebelum foto bukti perbaikan (after) diunggah.</p>
            <form method="post" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="selesaikan">
                <div class="form-group">
                    <label>Foto Bukti Kondisi Akhir (After) <span class="req">*</span></label>
                    <div class="dropzone">
                        <input type="file" name="foto_perbaikan" accept="image/jpeg,image/png,image/webp" required>
                        <div class="dropzone-label"><strong>Klik untuk unggah foto sesudah perbaikan</strong> (JPG, PNG, WEBP &bull; maks. 5 MB)</div>
                        <img class="dropzone-preview" alt="" style="display:none">
                    </div>
                </div>
                <div class="form-group">
                    <label>Catatan Penyelesaian <span class="req">*</span></label>
                    <textarea name="catatan_selesai" class="form-control" required placeholder="Jelaskan hasil perbaikan yang telah dilakukan..."></textarea>
                </div>
                <button type="submit" class="btn btn-teal btn-lg">Tutup Tiket sebagai Selesai</button>
            </form>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0">
            <h4 style="font-size:.9rem;margin-bottom:.6rem">Atau Perbarui Progres Sementara</h4>
            <form method="post" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_progres">
                <div class="form-grid">
                    <div class="form-group full">
                        <input type="text" name="catatan_petugas" class="form-control" value="<?= e($laporan['catatan_petugas'] ?? '') ?>" placeholder="Catatan progres terbaru...">
                    </div>
                    <div class="form-group">
                        <input type="text" name="kendala_teknis" class="form-control" value="<?= e($laporan['kendala_teknis'] ?? '') ?>" placeholder="Kendala teknis...">
                    </div>
                    <div class="form-group">
                        <input type="file" name="foto_progres" accept="image/jpeg,image/png,image/webp" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-outline btn-sm" style="align-self:flex-start">Simpan Progres</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- RATING WARGA -->
        <?php if ($laporan['status'] === 'selesai' && ($laporan['rating_skor'] || ($user && (int)$user['id'] === (int)$laporan['user_id']))): ?>
        <div class="card">
            <h3 style="font-size:1rem;margin-bottom:.6rem">Kepuasan Warga atas Penanganan</h3>
            <?php if ($laporan['rating_skor']): ?>
                <div class="stars-display"><?= str_repeat('&#9733;', (int)$laporan['rating_skor']) . str_repeat('&#9734;', 5 - (int)$laporan['rating_skor']) ?> <strong style="color:var(--navy);font-size:.9rem">(<?= (int)$laporan['rating_skor'] ?>/5)</strong></div>
                <?php if ($laporan['rating_ulasan']): ?><p style="margin-top:.35rem;color:var(--text-muted);font-size:.9rem">&ldquo;<?= e($laporan['rating_ulasan']) ?>&rdquo;</p><?php endif; ?>
            <?php endif; ?>

            <?php if ($user && (int)$user['id'] === (int)$laporan['user_id']): ?>
                <form method="post" class="stack mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rating">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nilai Kepuasan</label>
                            <select name="skor" class="form-control" required>
                                <option value="5">5 - Sangat Puas</option>
                                <option value="4">4 - Puas</option>
                                <option value="3">3 - Cukup</option>
                                <option value="2">2 - Kurang</option>
                                <option value="1">1 - Sangat Kurang</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Ulasan singkat</label>
                            <input type="text" name="ulasan" class="form-control" value="<?= e($laporan['rating_ulasan'] ?? '') ?>" placeholder="Tulis tanggapan Anda...">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-teal btn-sm" style="align-self:flex-start"><?= $laporan['rating_skor'] ? 'Perbarui Rating' : 'Kirim Rating' ?></button>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- KOMENTAR -->
        <div class="card" id="komentar">
            <h3 style="font-size:1rem;margin-bottom:.75rem">Diskusi &amp; Tindak Lanjut (<?= count($komentars) ?>)</h3>
            <?php if ($komentars): ?>
            <div class="comment-list mb-2">
                <?php foreach ($komentars as $km): ?>
                <div class="comment-item <?= $km['is_internal'] ? 'internal' : '' ?>">
                    <div class="comment-head">
                        <strong><?= e($km['nama']) ?> <span style="font-weight:400;color:var(--text-muted)">(<?= e(role_label($km['role'])) ?>)</span>
                        <?php if ($km['is_internal']): ?><span class="prio prio-high">Internal</span><?php endif; ?></strong>
                        <span style="color:var(--text-light)"><?= e(format_tanggal($km['created_at'], true)) ?></span>
                    </div>
                    <p style="font-size:.88rem"><?= nl2br(e($km['pesan'])) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <p style="font-size:.86rem;color:var(--text-muted);margin-bottom:1rem">Belum ada komentar pada tiket ini.</p>
            <?php endif; ?>

            <?php if ($user): ?>
            <form method="post" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="komentar">
                <textarea name="pesan" class="form-control" style="min-height:70px" required placeholder="Tulis pertanyaan, informasi tambahan, atau koordinasi..."></textarea>
                <div class="between">
                    <?php if ($user['role'] !== 'pelapor'): ?>
                        <label style="font-size:.84rem;display:flex;align-items:center;gap:.4rem">
                            <input type="checkbox" name="is_internal" value="1"> Catatan internal (hanya terlihat RT/RW, Admin &amp; Petugas)
                        </label>
                    <?php else: ?><span></span><?php endif; ?>
                    <button type="submit" class="btn btn-navy btn-sm">Kirim Komentar</button>
                </div>
            </form>
            <?php else: ?>
                <p style="font-size:.85rem"><a href="<?= e(url('login.php')) ?>">Masuk</a> untuk menambahkan komentar atau mendukung laporan ini.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- KOLOM KANAN -->
    <div class="stack">
        <div class="card">
            <h3 style="font-size:1rem;margin-bottom:.75rem">Informasi Tiket</h3>
            <dl class="kv-list">
                <dt>Pelapor</dt><dd><?= e($laporan['pelapor_nama']) ?></dd>
                <dt>Alamat</dt><dd><?= e($laporan['alamat']) ?><?= $laporan['patokan'] ? '<br><span style="color:var(--text-muted);font-weight:400">Patokan: ' . e($laporan['patokan']) . '</span>' : '' ?></dd>
                <dt>Koordinat</dt><dd class="mono"><?= e($laporan['latitude']) ?>, <?= e($laporan['longitude']) ?></dd>
                <dt>Wilayah</dt><dd>Kel. <?= e($laporan['kelurahan']) ?> RW <?= e($laporan['rw']) ?>/RT <?= e($laporan['rt']) ?></dd>
                <dt>Verifikator</dt><dd><?= e($laporan['verifikator_nama'] ?: 'Menunggu') ?></dd>
                <dt>Dinas Terkait</dt><dd><?= e($laporan['nama_dinas'] ?: 'Belum ditentukan') ?></dd>
                <dt>Petugas</dt><dd><?= e($laporan['petugas_nama'] ?: 'Belum ditugaskan') ?></dd>
                <dt>Surat Tugas</dt><dd class="mono"><?= e($laporan['nomor_surat_tugas'] ?: '-') ?></dd>
                <dt>Target Selesai</dt><dd><?= e(format_tanggal($laporan['estimasi_selesai'])) ?></dd>
                <dt>Estimasi Biaya</dt><dd><?= e(format_rupiah($laporan['estimasi_biaya'])) ?></dd>
                <dt>Status SLA</dt><dd><?= e(ucfirst(str_replace('_', ' ', $laporan['status_sla']))) ?> (<?= (int)$laporan['umur_jam'] ?> jam)</dd>
            </dl>

            <?php if ($laporan['catatan_verifikasi']): ?>
                <div class="mt-2" style="padding:.65rem;background:var(--blue-soft);border-radius:6px;font-size:.83rem">
                    <strong>Catatan Verifikasi:</strong><br><?= e($laporan['catatan_verifikasi']) ?>
                </div>
            <?php endif; ?>
            <?php if ($laporan['catatan_petugas']): ?>
                <div class="mt-2" style="padding:.65rem;background:var(--teal-soft);border-radius:6px;font-size:.83rem">
                    <strong>Catatan Petugas:</strong><br><?= e($laporan['catatan_petugas']) ?>
                </div>
            <?php endif; ?>
            <?php if ($laporan['kendala_teknis']): ?>
                <div class="mt-2" style="padding:.65rem;background:var(--amber-soft);border-radius:6px;font-size:.83rem">
                    <strong>Kendala Teknis:</strong><br><?= e($laporan['kendala_teknis']) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 style="font-size:1rem;margin-bottom:.65rem">Lokasi pada Peta</h3>
            <div id="detail-map" class="map-box map-sm"></div>
            <a href="https://www.google.com/maps?q=<?= e($laporan['latitude']) ?>,<?= e($laporan['longitude']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm btn-block mt-2">Buka di Google Maps</a>
        </div>

        <div class="card">
            <h3 style="font-size:1rem;margin-bottom:.75rem">Riwayat Log Status</h3>
            <div class="timeline">
                <?php foreach ($riwayat as $rw):
                    $ns = status_meta($rw['status_baru']);
                ?>
                <div class="tl-item">
                    <span class="tl-dot" style="background:<?= e($ns['color']) ?>"></span>
                    <div class="tl-head">
                        <span class="badge <?= e($ns['class']) ?>"><?= e($ns['short']) ?></span>
                        <span class="tl-time"><?= e(format_tanggal($rw['created_at'], true)) ?></span>
                    </div>
                    <p class="tl-note"><?= e($rw['catatan']) ?></p>
                    <?php if ($rw['aktor_nama']): ?>
                        <div class="tl-actor"><?= e($rw['aktor_nama']) ?> &bull; <?= e(role_label($rw['aktor_role'])) ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
if (!$user) echo '</main>';
$lat = (float)$laporan['latitude'];
$lng = (float)$laporan['longitude'];
$pinColor = $sm['color'];
$scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', () => {
  const m = L.map('detail-map').setView([{$lat}, {$lng}], 17);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
  L.marker([{$lat}, {$lng}], { icon: window.createCivicMarker('{$pinColor}') }).addTo(m);
});
</script>
JS;
if ($user) {
    render_app_footer(['leaflet' => true, 'scripts' => $scripts]);
} else {
    render_public_footer(['leaflet' => true, 'scripts' => $scripts]);
}
