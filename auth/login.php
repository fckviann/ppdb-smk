<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_public.php';

redirect_if_authenticated();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id_user, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                login_user($user);
                if ($user['role'] === 'admin') {
                    redirect('admin/dashboard.php');
                }
                redirect('siswa/dashboard.php');
            } else {
                $error = 'Email atau password salah.';
            }
        }
    }
}

render_public_header('Login', 'login');
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-box">
            <div class="mb-4">
                <h1 class="h4 fw-semibold mb-1">Masuk ke Sistem PPDB</h1>
                <p class="text-muted small mb-0">Gunakan akun calon siswa atau admin sekolah.</p>
            </div>

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 px-3 small">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 px-3 small"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate data-disable-on-submit>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Belum punya akun calon siswa? <a href="<?= e(url('auth/register.php')) ?>" class="text-decoration-none fw-medium">Registrasi</a>
            </p>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
