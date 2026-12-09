<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout_public.php';

render_public_header('Jadwal PPDB', 'jadwal');
?>

<section class="page-section">
    <div class="container" style="max-width: 900px;">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Jadwal Pelaksanaan PPDB</h1>
            <p class="text-muted mb-0">Tahapan pendaftaran peserta didik baru SMK Nusantara TA <?= e(TAHUN_AJARAN_AKTIF) ?>.</p>
        </div>

        <div class="table-responsive border rounded">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 240px;">Tahapan</th>
                        <th style="width: 220px;">Tanggal</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (PPDB_SCHEDULE as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['tahap']) ?></td>
                            <td><?= e($row['tanggal']) ?></td>
                            <td class="text-muted"><?= e($row['ket']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
