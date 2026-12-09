<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function format_tanggal(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $d = date('j', $ts);
    $m = $bulan[(int)date('n', $ts)];
    $y = date('Y', $ts);
    return $withTime ? "{$d} {$m} {$y}, " . date('H:i', $ts) : "{$d} {$m} {$y}";
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    return number_format($bytes / 1024, 1) . ' KB';
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Menunggu'     => 'badge-status-waiting',
        'Diverifikasi' => 'badge-status-verified',
        'Diterima'     => 'badge-status-accepted',
        'Ditolak'      => 'badge-status-rejected',
        default        => 'badge-status-neutral',
    };
}

function get_siswa_by_user(PDO $pdo, int $idUser): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM siswa WHERE id_user = ? LIMIT 1');
    $stmt->execute([$idUser]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function is_biodata_complete(?array $siswa): bool
{
    if (!$siswa) {
        return false;
    }
    $required = ['nisn', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'asal_sekolah', 'no_hp'];
    foreach ($required as $field) {
        if (!isset($siswa[$field]) || trim((string)$siswa[$field]) === '') {
            return false;
        }
    }
    return true;
}

function get_pendaftaran_aktif(PDO $pdo, int $idSiswa, string $tahunAjaran = TAHUN_AJARAN_AKTIF): ?array
{
    $stmt = $pdo->prepare('
        SELECT p.*, j.kode_jurusan, j.nama_jurusan, j.kuota
        FROM pendaftaran p
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        WHERE p.id_siswa = ? AND p.tahun_ajaran = ?
        LIMIT 1
    ');
    $stmt->execute([$idSiswa, $tahunAjaran]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_latest_riwayat(PDO $pdo, int $idPendaftaran): ?array
{
    $stmt = $pdo->prepare('
        SELECT r.*, u.nama AS nama_admin
        FROM riwayat_status r
        JOIN users u ON u.id_user = r.id_admin
        WHERE r.id_pendaftaran = ?
        ORDER BY r.tanggal_perubahan DESC, r.id_riwayat DESC
        LIMIT 1
    ');
    $stmt->execute([$idPendaftaran]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function can_edit_biodata(?array $pendaftaran, ?array $latestRiwayat): bool
{
    if (!$pendaftaran) {
        return true;
    }
    if ($pendaftaran['status'] === 'Menunggu' && $latestRiwayat && trim((string)$latestRiwayat['catatan']) !== '') {
        return true;
    }
    return false;
}

function can_upload_berkas(?array $pendaftaran): bool
{
    return $pendaftaran !== null && $pendaftaran['status'] === 'Menunggu';
}

function generate_nomor_pendaftaran(PDO $pdo, string $tahunAjaran): string
{
    $yearPrefix = substr($tahunAjaran, 0, 4);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran = ? FOR UPDATE');
    $stmt->execute([$tahunAjaran]);
    $seq = (int)$stmt->fetchColumn() + 1;

    do {
        $nomor = sprintf('PPDB-%s-%04d', $yearPrefix, $seq);
        $check = $pdo->prepare('SELECT 1 FROM pendaftaran WHERE nomor_pendaftaran = ? LIMIT 1');
        $check->execute([$nomor]);
        $exists = (bool)$check->fetchColumn();
        if ($exists) {
            $seq++;
        }
    } while ($exists);

    return $nomor;
}
