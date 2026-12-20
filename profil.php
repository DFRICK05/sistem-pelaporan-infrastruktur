<?php
/**
 * Profil Pengguna & Ubah Kata Sandi
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_app.php';

$user = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profil') {
        $nama = trim($_POST['nama'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        if (mb_strlen($nama) < 3) {
            set_flash('error', 'Nama minimal 3 karakter.');
        } else {
            $pdo->prepare("UPDATE users SET nama=?, no_hp=?, alamat=? WHERE id=?")->execute([$nama, $noHp, $alamat, (int)$user['id']]);
            log_aktivitas($pdo, (int)$user['id'], 'update_profil', 'users', (int)$user['id'], 'Memperbarui biodata profil');
            set_flash('success', 'Profil berhasil diperbarui.');
        }
        redirect('profil.php');
    }
    if ($action === 'update_password') {
        $old = (string)($_POST['password_lama'] ?? '');
        $new = (string)($_POST['password_baru'] ?? '');
        $confirm = (string)($_POST['password_konfirmasi'] ?? '');
        $hash = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $hash->execute([(int)$user['id']]);
        if (!password_verify($old, (string)$hash->fetchColumn())) {
            set_flash('error', 'Kata sandi lama tidak cocok.');
        } elseif (strlen($new) < 8 || $new !== $confirm) {
            set_flash('error', 'Kata sandi baru minimal 8 karakter dan konfirmasi harus sama.');
        } else {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_BCRYPT), (int)$user['id']]);
            log_aktivitas($pdo, (int)$user['id'], 'ubah_password', 'users', (int)$user['id'], 'Mengubah kata sandi akun');
            set_flash('success', 'Kata sandi berhasil diperbarui.');
        }
        redirect('profil.php');
    }
}

$user = current_user($pdo, true);
render_app_header('Profil Saya', $user, ['nav' => 'profil']);
?>

<div class="grid-2">
    <div class="card">
        <h3 style="font-size:1.05rem;margin-bottom:1rem">Biodata Akun</h3>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="update_profil">
            <div class="form-group"><label>Email</label><input type="email" class="form-control" disabled value="<?= e($user['email']) ?>"></div>
            <div class="form-group"><label>Peran</label><input type="text" class="form-control" disabled value="<?= e(role_label($user['role'])) ?>"></div>
            <div class="form-group"><label>Nama lengkap</label><input type="text" name="nama" class="form-control" required value="<?= e($user['nama']) ?>"></div>
            <div class="form-group"><label>No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control" value="<?= e($user['no_hp'] ?? '') ?>"></div>
            <div class="form-group"><label>Alamat</label><textarea name="alamat" class="form-control"><?= e($user['alamat'] ?? '') ?></textarea></div>
            <button type="submit" class="btn btn-teal">Simpan Perubahan</button>
        </form>
    </div>

    <div class="card">
        <h3 style="font-size:1.05rem;margin-bottom:1rem">Keamanan Kata Sandi</h3>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="update_password">
            <div class="form-group"><label>Kata sandi lama</label><input type="password" name="password_lama" class="form-control" required></div>
            <div class="form-group"><label>Kata sandi baru (min. 8 karakter)</label><input type="password" name="password_baru" class="form-control" required></div>
            <div class="form-group"><label>Konfirmasi kata sandi baru</label><input type="password" name="password_konfirmasi" class="form-control" required></div>
            <button type="submit" class="btn btn-navy">Perbarui Kata Sandi</button>
        </form>
    </div>
</div>

<?php render_app_footer(); ?>
