<?php
require_once 'config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

// Handle book return
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_pinjam'])) {
    $id_pinjam = (int)$_POST['id_pinjam'];
    $id_anggota = $_SESSION['anggota']['id_anggota'];
    
    // Get peminjaman data
    $stmt = $conn->prepare("SELECT * FROM peminjaman_buku WHERE id_pinjam = ? AND id_anggota = ?");
    $stmt->bind_param("ii", $id_pinjam, $id_anggota);
    $stmt->execute();
    $peminjaman = $stmt->get_result()->fetch_assoc();
    
    if (!$peminjaman) {
        $_SESSION['flash_message'] = 'Data peminjaman tidak ditemukan!';
        $_SESSION['flash_type'] = 'error';
        redirect('anggota/peminjaman_saya.php');
    }
    
    if ($peminjaman['status'] != 'Dipinjam') {
        $_SESSION['flash_message'] = 'Buku sudah dikembalikan!';
        $_SESSION['flash_type'] = 'error';
        redirect('anggota/peminjaman_saya.php');
    }
    
    // Calculate denda if late
    $denda = 0;
    $tgl_kembali = date('Y-m-d');
    $tgl_jatuh_tempo = $peminjaman['tgl_jatuh_tempo'];
    
    if ($tgl_kembali > $tgl_jatuh_tempo) {
        $selisih = (strtotime($tgl_kembali) - strtotime($tgl_jatuh_tempo)) / (60 * 60 * 24);
        $denda = $selisih * 1000; // Rp 1000 per day
    }
    
    // Update peminjaman
    $sql = "UPDATE peminjaman_buku SET status = 'Dikembalikan', tgl_kembali = ?, denda = ? WHERE id_pinjam = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $tgl_kembali, $denda, $id_pinjam);
    
    if ($stmt->execute()) {
        // Update book stock
        $sql = "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $peminjaman['id_buku']);
        $stmt->execute();
        
        log_activity('Pengembalian Buku', "Anggota {$_SESSION['anggota']['nama']} mengembalikan buku ID: $id_pinjam");
        
        $_SESSION['flash_message'] = 'Buku berhasil dikembalikan!';
        if ($denda > 0) {
            $_SESSION['flash_message'] .= ' Denda: Rp ' . number_format($denda, 0, ',', '.');
        }
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'Gagal mengembalikan buku!';
        $_SESSION['flash_type'] = 'error';
    }
    
    redirect('anggota/peminjaman_saya.php');
} else {
    redirect('anggota/peminjaman_saya.php');
}
?>