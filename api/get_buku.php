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
    
    $stmt = $conn->prepare("SELECT * FROM buku WHERE id_buku = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $buku = $stmt->get_result()->fetch_assoc();
    
    if ($buku) {
        echo json_encode(['success' => true, 'buku' => $buku]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Buku tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID buku wajib diisi']);
}
?>