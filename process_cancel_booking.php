<?php
require_once 'config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

// Handle booking cancellation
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
    
    if ($booking['status'] != 'Pending') {
        $_SESSION['flash_message'] = 'Hanya booking yang masih pending dapat dibatalkan!';
        $_SESSION['flash_type'] = 'error';
        redirect('anggota/booking_saya.php');
    }
    
    // Delete booking
    $sql = "DELETE FROM booking_ruang WHERE id_booking = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_booking);
    
    if ($stmt->execute()) {
        log_activity('Batalkan Booking', "Anggota {$_SESSION['anggota']['nama']} membatalkan booking ID: $id_booking");
        
        $_SESSION['flash_message'] = 'Booking berhasil dibatalkan!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'Gagal membatalkan booking!';
        $_SESSION['flash_type'] = 'error';
    }
    
    redirect('anggota/booking_saya.php');
} else {
    redirect('anggota/booking_saya.php');
}
?>