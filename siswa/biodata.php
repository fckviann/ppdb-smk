<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$siswa = get_siswa_by_user($pdo, $user['id_user']);
$pendaftaran = $siswa ? get_pendaftaran_aktif($pdo, (int)$siswa['id_siswa']) : null;
$latestRiwayat = $pendaftaran ? get_latest_riwayat($pdo, (int)$pendaftaran['id_pendaftaran']) : null;
$editable = can_edit_biodata($pendaftaran, $latestRiwayat);

$errors = [];
$form = [
    'nisn'          => $siswa['nisn'] ?? '',
    'nama_lengkap'  => $siswa['nama_lengkap'] ?? $user['nama'],
    'jenis_kelamin' => $siswa['jenis_kelamin'] ?? '',
    'tempat_lahir'  => $siswa['tempat_lahir'] ?? '',
    'tanggal_lahir' => $siswa['tanggal_lahir'] ?? '',
    'alamat'        => $siswa['alamat'] ?? '',
    'asal_sekolah'  => $siswa['asal_sekolah'] ?? '',
    'no_hp'         => $siswa['no_hp'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!$editable) {
        $errors[] = 'Biodata tidak dapat diubah karena pendaftaran sedang diproses atau sudah diverifikasi.';
    } else {
        foreach (array_keys($form) as $key) {
            $form[$key] = trim((string)($_POST[$key] ?? ''));
        }

        if (!preg_match('/^\d{10}$/', $form['nisn'])) {
            $errors[] = 'NISN harus terdiri dari tepat 10 digit angka.';
        }
        if ($form['nama_lengkap'] === '' || mb_strlen($form['nama_lengkap']) < 3 || mb_strlen($form['nama_lengkap']) > 100) {
            $errors[] = 'Nama lengkap harus diisi (3–100 karakter).';
        }
        if (!in_array($form['jenis_kelamin'], ['L', 'P'], true)) {
            $errors[] = 'Jenis kelamin wajib dipilih.';
        }
        if ($form['tempat_lahir'] === '' || mb_strlen($form['tempat_lahir']) > 80) {
            $errors[] = 'Tempat lahir wajib diisi (maksimal 80 karakter).';
        }
        $dob = DateTime::createFromFormat('Y-m-d', $form['tanggal_lahir']);
        if (!$dob || $dob->format('Y-m-d') !== $form['tanggal_lahir'] || $dob > new DateTime('today')) {
            $errors[] = 'Tanggal lahir tidak valid.';
        }
        if ($form['alamat'] === '' || mb_strlen($form['alamat']) < 10) {
            $errors[] = 'Alamat lengkap wajib diisi minimal 10 karakter.';
        }
        if ($form['asal_sekolah'] === '' || mb_strlen($form['asal_sekolah']) > 120) {
            $errors[] = 'Asal sekolah wajib diisi.';
        }
        if (!preg_match('/^08\d{8,13}$/', $form['no_hp'])) {
            $errors[] = 'Nomor HP harus diawali 08 dan terdiri dari 10–15 digit angka.';
        }

        if (empty($errors)) {
            $checkNisn = $pdo->prepare('SELECT id_siswa FROM siswa WHERE nisn = ? AND id_user <> ? LIMIT 1');
            $checkNisn->execute([$form['nisn'], $user['id_user']]);
            if ($checkNisn->fetchColumn()) {
                $errors[] = 'NISN tersebut sudah digunakan oleh calon siswa lain.';
            } else {
                try {
                    $pdo->beginTransaction();
                    if ($siswa) {
                        $stmt = $pdo->prepare('
                            UPDATE siswa
                            SET nisn = ?, nama_lengkap = ?, jenis_kelamin = ?, tempat_lahir = ?,
                                tanggal_lahir = ?, alamat = ?, asal_sekolah = ?, no_hp = ?
                            WHERE id_user = ?
                        ');
                        $stmt->execute([
                            $form['nisn'], $form['nama_lengkap'], $form['jenis_kelamin'],
                            $form['tempat_lahir'], $form['tanggal_lahir'], $form['alamat'],
                            $form['asal_sekolah'], $form['no_hp'], $user['id_user'],
                        ]);
                    } else {
                        $stmt = $pdo->prepare('
                            INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, asal_sekolah, no_hp)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ');
                        $stmt->execute([
                            $user['id_user'], $form['nisn'], $form['nama_lengkap'], $form['jenis_kelamin'],
                            $form['tempat_lahir'], $form['tanggal_lahir'], $form['alamat'],
                            $form['asal_sekolah'], $form['no_hp'],
                        ]);
                    }
                    $pdo->commit();
                    set_flash('success', 'Biodata berhasil disimpan.');
                    redirect('siswa/biodata.php');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = 'Gagal menyimpan biodata. Pastikan NISN belum terdaftar.';
                }
            }
        }
    }
}

render_app_header('Biodata Siswa', 'biodata');
?>

<div class="panel" style="max-width: 780px;">
    <?php if (!$editable): ?>
        <div class="alert alert-warning py-2 px-3 small mb-4">
            Biodata dikunci selama proses verifikasi atau setelah pendaftaran diverifikasi. Perubahan hanya dibuka apabila panitia memberikan catatan permintaan perbaikan.
        </div>
    <?php elseif ($pendaftaran && $latestRiwayat): ?>
        <div class="alert alert-info py-2 px-3 small mb-4">
            <strong>Permintaan Perbaikan:</strong> <?= e($latestRiwayat['catatan']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 px-3 small mb-4">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" novalidate data-disable-on-submit>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="nisn" class="form-label">NISN (10 Digit)</label>
                <input type="text" class="form-control" id="nisn" name="nisn" value="<?= e($form['nisn']) ?>" maxlength="10" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email Akun</label>
                <input type="email" class="form-control" id="email" value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="col-md-8">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($form['nama_lengkap']) ?>" maxlength="100" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-md-4">
                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required <?= $editable ? '' : 'disabled' ?>>
                    <option value="">-- Pilih --</option>
                    <option value="L" <?= $form['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $form['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= e($form['tempat_lahir']) ?>" maxlength="80" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-md-6">
                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($form['tanggal_lahir']) ?>" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-md-6">
                <label for="asal_sekolah" class="form-label">Asal Sekolah (SMP/MTs)</label>
                <input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah" value="<?= e($form['asal_sekolah']) ?>" maxlength="120" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-md-6">
                <label for="no_hp" class="form-label">Nomor HP / WhatsApp</label>
                <input type="text" class="form-control" id="no_hp" name="no_hp" value="<?= e($form['no_hp']) ?>" placeholder="08xxxxxxxxxx" maxlength="15" required <?= $editable ? '' : 'disabled' ?>>
            </div>
            <div class="col-12">
                <label for="alamat" class="form-label">Alamat Lengkap</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="3" required <?= $editable ? '' : 'disabled' ?>><?= e($form['alamat']) ?></textarea>
            </div>
        </div>

        <?php if ($editable): ?>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">Simpan Biodata</button>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php render_app_footer(); ?>
