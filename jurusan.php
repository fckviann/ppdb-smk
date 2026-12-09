<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout_public.php';

$stmt = $pdo->prepare("
    SELECT j.*,
           (SELECT COUNT(*) FROM pendaftaran p
            WHERE p.id_jurusan = j.id_jurusan
              AND p.tahun_ajaran = ?
              AND p.status = 'Diterima') AS jumlah_diterima
    FROM jurusan j
    WHERE j.status_aktif = 1
    ORDER BY j.kode_jurusan ASC
");
$stmt->execute([TAHUN_AJARAN_AKTIF]);
$jurusanList = $stmt->fetchAll();

render_public_header('Informasi Jurusan', 'jurusan');
?>

<section class="page-section">
    <div class="container">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Program Keahlian</h1>
            <p class="text-muted mb-0">Daftar jurusan aktif dan daya tampung Tahun Ajaran <?= e(TAHUN_AJARAN_AKTIF) ?>.</p>
        </div>

        <div class="table-responsive border rounded">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 90px;">Kode</th>
                        <th style="width: 240px;">Nama Jurusan</th>
                        <th>Deskripsi</th>
                        <th class="text-end" style="width: 120px;">Kuota</th>
                        <th class="text-end" style="width: 120px;">Sisa Kuota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jurusanList)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Tidak ada jurusan yang dibuka saat ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jurusanList as $j): ?>
                            <?php $sisa = max(0, (int)$j['kuota'] - (int)$j['jumlah_diterima']); ?>
                            <tr>
                                <td class="fw-semibold"><?= e($j['kode_jurusan']) ?></td>
                                <td class="fw-medium"><?= e($j['nama_jurusan']) ?></td>
                                <td class="text-muted"><?= e($j['deskripsi']) ?></td>
                                <td class="text-end"><?= (int)$j['kuota'] ?></td>
                                <td class="text-end fw-semibold <?= $sisa === 0 ? 'text-danger' : '' ?>">
                                    <?= $sisa === 0 ? 'Penuh' : $sisa ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
