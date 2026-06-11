<?php
require_once 'config.php';

// Log activity before destroying session
if (is_admin()) {
    log_activity('Logout', "Admin {$_SESSION['admin']['nama']} logout dari sistem");
    unset($_SESSION['admin']);
} elseif (is_anggota()) {
    log_activity('Logout', "Anggota {$_SESSION['anggota']['nama']} logout dari sistem");
    unset($_SESSION['anggota']);
}

// Destroy session
session_destroy();

// Set flash message
session_start();
$_SESSION['flash_message'] = 'Anda telah berhasil logout';
$_SESSION['flash_type'] = 'success';

// Redirect to home page
redirect('index.php');
?>