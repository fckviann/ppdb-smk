<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');
$admin = current_user();

$idPendaftaran = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPendaftaran) {
    set_flash('warning', 'ID pendaftaran tidak valid.');
    redirect('admin/pendaftaran.php');
}

$detailStmt = $pdo->prepare('
    SELECT p.*, s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir, s.tanggal_lahir,
           s.alamat, s.asal_sekolah, s.no_hp, u.email,
           j.kode_jurusan, j.nama_jurusan, j.kuota
    FROM pendaftaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN users u ON u.id_user = s.id_user
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE p.id_pendaftaran = ?
    LIMIT 1
');
$detailStmt->execute([$idPendaftaran]);
$data = $detailStmt->fetch();

if (!$data) {
    set_flash('danger', 'Data pendaftaran tidak ditemukan.');
    redirect('admin/pendaftaran.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $newStatus = trim((string)($_POST['status_baru'] ?? ''));
        $catatan = trim((string)($_POST['catatan'] ?? ''));
        $allowedStatuses = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];

        if (!in_array($newStatus, $allowedStatuses, true)) {
            $error = 'Status yang dipilih tidak valid.';
        } elseif ($newStatus === 'Menunggu' && $catatan === '') {
            $error = 'Catatan wajib diisi ketika meminta perbaikan data atau berkas (status Menunggu).';
        } elseif ($newStatus === 'Ditolak' && $catatan === '') {
            $error = 'Catatan alasan penolakan wajib diisi.';
        } else {
            try {
                $pdo->beginTransaction();

                // Kunci baris pendaftaran
                $lockP = $pdo->prepare('SELECT status, id_jurusan, tahun_ajaran FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE');
                $lockP->execute([$idPendaftaran]);
                $current = $lockP->fetch();
                if (!$current) {
                    throw new RuntimeException('Data pendaftaran tidak ditemukan.');
                }

                $statusSebelumnya = $current['status'];

                // Validasi kuota jurusan dengan row locking jika mengubah status ke 'Diterima'
                if ($newStatus === 'Diterima' && $statusSebelumnya !== 'Diterima') {
                    $lockJ = $pdo->prepare('SELECT kuota FROM jurusan WHERE id_jurusan = ? FOR UPDATE');
                    $lockJ->execute([$current['id_jurusan']]);
                    $kuotaJurusan = (int)$lockJ->fetchColumn();

                    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
                    $cntStmt->execute([$current['id_jurusan'], $current['tahun_ajaran']]);
                    $totalDiterima = (int)$cntStmt->fetchColumn();

                    if ($totalDiterima >= $kuotaJurusan) {
                        throw new RuntimeException("Kuota jurusan sudah penuh ({$totalDiterima}/{$kuotaJurusan}). Tidak dapat menetapkan status Diterima.");
                    }
                }

                $upd = $pdo->prepare('UPDATE pendaftaran SET status = ? WHERE id_pendaftaran = ?');
                $upd->execute([$newStatus, $idPendaftaran]);

                $log = $pdo->prepare('
                    INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin)
                    VALUES (?, ?, ?, ?, ?)
                ');
                $log->execute([
                    $idPendaftaran,
                    $statusSebelumnya,
                    $newStatus,
                    $catatan !== '' ? $catatan : null,
                    $admin['id_user'],
                ]);

                $pdo->commit();
                set_flash('success', "Status pendaftaran berhasil diperbarui menjadi {$newStatus}.");
                redirect('admin/detail_pendaftaran.php?id=' . $idPendaftaran);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui status pendaftaran.';
            }
        }
    }
}

$berkasStmt = $pdo->prepare('SELECT * FROM berkas WHERE id_pendaftaran = ?');
$berkasStmt->execute([$idPendaftaran]);
$berkasMap = [];
foreach ($berkasStmt->fetchAll() as $b) {
    $berkasMap[$b['jenis_berkas']] = $b;
}

$riwayatStmt = $pdo->prepare('
    SELECT r.*, u.nama AS nama_admin
    FROM riwayat_status r
    JOIN users u ON u.id_user = r.id_admin
    WHERE r.id_pendaftaran = ?
    ORDER BY r.tanggal_perubahan DESC, r.id_riwayat DESC
');
$riwayatStmt->execute([$idPendaftaran]);
$riwayatList = $riwayatStmt->fetchAll();

$diterimaStmt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
$diterimaStmt->execute([$data['id_jurusan'], $data['tahun_ajaran']]);
$diterimaSaatIni = (int)$diterimaStmt->fetchColumn();

render_app_header('Detail Pendaftaran', 'pendaftaran');
?>

<div class="mb-3">
    <a href="<?= e(url('admin/pendaftaran.php')) ?>" class="small text-decoration-none">&larr; Kembali ke Data Pendaftaran</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger py-2 px-3 small mb-4"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="small text-muted">Nomor Pendaftaran</div>
                    <h2 class="h5 fw-semibold mb-0"><?= e($data['nomor_pendaftaran']) ?></h2>
                </div>
                <span class="status-badge <?= e(status_badge_class($data['status'])) ?>">
                    <?= e($data['status']) ?>
                </span>
            </div>

            <dl class="row small mb-0 border-top pt-3">
                <dt class="col-sm-4 text-muted fw-normal">Jurusan Pilihan</dt>
                <dd class="col-sm-8 fw-medium">
                    <?= e($data['kode_jurusan'] . ' — ' . $data['nama_jurusan']) ?>
                    <span class="text-muted">(Diterima: <?= $diterimaSaatIni ?>/<?= (int)$data['kuota'] ?>)</span>
                </dd>
                <dt class="col-sm-4 text-muted fw-normal">Tanggal Daftar</dt>
                <dd class="col-sm-8"><?= e(format_tanggal($data['tanggal_daftar'], true)) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">NISN</dt>
                <dd class="col-sm-8 fw-medium"><?= e($data['nisn']) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">Nama Lengkap</dt>
                <dd class="col-sm-8 fw-medium"><?= e($data['nama_lengkap']) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">Jenis Kelamin</dt>
                <dd class="col-sm-8"><?= $data['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">Tempat, Tgl Lahir</dt>
                <dd class="col-sm-8"><?= e($data['tempat_lahir']) ?>, <?= e(format_tanggal($data['tanggal_lahir'])) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">Asal Sekolah</dt>
                <dd class="col-sm-8"><?= e($data['asal_sekolah']) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">No. HP / Email</dt>
                <dd class="col-sm-8"><?= e($data['no_hp']) ?> &middot; <?= e($data['email']) ?></dd>
                <dt class="col-sm-4 text-muted fw-normal">Alamat</dt>
                <dd class="col-sm-8 mb-0"><?= nl2br(e($data['alamat'])) ?></dd>
            </dl>
        </div>

        <div class="panel">
            <h3 class="h6 fw-semibold mb-3">Dokumen Persyaratan</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Dokumen</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (REQUIRED_DOCUMENTS as $doc): ?>
                            <?php $f = $berkasMap[$doc] ?? null; ?>
                            <tr>
                                <td class="fw-medium"><?= e($doc) ?></td>
                                <td>
                                    <?php if ($f): ?>
                                        <span class="status-badge badge-status-accepted">Tersedia</span>
                                        <span class="small text-muted ms-1">(<?= e(format_bytes((int)$f['ukuran_file'])) ?>)</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-status-neutral">Belum Diunggah</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($f): ?>
                                        <a href="<?= e(url('actions/download_berkas.php?id=' . (int)$f['id_berkas'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Lihat</a>
                                        <a href="<?= e(url('actions/download_berkas.php?id=' . (int)$f['id_berkas'] . '&download=1')) ?>" class="btn btn-outline-secondary btn-sm">Unduh</a>
                                    <?php else: ?>
                                        <span class="small text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel mb-4">
            <h3 class="h6 fw-semibold mb-3">Verifikasi & Pembaruan Status</h3>
            <form method="POST" data-disable-on-submit>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="status_baru" class="form-label">Tindakan / Status Baru</label>
                    <select name="status_baru" id="status_baru" class="form-select" required>
                        <option value="Diverifikasi" <?= $data['status'] === 'Diverifikasi' ? 'selected' : '' ?>>Diverifikasi (Setujui Verifikasi)</option>
                        <option value="Menunggu" <?= $data['status'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu (Minta Perbaikan Biodata/Berkas)</option>
                        <option value="Diterima" <?= $data['status'] === 'Diterima' ? 'selected' : '' ?>>Diterima</option>
                        <option value="Ditolak" <?= $data['status'] === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="catatan" class="form-label">Catatan Panitia</label>
                    <textarea name="catatan" id="catatan" rows="4" class="form-control" placeholder="Wajib diisi jika meminta perbaikan (status Menunggu) atau menolak pendaftaran..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100">Simpan Keputusan</button>
            </form>
        </div>

        <div class="panel">
            <h3 class="h6 fw-semibold mb-3">Riwayat Perubahan Status</h3>
            <?php if (empty($riwayatList)): ?>
                <p class="small text-muted mb-0">Belum ada riwayat perubahan status.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($riwayatList as $r): ?>
                        <div class="border-bottom pb-3 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="status-badge <?= e(status_badge_class($r['status_baru'])) ?>">
                                    <?= e($r['status_sebelumnya'] ?? '-') ?> &rarr; <?= e($r['status_baru']) ?>
                                </span>
                                <span class="text-muted"><?= e(format_tanggal($r['tanggal_perubahan'], true)) ?></span>
                            </div>
                            <?php if ($r['catatan']): ?>
                                <div class="mt-1"><?= nl2br(e($r['catatan'])) ?></div>
                            <?php endif; ?>
                            <div class="text-muted mt-1">Oleh: <?= e($r['nama_admin']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php render_app_footer(); ?>
