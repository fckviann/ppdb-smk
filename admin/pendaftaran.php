<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');

$statusFilter = trim((string)($_GET['status'] ?? ''));
$jurusanFilter = filter_input(INPUT_GET, 'jurusan', FILTER_VALIDATE_INT) ?: 0;
$q = trim((string)($_GET['q'] ?? ''));

$jurusanList = $pdo->query('SELECT id_jurusan, kode_jurusan, nama_jurusan FROM jurusan ORDER BY kode_jurusan ASC')->fetchAll();

$where = ['p.tahun_ajaran = ?'];
$params = [TAHUN_AJARAN_AKTIF];

if (in_array($statusFilter, ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $statusFilter;
}
if ($jurusanFilter > 0) {
    $where[] = 'p.id_jurusan = ?';
    $params[] = $jurusanFilter;
}
if ($q !== '') {
    $where[] = '(p.nomor_pendaftaran LIKE ? OR s.nama_lengkap LIKE ? OR s.nisn LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$sql = '
    SELECT p.*, s.nama_lengkap, s.nisn, j.kode_jurusan, j.nama_jurusan,
           (SELECT COUNT(*) FROM berkas b WHERE b.id_pendaftaran = p.id_pendaftaran) AS jumlah_berkas
    FROM pendaftaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY p.tanggal_daftar DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_app_header('Data Pendaftaran', 'pendaftaran');
?>

<div class="panel">
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nomor, nama, atau NISN..." value="<?= e($q) ?>">
        </div>
        <div class="col-sm-4 col-md-3">
            <select name="jurusan" class="form-select form-select-sm">
                <option value="">Semua Jurusan</option>
                <?php foreach ($jurusanList as $j): ?>
                    <option value="<?= (int)$j['id_jurusan'] ?>" <?= $jurusanFilter === (int)$j['id_jurusan'] ? 'selected' : '' ?>>
                        <?= e($j['kode_jurusan'] . ' — ' . $j['nama_jurusan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach (['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
            <a href="<?= e(url('admin/pendaftaran.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Calon Siswa</th>
                    <th>Jurusan</th>
                    <th>Berkas</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada pendaftaran sesuai kriteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="fw-medium text-nowrap"><?= e($r['nomor_pendaftaran']) ?></td>
                            <td>
                                <div class="fw-medium"><?= e($r['nama_lengkap']) ?></div>
                                <div class="small text-muted">NISN: <?= e($r['nisn']) ?></div>
                            </td>
                            <td><?= e($r['kode_jurusan']) ?></td>
                            <td><?= (int)$r['jumlah_berkas'] ?> / <?= count(REQUIRED_DOCUMENTS) ?></td>
                            <td class="text-nowrap"><?= e(format_tanggal($r['tanggal_daftar'])) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_badge_class($r['status'])) ?>">
                                    <?= e($r['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/detail_pendaftaran.php?id=' . (int)$r['id_pendaftaran'])) ?>" class="btn btn-outline-primary btn-sm">Periksa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
