<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout_app.php';

require_role('admin');

$errors = [];
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editData = null;

if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM jurusan WHERE id_jurusan = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editData = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'toggle_status') {
            $id = filter_input(INPUT_POST, 'id_jurusan', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare('UPDATE jurusan SET status_aktif = IF(status_aktif = 1, 0, 1) WHERE id_jurusan = ?');
                $stmt->execute([$id]);
                set_flash('success', 'Status keaktifan jurusan berhasil diperbarui.');
                redirect('admin/jurusan.php');
            }
        } elseif ($action === 'save') {
            $id = filter_input(INPUT_POST, 'id_jurusan', FILTER_VALIDATE_INT) ?: 0;
            $kode = strtoupper(trim((string)($_POST['kode_jurusan'] ?? '')));
            $nama = trim((string)($_POST['nama_jurusan'] ?? ''));
            $kuota = filter_input(INPUT_POST, 'kuota', FILTER_VALIDATE_INT);
            $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));

            if ($kode === '' || !preg_match('/^[A-Z0-9]{2,10}$/', $kode)) {
                $errors[] = 'Kode jurusan harus 2–10 karakter huruf/angka tanpa spasi.';
            }
            if ($nama === '' || mb_strlen($nama) > 100) {
                $errors[] = 'Nama jurusan wajib diisi (maksimal 100 karakter).';
            }
            if ($kuota === false || $kuota === null || $kuota < 1 || $kuota > 1000) {
                $errors[] = 'Kuota harus berupa angka antara 1 hingga 1000.';
            }
            if ($deskripsi === '') {
                $errors[] = 'Deskripsi jurusan wajib diisi.';
            }

            if (empty($errors)) {
                $dup = $pdo->prepare('SELECT id_jurusan FROM jurusan WHERE kode_jurusan = ? AND id_jurusan <> ? LIMIT 1');
                $dup->execute([$kode, $id]);
                if ($dup->fetchColumn()) {
                    $errors[] = 'Kode jurusan sudah digunakan.';
                } else {
                    if ($id > 0) {
                        $cnt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
                        $cnt->execute([$id, TAHUN_AJARAN_AKTIF]);
                        $diterima = (int)$cnt->fetchColumn();
                        if ($kuota < $diterima) {
                            $errors[] = "Kuota tidak boleh lebih kecil dari jumlah siswa yang sudah Diterima ({$diterima}).";
                        } else {
                            $upd = $pdo->prepare('UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, kuota = ?, deskripsi = ? WHERE id_jurusan = ?');
                            $upd->execute([$kode, $nama, $kuota, $deskripsi, $id]);
                            set_flash('success', 'Data jurusan berhasil diperbarui.');
                            redirect('admin/jurusan.php');
                        }
                    } else {
                        $ins = $pdo->prepare('INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, status_aktif) VALUES (?, ?, ?, ?, 1)');
                        $ins->execute([$kode, $nama, $kuota, $deskripsi]);
                        set_flash('success', 'Jurusan baru berhasil ditambahkan.');
                        redirect('admin/jurusan.php');
                    }
                }
            }
        }
    }
}

$jurusanStmt = $pdo->prepare("
    SELECT j.*,
           (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_jurusan = j.id_jurusan AND p.tahun_ajaran = ? AND p.status = 'Diterima') AS diterima
    FROM jurusan j
    ORDER BY j.status_aktif DESC, j.kode_jurusan ASC
");
$jurusanStmt->execute([TAHUN_AJARAN_AKTIF]);
$jurusanList = $jurusanStmt->fetchAll();

render_app_header('Data Jurusan', 'jurusan');
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 px-3 small mb-4">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="panel">
            <h2 class="h6 fw-semibold mb-3"><?= $editData ? 'Ubah Jurusan' : 'Tambah Jurusan' ?></h2>
            <form method="POST" data-disable-on-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id_jurusan" value="<?= (int)($editData['id_jurusan'] ?? 0) ?>">

                <div class="mb-3">
                    <label for="kode_jurusan" class="form-label">Kode Jurusan</label>
                    <input type="text" class="form-control" id="kode_jurusan" name="kode_jurusan" value="<?= e($editData['kode_jurusan'] ?? '') ?>" maxlength="10" required>
                </div>
                <div class="mb-3">
                    <label for="nama_jurusan" class="form-label">Nama Jurusan</label>
                    <input type="text" class="form-control" id="nama_jurusan" name="nama_jurusan" value="<?= e($editData['nama_jurusan'] ?? '') ?>" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label for="kuota" class="form-label">Kuota Penerimaan</label>
                    <input type="number" class="form-control" id="kuota" name="kuota" value="<?= e((string)($editData['kuota'] ?? 36)) ?>" min="1" max="1000" required>
                </div>
                <div class="mb-4">
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" required><?= e($editData['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3"><?= $editData ? 'Simpan Perubahan' : 'Tambah Jurusan' ?></button>
                    <?php if ($editData): ?>
                        <a href="<?= e(url('admin/jurusan.php')) ?>" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="panel">
            <h2 class="h6 fw-semibold mb-3">Daftar Program Keahlian</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Jurusan</th>
                            <th class="text-end">Diterima / Kuota</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jurusanList as $j): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($j['kode_jurusan']) ?></td>
                                <td>
                                    <div class="fw-medium"><?= e($j['nama_jurusan']) ?></div>
                                    <div class="small text-muted"><?= e($j['deskripsi']) ?></div>
                                </td>
                                <td class="text-end text-nowrap"><?= (int)$j['diterima'] ?> / <?= (int)$j['kuota'] ?></td>
                                <td>
                                    <span class="status-badge <?= (int)$j['status_aktif'] === 1 ? 'badge-status-accepted' : 'badge-status-neutral' ?>">
                                        <?= (int)$j['status_aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('admin/jurusan.php?edit=' . (int)$j['id_jurusan'])) ?>" class="btn btn-outline-secondary btn-sm">Ubah</a>
                                    <form method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id_jurusan" value="<?= (int)$j['id_jurusan'] ?>">
                                        <button type="submit" class="btn btn-outline-<?= (int)$j['status_aktif'] === 1 ? 'danger' : 'success' ?> btn-sm"
                                            data-confirm="<?= (int)$j['status_aktif'] === 1 ? 'Nonaktifkan jurusan ini? Jurusan tidak akan bisa dipilih untuk pendaftaran baru.' : 'Aktifkan kembali jurusan ini?' ?>">
                                            <?= (int)$j['status_aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php render_app_footer(); ?>
