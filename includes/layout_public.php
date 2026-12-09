<?php
declare(strict_types=1);

function render_public_header(string $title, string $activeNav = ''): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-white text-body d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark"><i data-lucide="graduation-cap" class="icon-sm"></i></span>
            <span>SMK Nusantara</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Toggle navigation">
            <i data-lucide="menu" class="icon-md"></i>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav me-auto ms-lg-4 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'jurusan' ? 'active' : '' ?>" href="<?= e(url('jurusan.php')) ?>">Jurusan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'persyaratan' ? 'active' : '' ?>" href="<?= e(url('persyaratan.php')) ?>">Persyaratan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'jadwal' ? 'active' : '' ?>" href="<?= e(url('jadwal.php')) ?>">Jadwal</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <?php if ($user): ?>
                    <a href="<?= e(url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'siswa/dashboard.php')) ?>" class="btn btn-primary btn-sm px-3">
                        Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-secondary btn-sm px-3">Masuk</a>
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary btn-sm px-3">Registrasi</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="flex-grow-1">
    <?php
}

function render_public_footer(): void
{
    ?>
</main>
<footer class="border-top py-4 mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 small text-muted">
        <div>&copy; <?= date('Y') ?> <?= e(SCHOOL_NAME) ?> — Sistem PPDB Online Tahun Ajaran <?= e(TAHUN_AJARAN_AKTIF) ?>.</div>
        <div>Jl. Pendidikan No. 10, Indonesia</div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
