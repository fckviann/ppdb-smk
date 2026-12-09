<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');

$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'Diverifikasi' THEN 1 ELSE 0 END) AS diverifikasi,
        SUM(CASE WHEN status = 'Diterima' THEN 1 ELSE 0 END) AS diterima,
        SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS ditolak
    FROM pendaftaran
    WHERE tahun_ajaran = ?
");
$statsStmt->execute([TAHUN_AJARAN_AKTIF]);
$stats = $statsStmt->fetch();

$kuotaStmt = $pdo->prepare("
    SELECT j.kode_jurusan, j.nama_jurusan, j.kuota, j.status_aktif,
           SUM(CASE WHEN p.id_pendaftaran IS NOT NULL THEN 1 ELSE 0 END) AS total_pendaftar,
           SUM(CASE WHEN p.status = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima
    FROM jurusan j
    LEFT JOIN pendaftaran p ON p.id_jurusan = j.id_jurusan AND p.tahun_ajaran = ?
    GROUP BY j.id_jurusan
    ORDER BY j.kode_jurusan ASC
");
$kuotaStmt->execute([TAHUN_AJARAN_AKTIF]);
$kuotaList = $kuotaStmt->fetchAll();

$recentStmt = $pdo->prepare('
    SELECT p.id_pendaftaran, p.nomor_pendaftaran, p.tanggal_daftar, p.status,
           s.nama_lengkap, s.nisn, j.kode_jurusan
    FROM pendaftaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE p.tahun_ajaran = ?
    ORDER BY p.tanggal_daftar DESC
    LIMIT 8
');
$recentStmt->execute([TAHUN_AJARAN_AKTIF]);
$recentList = $recentStmt->fetchAll();

render_app_header('Dashboard Admin', 'dashboard');
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="panel">
            <div class="small text-muted mb-1">Total Pendaftar</div>
            <div class="stat-value"><?= (int)($stats['total'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="panel">
            <div class="small text-muted mb-1">Menunggu Verifikasi</div>
            <div class="stat-value"><?= (int)($stats['menunggu'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="panel">
            <div class="small text-muted mb-1">Diverifikasi</div>
            <div class="stat-value"><?= (int)($stats['diverifikasi'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="panel">
            <div class="small text-muted mb-1">Diterima / Ditolak</div>
            <div class="stat-value"><?= (int)($stats['diterima'] ?? 0) ?> <span class="fs-6 text-muted fw-normal">/ <?= (int)($stats['ditolak'] ?? 0) ?></span></div>
        </div>
    </div>
</div>

<div class="panel mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-semibold mb-0">Ringkasan Kuota Jurusan (TA <?= e(TAHUN_AJARAN_AKTIF) ?>)</h2>
        <a href="<?= e(url('admin/jurusan.php')) ?>" class="small text-decoration-none">Kelola Jurusan</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Program Keahlian</th>
                    <th>Status</th>
                    <th class="text-end">Pendaftar</th>
                    <th class="text-end">Diterima</th>
                    <th class="text-end">Kuota</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kuotaList as $k): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($k['kode_jurusan']) ?></td>
                        <td><?= e($k['nama_jurusan']) ?></td>
                        <td>
                            <span class="status-badge <?= (int)$k['status_aktif'] === 1 ? 'badge-status-accepted' : 'badge-status-neutral' ?>">
                                <?= (int)$k['status_aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end"><?= (int)$k['total_pendaftar'] ?></td>
                        <td class="text-end fw-medium"><?= (int)$k['total_diterima'] ?></td>
                        <td class="text-end"><?= (int)$k['kuota'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-semibold mb-0">Pendaftaran Terbaru</h2>
        <a href="<?= e(url('admin/pendaftaran.php')) ?>" class="small text-decoration-none">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon Siswa</th>
                    <th>Jurusan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentList)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada data pendaftaran.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentList as $r): ?>
                        <tr>
                            <td class="fw-medium"><?= e($r['nomor_pendaftaran']) ?></td>
                            <td>
                                <div><?= e($r['nama_lengkap']) ?></div>
                                <div class="small text-muted">NISN: <?= e($r['nisn']) ?></div>
                            </td>
                            <td><?= e($r['kode_jurusan']) ?></td>
                            <td class="text-nowrap"><?= e(format_tanggal($r['tanggal_daftar'])) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_badge_class($r['status'])) ?>">
                                    <?= e($r['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/detail_pendaftaran.php?id=' . (int)$r['id_pendaftaran'])) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
