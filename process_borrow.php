<?php
require_once 'config.php';

// Borrowing harus dilakukan oleh admin melalui panel khusus
if (!is_admin()) {
    $_SESSION['flash_message'] = 'Peminjaman buku harus melalui petugas admin.';
    $_SESSION['flash_type'] = 'error';
    redirect('katalog.php');
    exit;
}

// Admin dapat memanfaatkan endpoint ini jika dibutuhkan (misalnya dari tool internal)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id_buku']) || empty($_POST['id_anggota'])) {
    $_SESSION['flash_message'] = 'Gunakan panel admin untuk mengelola peminjaman.';
    $_SESSION['flash_type'] = 'error';
    redirect('admin/peminjaman.php');
    exit;
}

$id_buku = (int)$_POST['id_buku'];
$id_anggota = (int)$_POST['id_anggota'];
$tgl_pinjam = date('Y-m-d');
$tgl_jatuh_tempo = date('Y-m-d', strtotime('+7 days'));

$stmt = $conn->prepare("INSERT INTO peminjaman_buku (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, ?, 'Dipinjam')");
$stmt->bind_param("iiss", $id_anggota, $id_buku, $tgl_pinjam, $tgl_jatuh_tempo);

if ($stmt->execute()) {
    $_SESSION['flash_message'] = 'Peminjaman berhasil dicatat.';
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Gagal mencatat peminjaman.';
    $_SESSION['flash_type'] = 'error';
}

redirect('admin/peminjaman.php');
?>
