<?php
/**
 * Cetak Surat Tugas / Disposisi Resmi (Print-Friendly)
 */
require_once __DIR__ . '/config/app.php';
$user = require_role($pdo, ['admin', 'petugas', 'rt_rw']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT st.*, l.kode_tiket, l.judul, l.alamat, l.deskripsi, l.latitude, l.longitude,
            k.nama AS kategori_nama, w.kelurahan, w.kecamatan, w.rw, w.rt,
            d.nama_dinas, d.alamat AS dinas_alamat, d.telepon AS dinas_telp,
            u_p.nama AS petugas_nama, u_p.nip AS petugas_nip, u_p.jabatan AS petugas_jabatan, u_p.no_hp AS petugas_hp,
            u_a.nama AS admin_nama, u_a.nip AS admin_nip, u_a.jabatan AS admin_jabatan
     FROM surat_tugas st
     JOIN laporan l ON l.id = st.laporan_id
     JOIN kategori_kerusakan k ON k.id = l.kategori_id
     JOIN wilayah w ON w.id = l.wilayah_id
     JOIN dinas_instansi d ON d.id = st.dinas_id
     JOIN users u_p ON u_p.id = st.petugas_id
     JOIN users u_a ON u_a.id = st.diterbitkan_oleh
     WHERE st.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$st = $stmt->fetch();
if (!$st) {
    set_flash('error', 'Surat tugas tidak ditemukan.');
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas <?= e($st['nomor_surat']) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body style="padding:1.5rem">
    <div class="no-print" style="max-width:820px;margin:0 auto 1rem;display:flex;justify-content:space-between">
        <a href="<?= e(url('laporan_detail.php?id=' . (int)$st['laporan_id'])) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Tiket</a>
        <button onclick="window.print()" class="btn btn-navy btn-sm">Cetak / Simpan PDF</button>
    </div>

    <div class="print-doc">
        <div class="kop-surat">
            <div class="kop-surat-text">
                <p style="font-weight:600;letter-spacing:.05em">PEMERINTAH KOTA BANDUNG</p>
                <h2>KECAMATAN KIARACONDONG</h2>
                <p>Jl. Ibrahim Adjie No. 329, Bandung &bull; Telp. (022) 731-4412 &bull; pelayanan@kiaracondong.bandung.go.id</p>
            </div>
        </div>

        <div style="text-align:center;margin-bottom:1.5rem">
            <h3 style="text-decoration:underline;font-size:1.15rem">SURAT PERINTAH TUGAS PENANGANAN INFRASTRUKTUR</h3>
            <p class="mono" style="margin-top:.2rem">Nomor: <?= e($st['nomor_surat']) ?></p>
        </div>

        <p style="margin-bottom:1rem">Berdasarkan laporan masyarakat yang telah diverifikasi oleh pengurus wilayah (RT/RW), dengan ini menugaskan kepada:</p>

        <dl class="kv-list" style="grid-template-columns:180px 1fr;margin-bottom:1.25rem;padding:1rem;background:var(--surface-alt);border:1px solid var(--border);border-radius:6px">
            <dt>Nama Petugas</dt><dd><strong><?= e($st['petugas_nama']) ?></strong></dd>
            <dt>NIP / Jabatan</dt><dd><?= e($st['petugas_nip'] ?: '-') ?> / <?= e($st['petugas_jabatan']) ?></dd>
            <dt>Instansi / Dinas</dt><dd><?= e($st['nama_dinas']) ?></dd>
            <dt>Kontak</dt><dd><?= e($st['petugas_hp'] ?: '-') ?></dd>
        </dl>

        <p style="margin-bottom:.75rem">Untuk segera melaksanakan peninjauan dan perbaikan fasilitas umum dengan rincian sebagai berikut:</p>

        <dl class="kv-list" style="grid-template-columns:180px 1fr;margin-bottom:1.25rem">
            <dt>Kode Tiket</dt><dd class="mono"><?= e($st['kode_tiket']) ?></dd>
            <dt>Judul Kerusakan</dt><dd><?= e($st['judul']) ?></dd>
            <dt>Kategori / Prioritas</dt><dd><?= e($st['kategori_nama']) ?> &mdash; <strong><?= e(ucfirst($st['prioritas_tugas'])) ?></strong></dd>
            <dt>Alamat Lokasi</dt><dd><?= e($st['alamat']) ?> (RW <?= e($st['rw']) ?>/RT <?= e($st['rt']) ?>)</dd>
            <dt>Koordinat GPS</dt><dd class="mono"><?= e($st['latitude']) ?>, <?= e($st['longitude']) ?></dd>
            <dt>Tanggal Penugasan</dt><dd><?= e(format_tanggal($st['tanggal_tugas'])) ?></dd>
            <dt>Target Selesai</dt><dd><strong><?= e(format_tanggal($st['target_selesai'])) ?></strong></dd>
            <dt>Instruksi Kerja</dt><dd><?= nl2br(e($st['instruksi_kerja'])) ?></dd>
        </dl>

        <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:2rem">Setelah pekerjaan selesai, petugas wajib mengunggah foto dokumentasi kondisi akhir (<em>after</em>) ke sistem SIPRASKU sebagai bukti pertanggungjawaban dan transparansi publik.</p>

        <div style="display:flex;justify-content:flex-end;margin-top:2.5rem">
            <div style="text-align:center;min-width:250px">
                <p>Bandung, <?= e(format_tanggal($st['tanggal_tugas'])) ?></p>
                <p style="margin-bottom:4rem"><?= e($st['admin_jabatan']) ?></p>
                <p><strong><u><?= e($st['admin_nama']) ?></u></strong></p>
                <p class="mono" style="font-size:.8rem">NIP. <?= e($st['admin_nip'] ?: '-') ?></p>
            </div>
        </div>
    </div>
</body>
</html>
