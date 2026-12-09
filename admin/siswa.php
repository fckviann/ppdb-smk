<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');

$q = trim((string)($_GET['q'] ?? ''));
$sql = '
    SELECT s.*, u.email
    FROM siswa s
    JOIN users u ON u.id_user = s.id_user
';
$params = [];

if ($q !== '') {
    $sql .= ' WHERE s.nama_lengkap LIKE ? OR s.nisn LIKE ? OR s.asal_sekolah LIKE ? OR u.email LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY s.id_siswa DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswaList = $stmt->fetchAll();

render_app_header('Data Calon Siswa', 'siswa');
?>

<div class="panel">
    <form method="GET" class="row g-2 mb-4">
        <div class="col-sm-6 col-md-5">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, NISN, asal sekolah, atau email..." value="<?= e($q) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm px-3">Cari</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(url('admin/siswa.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>NISN</th>
                    <th>Nama Lengkap</th>
                    <th>L/P</th>
                    <th>Asal Sekolah</th>
                    <th>Kontak</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($siswaList)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada data biodata siswa.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($siswaList as $s): ?>
                        <tr>
                            <td class="fw-medium"><?= e($s['nisn']) ?></td>
                            <td>
                                <div class="fw-medium"><?= e($s['nama_lengkap']) ?></div>
                                <div class="small text-muted"><?= e($s['tempat_lahir']) ?>, <?= e(format_tanggal($s['tanggal_lahir'])) ?></div>
                            </td>
                            <td><?= e($s['jenis_kelamin']) ?></td>
                            <td><?= e($s['asal_sekolah']) ?></td>
                            <td class="small">
                                <div><?= e($s['no_hp']) ?></div>
                                <div class="text-muted"><?= e($s['email']) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
