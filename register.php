<?php
/**
 * Registrasi Akun Warga (Pelapor)
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';

if (current_user($pdo)) {
    redirect('dashboard.php');
}

$wilayahs = $pdo->query("SELECT id, kelurahan, rw, rt FROM wilayah WHERE is_active = 1 ORDER BY rw, rt")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $nik = preg_replace('/\D/', '', $_POST['nik'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $noHp = trim($_POST['no_hp'] ?? '');
    $wilayahId = (int)($_POST['wilayah_id'] ?? 0);
    $alamat = trim($_POST['alamat'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($nama) < 3) $errors[] = 'Nama lengkap minimal 3 karakter.';
    if ($nik !== '' && strlen($nik) !== 16) $errors[] = 'NIK harus terdiri dari tepat 16 digit angka (atau kosongkan).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($wilayahId <= 0) $errors[] = 'Pilih wilayah RW/RT domisili Anda.';
    if (strlen($password) < 8) $errors[] = 'Kata sandi minimal 8 karakter.';
    if ($password !== $confirm) $errors[] = 'Konfirmasi kata sandi tidak sama.';

    if (!$errors) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            $errors[] = 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.';
        }
        if ($nik !== '') {
            $chkNik = $pdo->prepare("SELECT id FROM users WHERE nik = ? LIMIT 1");
            $chkNik->execute([$nik]);
            if ($chkNik->fetchColumn()) {
                $errors[] = 'NIK tersebut sudah digunakan oleh akun lain.';
            }
        }
    }

    if (!$errors) {
        $roleId = (int)$pdo->query("SELECT id FROM roles WHERE kode = 'pelapor' LIMIT 1")->fetchColumn();
        $stmt = $pdo->prepare(
            "INSERT INTO users (role_id, role, wilayah_id, nik, nama, email, password, no_hp, alamat, jabatan)
             VALUES (?, 'pelapor', ?, ?, ?, ?, ?, ?, ?, 'Warga Pelapor')"
        );
        $stmt->execute([
            $roleId,
            $wilayahId,
            $nik !== '' ? $nik : null,
            $nama,
            $email,
            password_hash($password, PASSWORD_BCRYPT),
            $noHp,
            $alamat,
        ]);
        $newId = (int)$pdo->lastInsertId();
        log_aktivitas($pdo, $newId, 'register', 'users', $newId, 'Pendaftaran warga baru: ' . $email);
        set_flash('success', 'Registrasi berhasil! Silakan masuk menggunakan email dan kata sandi Anda.');
        redirect('login.php');
    }
}

render_public_header('Daftar Warga', ['nav' => 'register']);
?>

<main class="container section" style="padding-top:2rem;max-width:700px">
    <div class="auth-card">
        <h1 style="font-size:1.55rem;margin-bottom:.25rem">Registrasi akun warga</h1>
        <p style="font-size:.9rem;color:var(--text-muted);margin-bottom:1.35rem">Setelah mendaftar, Anda dapat langsung membuat laporan kerusakan infrastruktur dan memantau status perbaikannya.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error mb-2">
                <div>
                    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register.php')) ?>" class="form-grid">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="nama">Nama lengkap <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" class="form-control" required value="<?= e($_POST['nama'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="nik">NIK (16 digit, opsional)</label>
                <input type="text" id="nik" name="nik" class="form-control mono" maxlength="16" value="<?= e($_POST['nik'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="no_hp">Nomor HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" value="<?= e($_POST['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
            </div>
            <div class="form-group full">
                <label for="wilayah_id">Wilayah RW/RT Domisili <span class="req">*</span></label>
                <select id="wilayah_id" name="wilayah_id" class="form-control" required>
                    <option value="">-- Pilih RW/RT --</option>
                    <?php foreach ($wilayahs as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= (int)($_POST['wilayah_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>>
                            Kel. <?= e($w['kelurahan']) ?> &mdash; RW <?= e($w['rw']) ?> / RT <?= e($w['rt']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full">
                <label for="alamat">Alamat lengkap</label>
                <textarea id="alamat" name="alamat" class="form-control" style="min-height:70px"><?= e($_POST['alamat'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label for="password">Kata sandi (min. 8 karakter) <span class="req">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password_confirm">Ulangi kata sandi <span class="req">*</span></label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required>
            </div>
            <div class="form-group full mt-1">
                <button type="submit" class="btn btn-teal btn-lg btn-block">Buat Akun Warga</button>
            </div>
        </form>
        <p style="margin-top:1.1rem;text-align:center;font-size:.87rem;color:var(--text-muted)">
            Sudah punya akun? <a href="<?= e(url('login.php')) ?>"><strong>Masuk sekarang</strong></a>
        </p>
    </div>
</main>

<?php render_public_footer(); ?>
