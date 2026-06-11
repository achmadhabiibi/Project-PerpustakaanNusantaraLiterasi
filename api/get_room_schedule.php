<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_admin() && !is_anggota()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (isset($_GET['id'])) {
    $id_ruang = (int)$_GET['id'];
    
    // Get today's bookings for this room
    $today = date('Y-m-d');
    $sql = "SELECT br.*, a.nama as nama_anggota 
            FROM booking_ruang br 
            JOIN anggota a ON br.id_anggota = a.id_anggota 
            WHERE br.id_ruang = ? AND br.tanggal = ? AND br.status IN ('Pending', 'Disetujui') 
            ORDER BY br.jam_mulai ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $id_ruang, $today);
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['success' => true, 'bookings' => $bookings]);
} else {
    echo json_encode(['success' => false, 'message' => 'ID ruang wajib diisi']);
}
?>