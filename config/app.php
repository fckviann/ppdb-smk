<?php
declare(strict_types=1);

define('APP_NAME', 'PPDB Online SMK Nusantara');
define('SCHOOL_NAME', 'SMK Nusantara');
define('BASE_URL', '/ppdb-smk');
define('TAHUN_AJARAN_AKTIF', '2026/2027');

define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB

define('ALLOWED_MIME_TYPES', [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
]);

define('REQUIRED_DOCUMENTS', [
    'Kartu Keluarga',
    'Akta Kelahiran',
    'Rapor',
    'Pas Foto',
]);

define('PPDB_SCHEDULE', [
    [
        'tahap'   => 'Pendaftaran & Unggah Berkas',
        'tanggal' => '1 Juni 2026 – 20 Juni 2026',
        'ket'     => 'Pembuatan akun, pengisian biodata, pemilihan jurusan, dan unggah dokumen persyaratan.',
    ],
    [
        'tahap'   => 'Verifikasi Administrasi',
        'tanggal' => '2 Juni 2026 – 24 Juni 2026',
        'ket'     => 'Pemeriksaan kesesuaian biodata dan berkas oleh panitia PPDB SMK Nusantara.',
    ],
    [
        'tahap'   => 'Batas Perbaikan Berkas',
        'tanggal' => '25 Juni 2026',
        'ket'     => 'Kesempatan terakhir melengkapi atau memperbaiki data sesuai catatan verifikator.',
    ],
    [
        'tahap'   => 'Penetapan Status Penerimaan',
        'tanggal' => '29 Juni 2026',
        'ket'     => 'Pembaruan status pendaftaran (Diterima/Ditolak) dapat dipantau melalui akun masing-masing.',
    ],
]);
