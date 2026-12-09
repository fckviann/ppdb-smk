<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$idBerkas = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idBerkas) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$stmt = $pdo->prepare('
    SELECT b.*, s.id_user
    FROM berkas b
    JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
    JOIN siswa s ON s.id_siswa = p.id_siswa
    WHERE b.id_berkas = ?
    LIMIT 1
');
$stmt->execute([$idBerkas]);
$berkas = $stmt->fetch();

if (!$berkas) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

$user = current_user();
$isOwner = ($user['role'] === 'siswa' && (int)$berkas['id_user'] === (int)$user['id_user']);
$isAdmin = ($user['role'] === 'admin');

if (!$isOwner && !$isAdmin) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$safeFileName = basename($berkas['nama_file']);
$filePath = realpath(UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFileName);
$uploadRoot = realpath(UPLOAD_DIR);

if (!$filePath || !$uploadRoot || !str_starts_with($filePath, $uploadRoot) || !is_file($filePath)) {
    http_response_code(404);
    exit('File fisik tidak ditemukan di server.');
}

$mode = (isset($_GET['download']) && $_GET['download'] === '1') ? 'attachment' : 'inline';
$downloadName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $berkas['nama_asli']);

header('Content-Type: ' . $berkas['mime_type']);
header('Content-Length: ' . (string)filesize($filePath));
header('Content-Disposition: ' . $mode . '; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');

readfile($filePath);
exit;
