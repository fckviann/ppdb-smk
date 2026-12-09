<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout_public.php';

$jurusanList = $pdo->query('
    SELECT j.kode_jurusan, j.nama_jurusan, j.kuota, j.deskripsi
    FROM jurusan j
    WHERE j.status_aktif = 1
    ORDER BY j.kode_jurusan ASC
')->fetchAll();

render_public_header('Beranda', 'home');
?>

<section class="hero-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <p class="text-primary fw-semibold small text-uppercase mb-2">
                    Penerimaan Peserta Didik Baru — TA <?= e(TAHUN_AJARAN_AKTIF) ?>
                </p>
                <h1 class="display-6 fw-bold mb-3">PPDB Online SMK Nusantara</h1>
                <p class="text-muted mb-4" style="max-width: 600px;">
                    Portal resmi pendaftaran calon peserta didik baru SMK Nusantara. Lengkapi biodata, pilih program keahlian, unggah berkas persyaratan, dan pantau status verifikasi secara daring.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (is_logged_in()): ?>
                        <?php $u = current_user(); ?>
                        <a href="<?= e(url($u['role'] === 'admin' ? 'admin/dashboard.php' : 'siswa/dashboard.php')) ?>" class="btn btn-primary px-4">
                            Buka Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary px-4">Daftar Sekarang</a>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-secondary px-4">Masuk Akun</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <h2 class="h5 fw-semibold mb-3">Program Keahlian Tersedia</h2>
                <div class="table-responsive border rounded">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Program Keahlian</th>
                                <th class="text-end">Kuota</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($jurusanList)): ?>
                                <tr>
                                    <td colspan="3" class="text-muted text-center py-4">Belum ada jurusan aktif.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($jurusanList as $j): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($j['kode_jurusan']) ?></td>
                                        <td><?= e($j['nama_jurusan']) ?></td>
                                        <td class="text-end"><?= (int)$j['kuota'] ?> siswa</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <a href="<?= e(url('jurusan.php')) ?>" class="small fw-medium text-decoration-none">Lihat detail seluruh jurusan &rarr;</a>
                </div>
            </div>

            <div class="col-lg-5">
                <h2 class="h5 fw-semibold mb-3">Alur Pendaftaran</h2>
                <ol class="list-group list-group-numbered list-group-flush small border rounded">
                    <li class="list-group-item py-3">Buat akun calon siswa dan login ke portal.</li>
                    <li class="list-group-item py-3">Lengkapi biodata diri beserta NISN.</li>
                    <li class="list-group-item py-3">Pilih jurusan dan kirim formulir untuk mendapat nomor pendaftaran.</li>
                    <li class="list-group-item py-3">Unggah dokumen persyaratan (KK, Akta, Rapor, Pas Foto).</li>
                    <li class="list-group-item py-3">Pantau hasil verifikasi dan status penerimaan dari panitia.</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
