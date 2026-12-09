<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    logout_user();
    session_start();
    set_flash('success', 'Anda telah keluar dari sistem.');
    redirect('auth/login.php');
}

redirect('index.php');
