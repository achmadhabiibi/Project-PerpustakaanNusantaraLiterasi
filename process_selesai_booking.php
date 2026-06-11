<?php
require_once 'config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

// Handle booking completion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_booking'])) {
    $id_booking = (int)$_POST['id_booking'];
    $id_anggota = $_SESSION['anggota']['id_anggota'];
    
    // Get booking data
    $stmt = $conn->prepare("SELECT * FROM booking_ruang WHERE id_booking = ? AND id_anggota = ?");
    $stmt->bind_param("ii", $id_booking, $id_anggota);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    
    if (!$booking) {
        $_SESSION['flash_message'] = 'Data booking tidak ditemukan!';
        $_SESSION['flash_type'] = 'error';
        redirect('anggota/booking_saya.php');
    }
    
    if ($booking['status'] != 'Disetujui') {
        $_SESSION['flash_message'] = 'Hanya booking yang disetujui dapat diselesaikan!';
        $_SESSION['flash_type'] = 'error';
        redirect('anggota/booking_saya.php');
    }
    
    // Update booking status
    $sql = "UPDATE booking_ruang SET status = 'Selesai' WHERE id_booking = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_booking);
    
    if ($stmt->execute()) {
        log_activity('Selesaikan Booking', "Anggota {$_SESSION['anggota']['nama']} menyelesaikan booking ID: $id_booking");
        
        $_SESSION['flash_message'] = 'Booking berhasil diselesaikan!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'Gagal menyelesaikan booking!';
        $_SESSION['flash_type'] = 'error';
    }
    
    redirect('anggota/booking_saya.php');
} else {
    redirect('anggota/booking_saya.php');
}
?>