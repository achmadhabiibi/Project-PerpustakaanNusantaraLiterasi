<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in as admin
if (!is_admin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("SELECT * FROM anggota WHERE id_anggota = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $anggota = $stmt->get_result()->fetch_assoc();
    
    if ($anggota) {
        echo json_encode(['success' => true, 'anggota' => $anggota]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Anggota tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID anggota wajib diisi']);
}
?>