<?php
require_once '../config.php';

header('Content-Type: application/json');

function buku_detail_column(mysqli $conn, string $column, array $alternatives = []): ?string
{
    static $cache = [];
    if (isset($cache[$column])) {
        return $cache[$column];
    }
    $candidates = array_unique(array_merge([$column], $alternatives));
    foreach ($candidates as $candidate) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $candidate)) {
            continue;
        }
        $safe = $conn->real_escape_string($candidate);
        $sql = "SHOW COLUMNS FROM buku LIKE '$safe'";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            return $cache[$column] = $candidate;
        }
    }
    return $cache[$column] = null;
}

$penulis_column = buku_detail_column($conn, 'penulis', ['pengarang']);
$cover_column = buku_detail_column($conn, 'cover', ['cover_file', 'gambar', 'foto']);
$kategori_column = buku_detail_column($conn, 'kategori', ['nama_kategori', 'kategori_buku']);
$penulis_select = $penulis_column ? "b.{$penulis_column} as penulis" : "'' as penulis";
$cover_select = $cover_column ? "b.{$cover_column} as cover" : "'' as cover";
$kategori_select = $kategori_column ? "b.{$kategori_column} as kategori" : "'' as kategori";

// Check if catatan column exists in peminjaman_buku
$catatan_column = null;
$result = $conn->query("SHOW COLUMNS FROM peminjaman_buku LIKE 'catatan'");
if ($result && $result->num_rows > 0) {
    $catatan_column = 'catatan';
}
$catatan_select = $catatan_column ? "pb.{$catatan_column} as catatan" : "NULL as catatan";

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
        $sql = "SELECT pb.*, a.nama as nama_anggota, a.email as email_anggota, b.judul, {$penulis_select}, {$cover_select}, {$kategori_select}, {$catatan_select}
                FROM peminjaman_buku pb
                JOIN buku b ON pb.id_buku = b.id_buku
                JOIN anggota a ON pb.id_anggota = a.id_anggota
                WHERE pb.id_pinjam = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
    } else {
        $sql = "SELECT pb.*, b.judul, {$penulis_select}, {$cover_select}, {$kategori_select}, {$catatan_select}
                FROM peminjaman_buku pb
                JOIN buku b ON pb.id_buku = b.id_buku
                WHERE pb.id_pinjam = ? AND pb.id_anggota = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id, $user_id);
    }
    
    $stmt->execute();
    $peminjaman = $stmt->get_result()->fetch_assoc();
    
    if ($peminjaman) {
        $peminjaman['cover_url'] = get_book_cover_url($peminjaman);
        echo json_encode(['success' => true, 'peminjaman' => $peminjaman]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data peminjaman tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID peminjaman wajib diisi']);
}
?>
