<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$siswa = get_siswa_by_user($pdo, $user['id_user']);
$biodataLengkap = is_biodata_complete($siswa);
$pendaftaran = $siswa ? get_pendaftaran_aktif($pdo, (int)$siswa['id_siswa']) : null;
$latestRiwayat = $pendaftaran ? get_latest_riwayat($pdo, (int)$pendaftaran['id_pendaftaran']) : null;

$jumlahBerkas = 0;
if ($pendaftaran) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM berkas WHERE id_pendaftaran = ?');
    $stmt->execute([$pendaftaran['id_pendaftaran']]);
    $jumlahBerkas = (int)$stmt->fetchColumn();
}

render_app_header('Dashboard Siswa', 'dashboard');
?>

<div class="panel mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <div class="small text-muted mb-1">Calon Peserta Didik</div>
            <h2 class="h5 fw-semibold mb-1"><?= e($siswa['nama_lengkap'] ?? $user['nama']) ?></h2>
            <div class="small text-muted">
                <?= $pendaftaran ? 'No. Pendaftaran: <strong class="text-dark">' . e($pendaftaran['nomor_pendaftaran']) . '</strong>' : 'Belum mengajukan pendaftaran untuk TA ' . e(TAHUN_AJARAN_AKTIF) ?>
            </div>
        </div>
        <div>
            <?php if ($pendaftaran): ?>
                <span class="status-badge <?= e(status_badge_class($pendaftaran['status'])) ?>">
                    <?= e($pendaftaran['status']) ?>
                </span>
            <?php else: ?>
                <span class="status-badge badge-status-neutral">Belum Mendaftar</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($pendaftaran): ?>
        <hr class="my-3">
        <div class="row g-3 small">
            <div class="col-sm-4">
                <div class="text-muted">Jurusan Pilihan</div>
                <div class="fw-medium mt-1"><?= e($pendaftaran['kode_jurusan'] . ' — ' . $pendaftaran['nama_jurusan']) ?></div>
            </div>
            <div class="col-sm-4">
                <div class="text-muted">Tanggal Pendaftaran</div>
                <div class="fw-medium mt-1"><?= e(format_tanggal($pendaftaran['tanggal_daftar'], true)) ?></div>
            </div>
            <div class="col-sm-4">
                <div class="text-muted">Kelengkapan Berkas</div>
                <div class="fw-medium mt-1"><?= $jumlahBerkas ?> / <?= count(REQUIRED_DOCUMENTS) ?> dokumen</div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($latestRiwayat && trim((string)$latestRiwayat['catatan']) !== ''): ?>
    <div class="alert alert-info py-3 px-3 small mb-4">
        <div class="fw-semibold mb-1">Catatan Panitia PPDB (<?= e(format_tanggal($latestRiwayat['tanggal_perubahan'], true)) ?>)</div>
        <div><?= nl2br(e($latestRiwayat['catatan'])) ?></div>
    </div>
<?php endif; ?>

<?php if (!$biodataLengkap): ?>
    <div class="panel mb-4">
        <h3 class="h6 fw-semibold mb-2">Langkah Berikutnya: Lengkapi Biodata</h3>
        <p class="small text-muted mb-3">Anda perlu melengkapi biodata diri dan NISN sebelum dapat memilih jurusan dan mengirim formulir pendaftaran.</p>
        <a href="<?= e(url('siswa/biodata.php')) ?>" class="btn btn-primary btn-sm px-3">Isi Biodata</a>
    </div>
<?php elseif (!$pendaftaran): ?>
    <div class="panel mb-4">
        <h3 class="h6 fw-semibold mb-2">Langkah Berikutnya: Ajukan Pendaftaran</h3>
        <p class="small text-muted mb-3">Biodata Anda sudah lengkap. Silakan pilih program keahlian dan kirim formulir pendaftaran untuk mendapatkan nomor pendaftaran.</p>
        <a href="<?= e(url('siswa/pendaftaran.php')) ?>" class="btn btn-primary btn-sm px-3">Pilih Jurusan & Daftar</a>
    </div>
<?php elseif ($jumlahBerkas < count(REQUIRED_DOCUMENTS) && $pendaftaran['status'] === 'Menunggu'): ?>
    <div class="panel mb-4">
        <h3 class="h6 fw-semibold mb-2">Langkah Berikutnya: Lengkapi Dokumen Persyaratan</h3>
        <p class="small text-muted mb-3">Unggah seluruh dokumen persyaratan (Kartu Keluarga, Akta Kelahiran, Rapor, dan Pas Foto) agar panitia dapat memverifikasi pendaftaran Anda.</p>
        <a href="<?= e(url('siswa/upload_berkas.php')) ?>" class="btn btn-primary btn-sm px-3">Upload Berkas</a>
    </div>
<?php endif; ?>

<div class="panel">
    <h3 class="h6 fw-semibold mb-3">Jadwal PPDB TA <?= e(TAHUN_AJARAN_AKTIF) ?></h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tahapan</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (PPDB_SCHEDULE as $row): ?>
                    <tr>
                        <td class="fw-medium"><?= e($row['tahap']) ?></td>
                        <td class="text-nowrap"><?= e($row['tanggal']) ?></td>
                        <td class="text-muted"><?= e($row['ket']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_app_footer(); ?>
