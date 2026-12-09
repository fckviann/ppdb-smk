<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout_public.php';

render_public_header('Persyaratan PPDB', 'persyaratan');
?>

<section class="page-section">
    <div class="container" style="max-width: 820px;">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Persyaratan Pendaftaran</h1>
            <p class="text-muted mb-0">Dokumen dan ketentuan administrasi PPDB SMK Nusantara TA <?= e(TAHUN_AJARAN_AKTIF) ?>.</p>
        </div>

        <div class="border rounded p-4 mb-4">
            <h2 class="h6 fw-semibold mb-3">Dokumen Wajib Diunggah</h2>
            <ul class="mb-0 ps-3 d-flex flex-column gap-2 small">
                <li><strong>Kartu Keluarga (KK)</strong> — hasil pindai atau foto yang terbaca jelas.</li>
                <li><strong>Akta Kelahiran</strong> — salinan resmi calon peserta didik.</li>
                <li><strong>Rapor SMP/MTs</strong> — halaman identitas dan nilai semester terakhir.</li>
                <li><strong>Pas Foto</strong> — foto formal terbaru berlatar belakang polos.</li>
            </ul>
        </div>

        <div class="border rounded p-4">
            <h2 class="h6 fw-semibold mb-3">Ketentuan Teknis Berkas & Pendaftaran</h2>
            <ul class="mb-0 ps-3 d-flex flex-column gap-2 small text-muted">
                <li>Format berkas yang diterima: <strong>JPG, JPEG, PNG, atau PDF</strong>.</li>
                <li>Ukuran maksimal setiap berkas adalah <strong>2 MB</strong>.</li>
                <li>Calon siswa wajib melengkapi biodata dan NISN yang valid sebelum mengirim formulir pendaftaran.</li>
                <li>Satu calon siswa hanya dapat mengajukan satu pendaftaran pada satu tahun ajaran.</li>
                <li>Perubahan biodata dan berkas dibatasi setelah berkas diverifikasi oleh panitia.</li>
            </ul>
        </div>
    </div>
</section>

<?php render_public_footer(); ?>
