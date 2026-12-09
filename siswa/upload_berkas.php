<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$siswa = get_siswa_by_user($pdo, $user['id_user']);
$pendaftaran = $siswa ? get_pendaftaran_aktif($pdo, (int)$siswa['id_siswa']) : null;
$canUpload = can_upload_berkas($pendaftaran);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!$pendaftaran) {
        $error = 'Anda harus mengajukan pendaftaran terlebih dahulu sebelum mengunggah berkas.';
    } elseif (!$canUpload) {
        $error = 'Pengunggahan atau penggantian berkas ditutup karena pendaftaran sudah diverifikasi.';
    } else {
        $jenis = trim((string)($_POST['jenis_berkas'] ?? ''));
        if (!in_array($jenis, REQUIRED_DOCUMENTS, true)) {
            $error = 'Jenis dokumen tidak valid.';
        } elseif (!isset($_FILES['file_berkas']) || $_FILES['file_berkas']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Silakan pilih file terlebih dahulu.';
        } elseif ($_FILES['file_berkas']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Terjadi kesalahan saat mengunggah file.';
        } elseif ((int)$_FILES['file_berkas']['size'] > MAX_UPLOAD_SIZE) {
            $error = 'Ukuran file melebihi batas maksimal 2 MB.';
        } else {
            $tmpPath = $_FILES['file_berkas']['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($tmpPath);

            if (!array_key_exists($mime, ALLOWED_MIME_TYPES)) {
                $error = 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.';
            } else {
                $ext = ALLOWED_MIME_TYPES[$mime];
                $newFileName = bin2hex(random_bytes(16)) . '.' . $ext;
                $originalName = basename((string)$_FILES['file_berkas']['name']);
                $fileSize = (int)$_FILES['file_berkas']['size'];

                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }

                $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $newFileName;
                if (!move_uploaded_file($tmpPath, $destPath)) {
                    $error = 'Gagal menyimpan file ke direktori penyimpanan.';
                } else {
                    $oldFileToDelete = null;
                    try {
                        $pdo->beginTransaction();

                        $existingStmt = $pdo->prepare('SELECT id_berkas, nama_file FROM berkas WHERE id_pendaftaran = ? AND jenis_berkas = ? FOR UPDATE');
                        $existingStmt->execute([$pendaftaran['id_pendaftaran'], $jenis]);
                        $existing = $existingStmt->fetch();

                        if ($existing) {
                            $oldFileToDelete = basename($existing['nama_file']);
                            $upd = $pdo->prepare('
                                UPDATE berkas
                                SET nama_file = ?, nama_asli = ?, mime_type = ?, ukuran_file = ?, tanggal_upload = NOW()
                                WHERE id_berkas = ?
                            ');
                            $upd->execute([$newFileName, $originalName, $mime, $fileSize, $existing['id_berkas']]);
                        } else {
                            $ins = $pdo->prepare('
                                INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file, nama_asli, mime_type, ukuran_file)
                                VALUES (?, ?, ?, ?, ?, ?)
                            ');
                            $ins->execute([$pendaftaran['id_pendaftaran'], $jenis, $newFileName, $originalName, $mime, $fileSize]);
                        }

                        $pdo->commit();

                        if ($oldFileToDelete) {
                            $oldPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $oldFileToDelete;
                            if (is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }

                        set_flash('success', "Dokumen {$jenis} berhasil diunggah.");
                        redirect('siswa/upload_berkas.php');
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        if (is_file($destPath)) {
                            @unlink($destPath);
                        }
                        $error = 'Gagal menyimpan metadata berkas ke database.';
                    }
                }
            }
        }
    }
}

$berkasMap = [];
if ($pendaftaran) {
    $stmt = $pdo->prepare('SELECT * FROM berkas WHERE id_pendaftaran = ?');
    $stmt->execute([$pendaftaran['id_pendaftaran']]);
    foreach ($stmt->fetchAll() as $b) {
        $berkasMap[$b['jenis_berkas']] = $b;
    }
}

render_app_header('Upload Berkas', 'berkas');
?>

<?php if (!$pendaftaran): ?>
    <div class="panel" style="max-width: 720px;">
        <h2 class="h6 fw-semibold mb-2">Pendaftaran Belum Diajukan</h2>
        <p class="small text-muted mb-3">Silakan ajukan pendaftaran dan pilih jurusan terlebih dahulu sebelum mengunggah dokumen persyaratan.</p>
        <a href="<?= e(url('siswa/pendaftaran.php')) ?>" class="btn btn-primary btn-sm px-3">Ke Halaman Pendaftaran</a>
    </div>
<?php else: ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 px-3 small mb-4"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$canUpload): ?>
        <div class="alert alert-warning py-2 px-3 small mb-4">
            Unggah atau penggantian berkas tidak tersedia karena status pendaftaran Anda saat ini adalah <strong><?= e($pendaftaran['status']) ?></strong>.
        </div>
    <?php endif; ?>

    <div class="panel">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="h6 fw-semibold mb-0">Dokumen Persyaratan</h2>
                <div class="small text-muted">Format: JPG, JPEG, PNG, atau PDF — Maksimal 2 MB per file.</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Jenis Dokumen</th>
                        <th>Status</th>
                        <th>File Terunggah</th>
                        <th style="width: 320px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (REQUIRED_DOCUMENTS as $doc): ?>
                        <?php $file = $berkasMap[$doc] ?? null; ?>
                        <tr>
                            <td class="fw-medium"><?= e($doc) ?></td>
                            <td>
                                <?php if ($file): ?>
                                    <span class="status-badge badge-status-accepted">Tersedia</span>
                                <?php else: ?>
                                    <span class="status-badge badge-status-neutral">Belum Ada</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if ($file): ?>
                                    <a href="<?= e(url('actions/download_berkas.php?id=' . (int)$file['id_berkas'])) ?>" target="_blank" class="text-decoration-none fw-medium">
                                        <?= e($file['nama_asli']) ?>
                                    </a>
                                    <div class="text-muted"><?= e(format_bytes((int)$file['ukuran_file'])) ?> &middot; <?= e(format_tanggal($file['tanggal_upload'], true)) ?></div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($canUpload): ?>
                                    <form method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center" data-disable-on-submit>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="jenis_berkas" value="<?= e($doc) ?>">
                                        <input type="file" name="file_berkas" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
                                        <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                            <?= $file ? 'Ganti' : 'Unggah' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-muted">Terkunci</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php render_app_footer(); ?>
