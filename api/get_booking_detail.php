<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_admin() && !is_anggota()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $user_type = is_admin() ? 'admin' : 'anggota';
    $user_id = is_admin() ? null : $_SESSION['anggota']['id_anggota'];
    
    // Build query based on user type
    if ($user_type == 'admin') {
        $sql = "SELECT br.*, a.nama as nama_anggota, a.email as email_anggota, rd.nama_ruang, rd.kapasitas 
                FROM booking_ruang br 
                JOIN anggota a ON br.id_anggota = a.id_anggota 
                JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
                WHERE br.id_booking = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
    } else {
        $sql = "SELECT br.*, rd.nama_ruang, rd.kapasitas 
                FROM booking_ruang br 
                JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
                WHERE br.id_booking = ? AND br.id_anggota = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id, $user_id);
    }
    
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    
    if ($booking) {
        echo json_encode(['success' => true, 'booking' => $booking]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data booking tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID booking wajib diisi']);
}
?>