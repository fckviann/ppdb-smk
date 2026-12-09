<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('siswa');
$user = current_user();
$siswa = get_siswa_by_user($pdo, $user['id_user']);
$biodataLengkap = is_biodata_complete($siswa);
$pendaftaran = $siswa ? get_pendaftaran_aktif($pdo, (int)$siswa['id_siswa']) : null;

$jurusanStmt = $pdo->prepare("
    SELECT j.*,
           (SELECT COUNT(*) FROM pendaftaran p
            WHERE p.id_jurusan = j.id_jurusan
              AND p.tahun_ajaran = ?
              AND p.status = 'Diterima') AS jumlah_diterima
    FROM jurusan j
    WHERE j.status_aktif = 1
    ORDER BY j.kode_jurusan ASC
");
$jurusanStmt->execute([TAHUN_AJARAN_AKTIF]);
$jurusanList = $jurusanStmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!$biodataLengkap) {
        $error = 'Lengkapi biodata terlebih dahulu sebelum mengirim pendaftaran.';
    } elseif ($pendaftaran) {
        $error = 'Anda sudah mengajukan pendaftaran untuk tahun ajaran ' . TAHUN_AJARAN_AKTIF . '.';
    } else {
        $idJurusan = filter_input(INPUT_POST, 'id_jurusan', FILTER_VALIDATE_INT);
        if (!$idJurusan) {
            $error = 'Silakan pilih program keahlian.';
        } else {
            try {
                $pdo->beginTransaction();

                // Pastikan tidak ada pendaftaran ganda
                $dup = $pdo->prepare('SELECT id_pendaftaran FROM pendaftaran WHERE id_siswa = ? AND tahun_ajaran = ? FOR UPDATE');
                $dup->execute([$siswa['id_siswa'], TAHUN_AJARAN_AKTIF]);
                if ($dup->fetchColumn()) {
                    throw new RuntimeException('Anda sudah terdaftar pada tahun ajaran ini.');
                }

                // Kunci baris jurusan & validasi status aktif serta kuota
                $jCheck = $pdo->prepare('SELECT id_jurusan, nama_jurusan, kuota, status_aktif FROM jurusan WHERE id_jurusan = ? FOR UPDATE');
                $jCheck->execute([$idJurusan]);
                $jurusan = $jCheck->fetch();

                if (!$jurusan || (int)$jurusan['status_aktif'] !== 1) {
                    throw new RuntimeException('Jurusan yang dipilih tidak tersedia atau sudah dinonaktifkan.');
                }

                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
                $cntStmt->execute([$idJurusan, TAHUN_AJARAN_AKTIF]);
                $diterima = (int)$cntStmt->fetchColumn();

                if ($diterima >= (int)$jurusan['kuota']) {
                    throw new RuntimeException('Kuota penerimaan untuk jurusan tersebut sudah penuh.');
                }

                $nomor = generate_nomor_pendaftaran($pdo, TAHUN_AJARAN_AKTIF);
                $ins = $pdo->prepare("
                    INSERT INTO pendaftaran (nomor_pendaftaran, id_siswa, id_jurusan, tahun_ajaran, status)
                    VALUES (?, ?, ?, ?, 'Menunggu')
                ");
                $ins->execute([$nomor, $siswa['id_siswa'], $idJurusan, TAHUN_AJARAN_AKTIF]);

                $pdo->commit();
                set_flash('success', 'Pendaftaran berhasil dikirim dengan nomor ' . $nomor . '. Silakan lanjutkan unggah berkas persyaratan.');
                redirect('siswa/upload_berkas.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan saat memproses pendaftaran.';
            }
        }
    }
}

render_app_header('Pendaftaran PPDB', 'pendaftaran');
?>

<div class="panel" style="max-width: 780px;">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 px-3 small mb-4"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$biodataLengkap): ?>
        <h2 class="h6 fw-semibold mb-2">Biodata Belum Lengkap</h2>
        <p class="small text-muted mb-3">Anda wajib melengkapi seluruh kolom biodata siswa sebelum dapat memilih jurusan dan mengirim formulir pendaftaran.</p>
        <a href="<?= e(url('siswa/biodata.php')) ?>" class="btn btn-primary btn-sm px-3">Lengkapi Biodata</a>
    <?php elseif ($pendaftaran): ?>
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <div class="small text-muted">Nomor Pendaftaran</div>
                <h2 class="h5 fw-semibold mb-0"><?= e($pendaftaran['nomor_pendaftaran']) ?></h2>
            </div>
            <span class="status-badge <?= e(status_badge_class($pendaftaran['status'])) ?>">
                <?= e($pendaftaran['status']) ?>
            </span>
        </div>
        <hr>
        <dl class="row small mb-4">
            <dt class="col-sm-4 text-muted fw-normal">Tahun Ajaran</dt>
            <dd class="col-sm-8 fw-medium"><?= e($pendaftaran['tahun_ajaran']) ?></dd>
            <dt class="col-sm-4 text-muted fw-normal">Jurusan Pilihan</dt>
            <dd class="col-sm-8 fw-medium"><?= e($pendaftaran['kode_jurusan'] . ' — ' . $pendaftaran['nama_jurusan']) ?></dd>
            <dt class="col-sm-4 text-muted fw-normal">Tanggal Daftar</dt>
            <dd class="col-sm-8 fw-medium"><?= e(format_tanggal($pendaftaran['tanggal_daftar'], true)) ?></dd>
        </dl>
        <div class="d-flex gap-2">
            <a href="<?= e(url('siswa/upload_berkas.php')) ?>" class="btn btn-primary btn-sm px-3">Kelola Berkas</a>
            <a href="<?= e(url('siswa/status.php')) ?>" class="btn btn-outline-secondary btn-sm px-3">Lihat Riwayat Status</a>
        </div>
    <?php else: ?>
        <h2 class="h6 fw-semibold mb-1">Formulir Pemilihan Jurusan</h2>
        <p class="small text-muted mb-4">Tahun Ajaran <?= e(TAHUN_AJARAN_AKTIF) ?> — Setiap calon siswa hanya dapat mengajukan satu pendaftaran.</p>

        <form method="POST" data-disable-on-submit>
            <?= csrf_field() ?>
            <div class="mb-4">
                <label for="id_jurusan" class="form-label">Program Keahlian Pilihan</label>
                <select class="form-select" id="id_jurusan" name="id_jurusan" required>
                    <option value="">-- Pilih Jurusan --</option>
                    <?php foreach ($jurusanList as $j): ?>
                        <?php $sisa = max(0, (int)$j['kuota'] - (int)$j['jumlah_diterima']); ?>
                        <option value="<?= (int)$j['id_jurusan'] ?>" <?= $sisa === 0 ? 'disabled' : '' ?>>
                            <?= e($j['kode_jurusan'] . ' — ' . $j['nama_jurusan']) ?>
                            (<?= $sisa === 0 ? 'Kuota Penuh' : 'Sisa kuota: ' . $sisa ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="p-3 bg-light border rounded small text-muted mb-4">
                Pastikan data biodata Anda sudah benar sebelum mengirim formulir. Setelah dikirim, biodata akan dikunci selama proses verifikasi.
            </div>

            <button type="submit" class="btn btn-primary px-4" data-confirm="Kirim formulir pendaftaran sekarang? Pilihan jurusan tidak dapat diubah sendiri setelah dikirim.">
                Kirim Pendaftaran
            </button>
        </form>
    <?php endif; ?>
</div>

<?php render_app_footer(); ?>
