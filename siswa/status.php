<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$siswa = get_siswa_by_user($pdo, $user['id_user']);
$pendaftaran = $siswa ? get_pendaftaran_aktif($pdo, (int)$siswa['id_siswa']) : null;

$riwayatList = [];
if ($pendaftaran) {
    $stmt = $pdo->prepare('
        SELECT r.*, u.nama AS nama_admin
        FROM riwayat_status r
        JOIN users u ON u.id_user = r.id_admin
        WHERE r.id_pendaftaran = ?
        ORDER BY r.tanggal_perubahan DESC, r.id_riwayat DESC
    ');
    $stmt->execute([$pendaftaran['id_pendaftaran']]);
    $riwayatList = $stmt->fetchAll();
}

render_app_header('Status Pendaftaran', 'status');
?>

<?php if (!$pendaftaran): ?>
    <div class="panel" style="max-width: 720px;">
        <h2 class="h6 fw-semibold mb-2">Belum Ada Pendaftaran</h2>
        <p class="small text-muted mb-3">Status verifikasi dan riwayat perubahan akan tampil setelah Anda mengirim formulir pendaftaran.</p>
        <a href="<?= e(url('siswa/pendaftaran.php')) ?>" class="btn btn-primary btn-sm px-3">Ajukan Pendaftaran</a>
    </div>
<?php else: ?>
    <div class="panel mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <div>
                <div class="small text-muted">Nomor Pendaftaran</div>
                <h2 class="h5 fw-semibold mb-0"><?= e($pendaftaran['nomor_pendaftaran']) ?></h2>
            </div>
            <span class="status-badge <?= e(status_badge_class($pendaftaran['status'])) ?>">
                <?= e($pendaftaran['status']) ?>
            </span>
        </div>
        <div class="row g-3 small border-top pt-3">
            <div class="col-md-4">
                <div class="text-muted">Program Keahlian</div>
                <div class="fw-medium mt-1"><?= e($pendaftaran['kode_jurusan'] . ' — ' . $pendaftaran['nama_jurusan']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">Tahun Ajaran</div>
                <div class="fw-medium mt-1"><?= e($pendaftaran['tahun_ajaran']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">Tanggal Pengajuan</div>
                <div class="fw-medium mt-1"><?= e(format_tanggal($pendaftaran['tanggal_daftar'], true)) ?></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h3 class="h6 fw-semibold mb-3">Riwayat Verifikasi & Perubahan Status</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Status Sebelumnya</th>
                        <th>Status Baru</th>
                        <th>Catatan Panitia</th>
                        <th>Verifikator</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayatList)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada pembaruan status dari panitia.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatList as $r): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_tanggal($r['tanggal_perubahan'], true)) ?></td>
                                <td><?= $r['status_sebelumnya'] ? e($r['status_sebelumnya']) : '-' ?></td>
                                <td>
                                    <span class="status-badge <?= e(status_badge_class($r['status_baru'])) ?>">
                                        <?= e($r['status_baru']) ?>
                                    </span>
                                </td>
                                <td><?= $r['catatan'] ? nl2br(e($r['catatan'])) : '<span class="text-muted">-</span>' ?></td>
                                <td><?= e($r['nama_admin']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php render_app_footer(); ?>
