<?php
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in as admin
if (!is_admin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Load room descriptions
const ROOM_DESC_FILE = __DIR__ . '/../data/room_descriptions.json';

function load_room_descriptions(): array
{
    if (!file_exists(ROOM_DESC_FILE)) {
        return [];
    }
    $json = file_get_contents(ROOM_DESC_FILE);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

$room_descriptions = load_room_descriptions();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("SELECT * FROM ruang_diskusi WHERE id_ruang = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ruang = $stmt->get_result()->fetch_assoc();
    
    if ($ruang) {
        // Add description from JSON store if available
        if (isset($room_descriptions[$id])) {
            $ruang['deskripsi_json'] = $room_descriptions[$id]['deskripsi'] ?? '';
        }
        echo json_encode(['success' => true, 'ruang' => $ruang]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ruang tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID ruang wajib diisi']);
}
?>