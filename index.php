<?php
require_once 'config/config.php';
require_once 'config/constants.php';
require_once 'helpers/functions.php';
require_once 'helpers/session.php';

// Jika sudah login, redirect ke dashboard sesuai role
if (isLoggedIn()) {
    $role = getUserRole();
    
    switch ($role) {
        case ROLE_ADMIN:
            redirect('/modules/admin/index.php');
            break;
        case ROLE_DOSEN:
            redirect('/modules/dosen/index.php');
            break;
        case ROLE_MAHASISWA:
            redirect('/modules/mahasiswa/index.php');
            break;
        default:
            redirect('/modules/auth/login.php');
    }
} else {
    // Jika belum login, redirect ke halaman login
    redirect('/modules/auth/login.php');
}
?>