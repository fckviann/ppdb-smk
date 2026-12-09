<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');

$stmt = $pdo->prepare("
    SELECT p.*, s.nama_lengkap, s.nisn, j.kode_jurusan, j.nama_jurusan,
           (SELECT COUNT(*) FROM berkas b WHERE b.id_pendaftaran = p.id_pendaftaran) AS jumlah_berkas
    FROM pendaftaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE p.tahun_ajaran = ? AND p.status IN ('Menunggu', 'Diverifikasi')
    ORDER BY FIELD(p.status, 'Menunggu', 'Diverifikasi'), p.tanggal_daftar ASC
");
$stmt->execute([TAHUN_AJARAN_AKTIF]);
$queue = $stmt->fetchAll();

render_app_header('Antrean Verifikasi', 'verifikasi');
?>

<div class="panel">
    <p class="small text-muted mb-3">
        Menampilkan pendaftar berstatus <strong>Menunggu</strong> dan <strong>Diverifikasi</strong> yang memerlukan pemeriksaan atau penetapan status.
    </p>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Calon Siswa</th>
                    <th>Jurusan</th>
                    <th>Berkas</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($queue)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada antrean verifikasi saat ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($queue as $r): ?>
                        <tr>
                            <td class="fw-medium text-nowrap"><?= e($r['nomor_pendaftaran']) ?></td>
                            <td>
                                <div class="fw-medium"><?= e($r['nama_lengkap']) ?></div>
                                <div class="small text-muted">NISN: <?= e($r['nisn']) ?></div>
                            </td>
                            <td><?= e($r['kode_jurusan'] . ' — ' . $r['nama_jurusan']) ?></td>
                            <td><?= (int)$r['jumlah_berkas'] ?> / <?= count(REQUIRED_DOCUMENTS) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_badge_class($r['status'])) ?>">
                                    <?= e($r['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/detail_pendaftaran.php?id=' . (int)$r['id_pendaftaran'])) ?>" class="btn btn-primary btn-sm">Verifikasi</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
