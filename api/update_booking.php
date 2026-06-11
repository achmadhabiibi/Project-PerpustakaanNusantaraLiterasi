<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in as admin
if (!is_admin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $status = clean_input($_POST['status']);
    $reason = isset($_POST['reason']) ? clean_input($_POST['reason']) : '';
    
    $errors = [];
    
    if (empty($id)) {
        $errors[] = 'ID booking wajib diisi';
    }
    
    if (empty($status)) {
        $errors[] = 'Status wajib diisi';
    }
    
    if (!in_array($status, ['Disetujui', 'Ditolak'])) {
        $errors[] = 'Status tidak valid';
    }
    
    if ($status == 'Ditolak' && empty($reason)) {
        $errors[] = 'Alasan penolakan wajib diisi';
    }
    
    if (empty($errors)) {
        // Get booking data for logging
        $stmt = $conn->prepare("SELECT * FROM booking_ruang WHERE id_booking = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        
        if ($booking) {
            // Update booking status
            if ($status == 'Ditolak') {
                $sql = "UPDATE booking_ruang SET status = ?, alasan_penolakan = ? WHERE id_booking = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $status, $reason, $id);
                
                $action = 'Tolak Booking';
                $detail = "Admin menolak booking ruang: {$booking['nama_ruang']}. Alasan: $reason";
            } else {
                $sql = "UPDATE booking_ruang SET status = ? WHERE id_booking = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $status, $id);
                
                $action = 'Setujui Booking';
                $detail = "Admin menyetujui booking ruang: {$booking['nama_ruang']}";
            }
            
            if ($stmt->execute()) {
                log_activity($action, $detail);
                echo json_encode(['success' => true, 'message' => 'Status booking berhasil diperbarui']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status booking']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Data booking tidak ditemukan']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => implode('<br>', $errors)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>