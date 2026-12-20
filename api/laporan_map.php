<?php
/**
 * JSON API: Data Marker Peta Publik Sebaran Laporan
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

$where = ['is_publik = 1'];
$params = [];

if (!empty($_GET['status']) && in_array($_GET['status'], ['menunggu_verifikasi', 'terverifikasi', 'dijadwalkan', 'dikerjakan', 'selesai', 'ditolak'], true)) {
    $where[] = 'status = ?';
    $params[] = $_GET['status'];
}
if (!empty($_GET['kategori_id']) && ctype_digit((string)$_GET['kategori_id'])) {
    $where[] = 'kategori_id = ?';
    $params[] = (int)$_GET['kategori_id'];
}
if (!empty($_GET['wilayah_id']) && ctype_digit((string)$_GET['wilayah_id'])) {
    $where[] = 'wilayah_id = ?';
    $params[] = (int)$_GET['wilayah_id'];
}
if (!empty($_GET['prioritas']) && in_array($_GET['prioritas'], ['rendah', 'normal', 'tinggi', 'darurat'], true)) {
    $where[] = 'prioritas = ?';
    $params[] = $_GET['prioritas'];
}
if (!empty($_GET['q'])) {
    $like = '%' . trim($_GET['q']) . '%';
    $where[] = '(kode_tiket LIKE ? OR judul LIKE ? OR alamat LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT id, kode_tiket, judul, status, prioritas, kategori_nama, kategori_warna,
               kelurahan, rw, rt, alamat, latitude, longitude, foto_laporan, foto_perbaikan,
               dukungan_count, created_at, status_sla
        FROM v_laporan_lengkap
        WHERE " . implode(' AND ', $where) . "
        ORDER BY created_at DESC
        LIMIT 250";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$items = array_map(function ($r) {
    $sm = status_meta($r['status']);
    $pm = prioritas_meta($r['prioritas']);
    return [
        'id' => (int)$r['id'],
        'kode_tiket' => $r['kode_tiket'],
        'judul' => $r['judul'],
        'status' => $r['status'],
        'status_label' => $sm['label'],
        'status_color' => $sm['color'],
        'prioritas' => $r['prioritas'],
        'prioritas_label' => $pm['label'],
        'kategori_nama' => $r['kategori_nama'],
        'kategori_warna' => $r['kategori_warna'],
        'wilayah' => 'RW ' . $r['rw'] . '/RT ' . $r['rt'],
        'alamat' => $r['alamat'],
        'lat' => (float)$r['latitude'],
        'lng' => (float)$r['longitude'],
        'foto' => asset_url($r['foto_laporan']),
        'has_after' => !empty($r['foto_perbaikan']),
        'dukungan' => (int)$r['dukungan_count'],
        'tanggal' => format_tanggal($r['created_at']),
        'detail_url' => url('laporan_detail.php?id=' . (int)$r['id']),
    ];
}, $rows);

echo json_encode(['ok' => true, 'count' => count($items), 'data' => $items]);
