<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_public.php';

redirect_if_authenticated();

$errors = [];
$old = ['nama' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');

        $old['nama'] = $nama;
        $old['email'] = $email;

        if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap harus diisi (3–100 karakter).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format alamat email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetchColumn()) {
                $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, "siswa")');
                $stmt->execute([$nama, $email, $hash]);

                set_flash('success', 'Registrasi berhasil. Silakan login menggunakan akun Anda.');
                redirect('auth/login.php');
            }
        }
    }
}

render_public_header('Registrasi Akun', 'register');
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-box">
            <div class="mb-4">
                <h1 class="h4 fw-semibold mb-1">Buat Akun Calon Siswa</h1>
                <p class="text-muted small mb-0">PPDB Tahun Ajaran <?= e(TAHUN_AJARAN_AKTIF) ?></p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2 px-3 small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate data-disable-on-submit>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama" value="<?= e($old['nama']) ?>" required maxlength="100">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="120">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-100">Daftar Akun</button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Sudah memiliki akun? <a href="<?= e(url('auth/login.php')) ?>" class="text-decoration-none fw-medium">Masuk di sini</a>
            </p>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
