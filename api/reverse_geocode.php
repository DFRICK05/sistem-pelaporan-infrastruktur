<?php
/**
 * JSON API: Reverse Geocoding (Koordinat -> Alamat Otomatis via OpenStreetMap Nominatim)
 */
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');

$latRaw = str_replace(',', '.', trim((string)($_GET['lat'] ?? '')));
$lngRaw = str_replace(',', '.', trim((string)($_GET['lng'] ?? '')));

if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Format koordinat tidak valid.']);
    exit;
}

$lat = (float)$latRaw;
$lng = (float)$lngRaw;

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Nilai latitude/longitude di luar jangkauan.']);
    exit;
}

$apiUrl = 'https://nominatim.openstreetmap.org/reverse?' . http_build_query([
    'format' => 'jsonv2',
    'lat' => $lat,
    'lon' => $lng,
    'zoom' => 18,
    'addressdetails' => 1,
    'accept-language' => 'id',
]);

$body = false;
$httpCode = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($apiUrl);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 7,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_USERAGENT => 'SIPRASKU-Kiaracondong/1.0 (Academic UAS Project UNIBI)',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ];
    $caBundle = 'C:/laragon/etc/ssl/cacert.pem';
    if (file_exists($caBundle)) {
        $opts[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
}

if (!$body || $httpCode !== 200) {
    echo json_encode([
        'ok' => false,
        'message' => 'Alamat otomatis tidak tersedia saat ini. Silakan isi manual.',
    ]);
    exit;
}

$data = json_decode($body, true);
if (!is_array($data) || empty($data['display_name'])) {
    echo json_encode([
        'ok' => false,
        'message' => 'Alamat untuk titik ini tidak ditemukan. Silakan lengkapi manual.',
    ]);
    exit;
}

$addr = $data['address'] ?? [];
$parts = [];

$road = $addr['road'] ?? $addr['pedestrian'] ?? $addr['footway'] ?? $addr['neighbourhood'] ?? '';
if ($road !== '') {
    $parts[] = $road . (!empty($addr['house_number']) ? ' No. ' . $addr['house_number'] : '');
}
$kelurahan = $addr['village'] ?? $addr['suburb'] ?? $addr['quarter'] ?? '';
if ($kelurahan !== '') {
    $parts[] = 'Kel. ' . $kelurahan;
}
$kecamatan = $addr['city_district'] ?? $addr['district'] ?? $addr['municipality'] ?? '';
if ($kecamatan !== '' && stripos($kecamatan, $kelurahan) === false) {
    $parts[] = $kecamatan;
}
$kota = $addr['city'] ?? $addr['town'] ?? $addr['county'] ?? '';
if ($kota !== '') {
    $parts[] = $kota;
}
if (!empty($addr['postcode'])) {
    $parts[] = $addr['postcode'];
}

$alamatRingkas = $parts ? implode(', ', $parts) : (string)$data['display_name'];

echo json_encode([
    'ok' => true,
    'alamat' => $alamatRingkas,
    'display_name' => (string)$data['display_name'],
    'kelurahan' => $kelurahan,
    'kecamatan' => $kecamatan,
    'kota' => $kota,
]);
