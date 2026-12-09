<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'update_name') {
            $nama = trim((string)($_POST['nama'] ?? ''));
            if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
                $errors[] = 'Nama akun harus diisi (3–100 karakter).';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET nama = ? WHERE id_user = ?');
                $stmt->execute([$nama, $user['id_user']]);
                $_SESSION['user']['nama'] = $nama;
                set_flash('success', 'Nama akun berhasil diperbarui.');
                redirect('siswa/profil.php');
            }
        } elseif ($action === 'update_password') {
            $oldPass = (string)($_POST['current_password'] ?? '');
            $newPass = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');

            $stmt = $pdo->prepare('SELECT password FROM users WHERE id_user = ? LIMIT 1');
            $stmt->execute([$user['id_user']]);
            $currentHash = (string)$stmt->fetchColumn();

            if (!password_verify($oldPass, $currentHash)) {
                $errors[] = 'Password saat ini tidak sesuai.';
            } elseif (strlen($newPass) < 8) {
                $errors[] = 'Password baru minimal 8 karakter.';
            } elseif ($newPass !== $confirm) {
                $errors[] = 'Konfirmasi password baru tidak cocok.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?');
                $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id_user']]);
                set_flash('success', 'Password berhasil diubah.');
                redirect('siswa/profil.php');
            }
        }
    }
}

render_app_header('Profil Akun', 'profil');
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3 small mb-4" style="max-width: 640px;">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4" style="max-width: 900px;">
    <div class="col-md-6">
        <div class="panel">
            <h2 class="h6 fw-semibold mb-3">Informasi Akun</h2>
            <form method="POST" data-disable-on-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_name">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="mb-4">
                    <label for="nama" class="form-label">Nama Akun</label>
                    <input type="text" class="form-control" id="nama" name="nama" value="<?= e($user['nama']) ?>" required maxlength="100">
                </div>
                <button type="submit" class="btn btn-primary btn-sm px-3">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel">
            <h2 class="h6 fw-semibold mb-3">Ubah Password</h2>
            <form method="POST" data-disable-on-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_password">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Password Saat Ini</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Password Baru</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                </div>
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm px-3">Perbarui Password</button>
            </form>
        </div>
    </div>
</div>

<?php render_app_footer(); ?>
