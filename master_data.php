<?php
/**
 * Manajemen Master Data (Admin): Kategori, Dinas, Wilayah, Pengguna
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_role($pdo, ['admin']);
$tab = $_GET['tab'] ?? 'kategori';
if (!in_array($tab, ['kategori', 'dinas', 'wilayah', 'users'], true)) $tab = 'kategori';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_kategori') {
            $kode = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['kode'] ?? '')));
            $nama = trim($_POST['nama'] ?? '');
            $dinasId = (int)($_POST['default_dinas_id'] ?? 0) ?: null;
            $sla = max(6, (int)($_POST['sla_jam_default'] ?? 72));
            $warna = trim($_POST['warna_hex'] ?? '#0D7A6D');
            if ($kode === '' || $nama === '') throw new RuntimeException('Kode dan nama kategori wajib diisi.');
            $pdo->prepare("INSERT INTO kategori_kerusakan (kode, nama, default_dinas_id, sla_jam_default, warna_hex) VALUES (?, ?, ?, ?, ?)")
                ->execute([$kode, $nama, $dinasId, $sla, $warna]);
            set_flash('success', 'Kategori baru berhasil ditambahkan.');
            redirect('master_data.php?tab=kategori');
        }
        if ($action === 'add_wilayah') {
            $kode = strtoupper(trim($_POST['kode_wilayah'] ?? ''));
            $rw = str_pad(preg_replace('/\D/', '', $_POST['rw'] ?? ''), 2, '0', STR_PAD_LEFT);
            $rt = str_pad(preg_replace('/\D/', '', $_POST['rt'] ?? ''), 2, '0', STR_PAD_LEFT);
            $ketua = trim($_POST['nama_ketua'] ?? '');
            $kontak = trim($_POST['kontak_ketua'] ?? '');
            $lat = (float)($_POST['latitude'] ?? -6.9236);
            $lng = (float)($_POST['longitude'] ?? 107.6462);
            $kelurahan = trim($_POST['kelurahan'] ?? 'Babakansari') ?: 'Babakansari';
            $pdo->prepare("INSERT INTO wilayah (kode_wilayah, kelurahan, kecamatan, rw, rt, nama_ketua, kontak_ketua, latitude, longitude) VALUES (?, ?, 'Kiaracondong', ?, ?, ?, ?, ?, ?)")
                ->execute([$kode, $kelurahan, $rw, $rt, $ketua, $kontak, $lat, $lng]);
            set_flash('success', 'Wilayah RT/RW baru berhasil ditambahkan.');
            redirect('master_data.php?tab=wilayah');
        }
        if ($action === 'toggle_user') {
            $uid = (int)($_POST['user_id'] ?? 0);
            if ($uid === (int)$user['id']) throw new RuntimeException('Tidak dapat menonaktifkan akun sendiri.');
            $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$uid]);
            log_aktivitas($pdo, (int)$user['id'], 'toggle_user', 'users', $uid, 'Mengubah status aktif pengguna');
            set_flash('success', 'Status pengguna diperbarui.');
            redirect('master_data.php?tab=users');
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
        redirect('master_data.php?tab=' . $tab);
    }
}

$dinasList = $pdo->query("SELECT * FROM dinas_instansi ORDER BY id")->fetchAll();
$kategoris = $pdo->query("SELECT k.*, d.singkatan AS dinas_singkatan FROM kategori_kerusakan k LEFT JOIN dinas_instansi d ON d.id = k.default_dinas_id ORDER BY k.id")->fetchAll();
$wilayahs = $pdo->query("SELECT * FROM wilayah ORDER BY rw, rt")->fetchAll();
$users = $pdo->query("SELECT u.*, w.rw, w.rt, d.singkatan AS dinas_singkatan FROM users u LEFT JOIN wilayah w ON w.id = u.wilayah_id LEFT JOIN dinas_instansi d ON d.id = u.dinas_id ORDER BY u.role, u.nama")->fetchAll();

render_app_header('Master Data', $user, ['nav' => 'master']);
?>

<div class="tabs">
    <a class="tab-link <?= $tab === 'kategori' ? 'active' : '' ?>" href="?tab=kategori">Kategori Kerusakan (<?= count($kategoris) ?>)</a>
    <a class="tab-link <?= $tab === 'dinas' ? 'active' : '' ?>" href="?tab=dinas">Dinas / Instansi (<?= count($dinasList) ?>)</a>
    <a class="tab-link <?= $tab === 'wilayah' ? 'active' : '' ?>" href="?tab=wilayah">Wilayah RW/RT (<?= count($wilayahs) ?>)</a>
    <a class="tab-link <?= $tab === 'users' ? 'active' : '' ?>" href="?tab=users">Pengguna (<?= count($users) ?>)</a>
</div>

<?php if ($tab === 'kategori'): ?>
<div class="grid-detail">
    <div class="card card-flush">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Kode</th><th>Nama</th><th>Dinas Default</th><th>SLA</th><th>Warna</th></tr></thead>
                <tbody>
                    <?php foreach ($kategoris as $k): ?>
                    <tr>
                        <td class="mono"><?= e($k['kode']) ?></td>
                        <td><strong><?= e($k['nama']) ?></strong></td>
                        <td><?= e($k['dinas_singkatan'] ?: '-') ?></td>
                        <td><?= (int)$k['sla_jam_default'] ?> jam</td>
                        <td><span class="legend-dot" style="display:inline-block;background:<?= e($k['warna_hex']) ?>"></span> <span class="mono"><?= e($k['warna_hex']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <h3 style="font-size:1rem;margin-bottom:.75rem">Tambah Kategori Baru</h3>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_kategori">
            <div class="form-group"><label for="kat-kode">Kode unik</label><input id="kat-kode" type="text" name="kode" class="form-control mono" required placeholder="mis. jembatan_rusak"></div>
            <div class="form-group"><label for="kat-nama">Nama kategori</label><input id="kat-nama" type="text" name="nama" class="form-control" required></div>
            <div class="form-group"><label for="kat-dinas">Dinas default</label>
                <select id="kat-dinas" name="default_dinas_id" class="form-control">
                    <?php foreach ($dinasList as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['singkatan']) ?> - <?= e($d['nama_dinas']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group"><label for="kat-sla">SLA (jam)</label><input id="kat-sla" type="number" name="sla_jam_default" class="form-control" value="72"></div>
                <div class="form-group"><label for="kat-warna">Warna pin</label><input id="kat-warna" type="color" name="warna_hex" class="form-control" value="#0D7A6D" style="height:40px"></div>
            </div>
            <button type="submit" class="btn btn-teal">Simpan Kategori</button>
        </form>
    </div>
</div>
<?php elseif ($tab === 'dinas'): ?>
<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Kode</th><th>Nama Dinas / Instansi</th><th>Alamat</th><th>Telepon</th><th>Email</th></tr></thead>
            <tbody>
                <?php foreach ($dinasList as $d): ?>
                <tr>
                    <td class="mono"><?= e($d['kode_dinas']) ?></td>
                    <td><strong><?= e($d['nama_dinas']) ?></strong> (<?= e($d['singkatan']) ?>)</td>
                    <td><?= e($d['alamat']) ?></td>
                    <td><?= e($d['telepon']) ?></td>
                    <td><?= e($d['email']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($tab === 'wilayah'): ?>
<div class="grid-detail">
    <div class="card card-flush">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Kode</th><th>RW/RT</th><th>Ketua</th><th>Kontak</th><th>Koordinat</th></tr></thead>
                <tbody>
                    <?php foreach ($wilayahs as $w): ?>
                    <tr>
                        <td class="mono"><?= e($w['kode_wilayah']) ?></td>
                        <td><strong>RW <?= e($w['rw']) ?> / RT <?= e($w['rt']) ?></strong></td>
                        <td><?= e($w['nama_ketua']) ?></td>
                        <td><?= e($w['kontak_ketua']) ?></td>
                        <td class="mono" style="font-size:.78rem"><?= e($w['latitude']) ?>, <?= e($w['longitude']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <h3 style="font-size:1rem;margin-bottom:.75rem">Tambah Wilayah RT/RW</h3>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_wilayah">
            <div class="form-group"><label for="wil-kode">Kode wilayah</label><input id="wil-kode" type="text" name="kode_wilayah" class="form-control mono" required placeholder="KC-BBS-07"></div>
            <div class="form-group"><label for="wil-kel">Kelurahan (Kec. Kiaracondong)</label>
                <select id="wil-kel" name="kelurahan" class="form-control" required>
                    <option value="Babakansari">Babakansari</option>
                    <option value="Babakansurabaya">Babakansurabaya</option>
                    <option value="Cicaheum">Cicaheum</option>
                    <option value="Kebonkangkung">Kebonkangkung</option>
                    <option value="Kebunjayanti">Kebunjayanti</option>
                    <option value="Sukapura">Sukapura</option>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group"><label for="wil-rw">RW</label><input id="wil-rw" type="text" name="rw" class="form-control" required placeholder="07"></div>
                <div class="form-group"><label for="wil-rt">RT</label><input id="wil-rt" type="text" name="rt" class="form-control" required placeholder="01"></div>
            </div>
            <div class="form-group"><label for="wil-ketua">Nama Ketua RT/RW</label><input id="wil-ketua" type="text" name="nama_ketua" class="form-control"></div>
            <div class="form-group"><label for="wil-kontak">Kontak</label><input id="wil-kontak" type="text" name="kontak_ketua" class="form-control"></div>
            <div class="form-grid">
                <div class="form-group"><label for="wil-lat">Latitude</label><input id="wil-lat" type="text" name="latitude" class="form-control mono" value="-6.9236"></div>
                <div class="form-group"><label for="wil-lng">Longitude</label><input id="wil-lng" type="text" name="longitude" class="form-control mono" value="107.6462"></div>
            </div>
            <button type="submit" class="btn btn-teal">Simpan Wilayah</button>
        </form>
    </div>
</div>
<?php else: ?>
<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Nama &amp; Email</th><th>Peran</th><th>Unit / Wilayah</th><th>Login Terakhir</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= e($u['nama']) ?></strong><div style="font-size:.78rem;color:var(--text-muted)"><?= e($u['email']) ?></div></td>
                    <td><span class="role-pill role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
                    <td><?= $u['rw'] ? 'RW ' . e($u['rw']) . '/RT ' . e($u['rt']) : e($u['dinas_singkatan'] ?: 'Kelurahan') ?></td>
                    <td style="font-size:.82rem;color:var(--text-muted)"><?= e(format_tanggal($u['last_login_at'], true)) ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge badge-done">Aktif</span>' : '<span class="badge badge-rejected">Nonaktif</span>' ?></td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm"><?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php render_app_footer(); ?>
