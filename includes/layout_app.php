<?php
declare(strict_types=1);

function render_app_header(string $title, string $activeNav = ''): void
{
    $user = current_user();
    $isAdmin = ($user['role'] ?? '') === 'admin';

    $navItems = $isAdmin
        ? [
            ['key' => 'dashboard',   'label' => 'Dashboard',         'href' => 'admin/dashboard.php',   'icon' => 'layout-dashboard'],
            ['key' => 'pendaftaran', 'label' => 'Data Pendaftaran',  'href' => 'admin/pendaftaran.php', 'icon' => 'file-text'],
            ['key' => 'verifikasi',  'label' => 'Antrean Verifikasi','href' => 'admin/verifikasi.php',  'icon' => 'clipboard-check'],
            ['key' => 'siswa',       'label' => 'Data Siswa',        'href' => 'admin/siswa.php',       'icon' => 'users'],
            ['key' => 'jurusan',     'label' => 'Data Jurusan',      'href' => 'admin/jurusan.php',     'icon' => 'layers'],
        ]
        : [
            ['key' => 'dashboard',   'label' => 'Dashboard',          'href' => 'siswa/dashboard.php',     'icon' => 'layout-dashboard'],
            ['key' => 'biodata',     'label' => 'Biodata',            'href' => 'siswa/biodata.php',       'icon' => 'user'],
            ['key' => 'pendaftaran', 'label' => 'Pendaftaran',        'href' => 'siswa/pendaftaran.php',   'icon' => 'file-plus'],
            ['key' => 'berkas',      'label' => 'Upload Berkas',      'href' => 'siswa/upload_berkas.php', 'icon' => 'upload'],
            ['key' => 'status',      'label' => 'Status Pendaftaran', 'href' => 'siswa/status.php',        'icon' => 'activity'],
            ['key' => 'profil',      'label' => 'Profil Akun',        'href' => 'siswa/profil.php',        'icon' => 'settings'],
        ];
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
<body class="app-body">
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-header">
            <a href="<?= e(url('index.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white fw-semibold">
                <span class="brand-mark-light"><i data-lucide="graduation-cap" class="icon-sm"></i></span>
                <span>SMK Nusantara</span>
            </a>
            <button type="button" class="btn btn-sm text-white d-lg-none" id="closeSidebar" aria-label="Tutup menu">
                <i data-lucide="x" class="icon-sm"></i>
            </button>
        </div>

        <div class="sidebar-role">
            <?= $isAdmin ? 'Panel Admin PPDB' : 'Portal Calon Siswa' ?>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e(url($item['href'])) ?>" class="sidebar-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
                    <i data-lucide="<?= e($item['icon']) ?>" class="icon-sm"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="small text-white-50 text-truncate mb-2"><?= e($user['nama']) ?></div>
            <form method="POST" action="<?= e(url('auth/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                    <i data-lucide="log-out" class="icon-xs"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="openSidebar" aria-label="Buka menu">
                    <i data-lucide="menu" class="icon-sm"></i>
                </button>
                <h1 class="h5 fw-semibold mb-0"><?= e($title) ?></h1>
            </div>
            <div class="small text-muted d-none d-sm-block">
                TA <?= e(TAHUN_AJARAN_AKTIF) ?>
            </div>
        </header>

        <div class="app-content">
            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show py-2 px-3 small mb-4" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
    <?php
}

function render_app_footer(): void
{
    ?>
        </div>
    </div>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
