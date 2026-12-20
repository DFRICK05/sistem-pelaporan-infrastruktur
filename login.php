<?php
/**
 * Halaman Login Multi-Peran + Quick-Fill Akun Demo untuk Evaluasi UAS
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/layout_public.php';

if (current_user($pdo)) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $userRow = $stmt->fetch();

        if ($userRow && (int)$userRow['is_active'] === 1 && password_verify($password, $userRow['password'])) {
            login_user($pdo, $userRow);
            set_flash('success', 'Selamat datang kembali, ' . $userRow['nama'] . '.');
            redirect('dashboard.php');
        } else {
            log_aktivitas($pdo, $userRow ? (int)$userRow['id'] : null, 'login_gagal', 'users', $userRow ? (int)$userRow['id'] : null, 'Percobaan login gagal untuk email: ' . $email);
            $error = 'Email atau kata sandi tidak cocok, atau akun sedang dinonaktifkan.';
        }
    }
}

render_public_header('Masuk', ['nav' => 'login']);
?>

<main class="auth-wrap">
    <div>
        <h1 style="font-size:2.1rem;margin-bottom:.75rem">Satu portal untuk empat peran penanganan.</h1>
        <p style="color:var(--text-muted);font-size:1rem;max-width:46ch;margin-bottom:1.25rem">Masuk sesuai akun Anda untuk membuat aduan warga, memverifikasi laporan tingkat RT/RW, menerbitkan surat disposisi kelurahan, atau mengunggah bukti perbaikan di lapangan.</p>

        <div class="demo-accounts">
            <h4>Akun demo (klik untuk isi otomatis &mdash; password: <code>password123</code>)</h4>
            <div class="demo-list">
                <button type="button" class="demo-btn" data-email="admin@kcd.go.id" data-password="password123">
                    <strong>Admin Kiaracondong</strong><code>admin@kcd.go.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="rw01@kcd.go.id" data-password="password123">
                    <strong>Ketua RW 01 Babakansari</strong><code>rw01@kcd.go.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="rw02@kcd.go.id" data-password="password123">
                    <strong>Ketua RW 02 Babakansurabaya</strong><code>rw02@kcd.go.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="petugas.bina@kcd.go.id" data-password="password123">
                    <strong>Petugas Teknis DSDABM</strong><code>petugas.bina@kcd.go.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="petugas.pju@kcd.go.id" data-password="password123">
                    <strong>Petugas Teknis PJU</strong><code>petugas.pju@kcd.go.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="nanda@warga.id" data-password="password123">
                    <strong>Warga (Nanda Cahya)</strong><code>nanda@warga.id</code>
                </button>
                <button type="button" class="demo-btn" data-email="dhaffa@warga.id" data-password="password123">
                    <strong>Warga (Muhamad Dhaffa)</strong><code>dhaffa@warga.id</code>
                </button>
            </div>
        </div>
    </div>

    <div class="auth-card">
        <h2 style="font-size:1.35rem;margin-bottom:.3rem">Masuk ke <?= e(APP_NAME) ?></h2>
        <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:1.25rem">Gunakan email terdaftar Anda.</p>

        <?php if ($error): ?>
            <div class="alert alert-error mb-2"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')) ?>" class="stack">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="login-email">Email</label>
                <input type="email" id="login-email" name="email" class="form-control" required
                       value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@domain.id">
            </div>
            <div class="form-group">
                <label for="login-password">Kata sandi</label>
                <input type="password" id="login-password" name="password" class="form-control" required
                       placeholder="Masukkan kata sandi">
            </div>
            <button type="submit" class="btn btn-teal btn-block btn-lg">Masuk</button>
        </form>

        <p style="margin-top:1.25rem;text-align:center;font-size:.87rem;color:var(--text-muted)">
            Belum punya akun warga? <a href="<?= e(url('register.php')) ?>"><strong>Daftar di sini</strong></a>
        </p>
    </div>
</main>

<?php render_public_footer(); ?>
