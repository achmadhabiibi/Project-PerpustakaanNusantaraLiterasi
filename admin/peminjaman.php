<?php
require_once '../config.php';

function table_has_column(mysqli $conn, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return $cache[$key] = false;
    }
    
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '{$column}'");
        $cache[$key] = $result && $result->num_rows > 0;
    } catch (mysqli_sql_exception $e) {
        error_log("Schema check failed for {$table}.{$column}: " . $e->getMessage());
        $cache[$key] = false;
    }
    
    return $cache[$key];
}

$book_penulis_column = table_has_column($conn, 'buku', 'pengarang') ? 'pengarang' : 'penulis';
$book_cover_column = table_has_column($conn, 'buku', 'cover_file') ? 'cover_file' : 'cover';
$book_stock_column = table_has_column($conn, 'buku', 'stok') ? 'stok'
    : (table_has_column($conn, 'buku', 'jumlah_eksemplar') ? 'jumlah_eksemplar' : 'stok');
$book_cover_base_url = ($book_cover_column === 'cover_file')
    ? BASE_URL . 'uploads/cover_buku/'
    : BASE_URL . 'assets/images/';
$book_cover_default = $book_cover_base_url . 'default-book.png';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Kelola Peminjaman';

// Handle return book action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'kembalikan') {
    $id_pinjam = (int)$_POST['id_pinjam'];
    
    // Get peminjaman data
    $stmt = $conn->prepare("SELECT * FROM peminjaman_buku WHERE id_pinjam = ?");
    $stmt->bind_param("i", $id_pinjam);
    $stmt->execute();
    $peminjaman = $stmt->get_result()->fetch_assoc();
    
    if ($peminjaman) {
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
            $sql = "UPDATE buku SET {$book_stock_column} = {$book_stock_column} + 1 WHERE id_buku = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $peminjaman['id_buku']);
            $stmt->execute();
            
            log_activity('Pengembalian Buku', "Admin mengembalikan buku ID: $id_pinjam");
            $_SESSION['flash_message'] = 'Buku berhasil dikembalikan!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'Gagal mengembalikan buku!';
            $_SESSION['flash_type'] = 'error';
        }
    }
    
    redirect('admin/peminjaman.php');
}

// Handle add new borrowing action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $id_anggota = (int)$_POST['id_anggota'];
    $id_buku = (int)$_POST['id_buku'];
    $tgl_pinjam = clean_input($_POST['tgl_pinjam']);
    $tgl_jatuh_tempo = clean_input($_POST['tgl_jatuh_tempo']);
    $catatan = clean_input($_POST['catatan'] ?? '');
    
    $errors = [];
    
    if (empty($id_anggota)) $errors[] = 'Anggota wajib dipilih';
    if (empty($id_buku)) $errors[] = 'Buku wajib dipilih';
    if (empty($tgl_pinjam)) $errors[] = 'Tanggal pinjam wajib diisi';
    if (empty($tgl_jatuh_tempo)) $errors[] = 'Tanggal jatuh tempo wajib diisi';
    
    // Check if book is available
    $stmt = $conn->prepare("SELECT {$book_stock_column} FROM buku WHERE id_buku = ?");
    $stmt->bind_param("i", $id_buku);
    $stmt->execute();
    $book_stock = $stmt->get_result()->fetch_assoc()[$book_stock_column];
    
    if ($book_stock <= 0) {
        $errors[] = 'Buku tidak tersedia (stok habis)';
    }
    
    // Check if member has active loans
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dipinjam'");
    $stmt->bind_param("i", $id_anggota);
    $stmt->execute();
    $active_loans = $stmt->get_result()->fetch_assoc()['total'];
    
    if ($active_loans > 0) {
        $errors[] = 'Anggota memiliki peminjaman aktif, tidak dapat meminjam buku baru';
    }
    
    if (empty($errors)) {
        // Check if catatan column exists
        $catatan_column = table_has_column($conn, 'peminjaman_buku', 'catatan') ? 'catatan' : null;
        
        // Add new borrowing
        if ($catatan_column) {
            $sql = "INSERT INTO peminjaman_buku (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status, catatan) VALUES (?, ?, ?, ?, 'Dipinjam', ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisss", $id_anggota, $id_buku, $tgl_pinjam, $tgl_jatuh_tempo, $catatan);
        } else {
            $sql = "INSERT INTO peminjaman_buku (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, ?, 'Dipinjam')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiss", $id_anggota, $id_buku, $tgl_pinjam, $tgl_jatuh_tempo);
        }
        
        if ($stmt->execute()) {
            // Update book stock
            $sql = "UPDATE buku SET {$book_stock_column} = {$book_stock_column} - 1 WHERE id_buku = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_buku);
            $stmt->execute();
            
            log_activity('Tambah Peminjaman', "Admin menambah peminjaman: Anggota ID $id_anggota, Buku ID $id_buku" . ($catatan ? " (Catatan: $catatan)" : ""));
            $_SESSION['flash_message'] = 'Peminjaman berhasil ditambahkan!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'Gagal menambah peminjaman!';
            $_SESSION['flash_type'] = 'error';
        }
    } else {
        $_SESSION['flash_message'] = implode('<br>', $errors);
        $_SESSION['flash_type'] = 'error';
    }
    
    redirect('admin/peminjaman.php');
}

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "1=1";
$params = [];
$types = '';

if ($search) {
    $where_clause .= " AND (b.judul LIKE ? OR a.nama LIKE ? OR a.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($status) {
    $where_clause .= " AND pb.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Get total peminjaman
$count_sql = "SELECT COUNT(*) as total FROM peminjaman_buku pb 
               JOIN buku b ON pb.id_buku = b.id_buku 
               JOIN anggota a ON pb.id_anggota = a.id_anggota 
               WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_params = $params;
    stmt_bind_params($stmt, $types, $count_params);
}
$stmt->execute();
$total_peminjaman = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_peminjaman / $limit);

// Get peminjaman with pagination
$sql = "SELECT pb.*, a.nama as nama_anggota, a.email as email_anggota, b.judul, 
               b.{$book_penulis_column} as penulis, b.{$book_cover_column} as cover 
        FROM peminjaman_buku pb 
        JOIN buku b ON pb.id_buku = b.id_buku 
        JOIN anggota a ON pb.id_anggota = a.id_anggota 
        WHERE $where_clause 
        ORDER BY pb.id_pinjam ASC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bind_types = $types . 'ii';
$bind_values = array_merge($params, [$limit, $offset]);
$stmt_params = $bind_values;
stmt_bind_params($stmt, $bind_types, $stmt_params);
$stmt->execute();
$peminjaman_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_dipinjam = 0;
$total_dikembalikan = 0;
$total_denda = 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE status = 'Dipinjam'");
$stmt->execute();
$total_dipinjam = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE status = 'Dikembalikan'");
$stmt->execute();
$total_dikembalikan = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT SUM(denda) as total FROM peminjaman_buku WHERE status = 'Dikembalikan'");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total_denda = $result['total'] ?: 0;
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Peminjaman</h1>
                <p class="text-yellow-100">Pantau dan kelola semua peminjaman buku</p>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon primary">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_peminjaman; ?>">0</h3>
                    <p>Total Peminjaman</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon warning">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_dipinjam; ?>">0</h3>
                    <p>Sedang Dipinjam</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_dikembalikan; ?>">0</h3>
                    <p>Dikembalikan</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon danger">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></h3>
                    <p>Total Denda</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Peminjaman Section -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6" data-aos="fade-up">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800">
                    <i class="fas fa-plus-circle text-blue-600 mr-2"></i>Tambah Peminjaman Baru
                </h2>
                <button onclick="toggleAddForm()" class="btn btn-primary btn-sm" id="toggleFormBtn">
                    <i class="fas fa-chevron-down mr-2"></i>Tampilkan Form
                </button>
            </div>
            
            <form id="addPeminjamanForm" method="POST" class="hidden">
                <input type="hidden" name="action" value="tambah">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label">Pilih Anggota</label>
                        <select name="id_anggota" id="anggotaSelect" class="form-control" required>
                            <option value="">-- Pilih Anggota --</option>
                            <?php
                            $anggota_query = "SELECT id_anggota, nama, email FROM anggota ORDER BY nama ASC";
                            $anggota_result = $conn->query($anggota_query);
                            if ($anggota_result && $anggota_result->num_rows > 0) {
                                while ($anggota = $anggota_result->fetch_assoc()) {
                                    echo '<option value="' . $anggota['id_anggota'] . '">' . htmlspecialchars($anggota['nama']) . ' - ' . htmlspecialchars($anggota['email']) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="form-label">Pilih Buku</label>
                        <select name="id_buku" id="bukuSelect" class="form-control" required>
                            <option value="">-- Pilih Buku --</option>
                            <?php
                            $buku_query = "SELECT id_buku, judul, {$book_penulis_column} as penulis FROM buku WHERE {$book_stock_column} > 0 ORDER BY judul ASC";
                            $buku_result = $conn->query($buku_query);
                            if ($buku_result && $buku_result->num_rows > 0) {
                                while ($buku = $buku_result->fetch_assoc()) {
                                    echo '<option value="' . $buku['id_buku'] . '">' . htmlspecialchars($buku['judul']) . ' - ' . htmlspecialchars($buku['penulis']) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                
                <div class="mb-4">
                    <label class="form-label">Tanggal Pinjam</label>
                    <input type="date" name="tgl_pinjam" id="tglPinjam" class="form-control" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Tanggal Jatuh Tempo</label>
                    <input type="date" name="tgl_jatuh_tempo" id="tglJatuhTempo" class="form-control" required>
                </div>
                
                <div class="mb-4 md:col-span-2">
                    <label class="form-label">Catatan Peminjaman</label>
                    <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Masukkan catatan atau keterangan tambahan untuk peminjaman ini..."></textarea>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="resetForm()" class="btn btn-outline">
                    <i class="fas fa-redo mr-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save mr-2"></i>Simpan Peminjaman
                </button>
            </div>
        </form>
    </div>
</div>
</section>

<!-- Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" placeholder="Cari judul, nama, atau email..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="form-control pl-10">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="Dipinjam" <?php echo $status === 'Dipinjam' ? 'selected' : ''; ?>>
                        Dipinjam
                    </option>
                    <option value="Dikembalikan" <?php echo $status === 'Dikembalikan' ? 'selected' : ''; ?>>
                        Dikembalikan
                    </option>
                </select>
            </div>
            
            <div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Cari
                </button>
                <a href="peminjaman.php" class="btn btn-outline ml-2">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
        
        <div class="mt-4 text-gray-600">
            Menampilkan <?php echo count($peminjaman_list); ?> dari <?php echo $total_peminjaman; ?> peminjaman
        </div>
    </div>
</section>

<!-- Peminjaman Table -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($peminjaman_list)): ?>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Buku</th>
                            <th>Anggota</th>
                            <th>Tanggal Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($peminjaman_list as $index => $pinjam): ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td><?php echo (int)$pinjam['id_pinjam']; ?></td>
                                <td>
                                    <div class="flex items-center space-x-3">
                                        <?php
                                        $cover_file = $pinjam['cover'] ?: 'default-book.png';
                                        $cover_url = $book_cover_base_url . htmlspecialchars($cover_file);
                                        ?>
                                        <img src="<?php echo $cover_url; ?>" 
                                             alt="<?php echo htmlspecialchars($pinjam['judul']); ?>" 
                                             class="w-10 h-14 object-cover rounded">
                                        <div>
                                            <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($pinjam['judul']); ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($pinjam['penulis']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <h4 class="font-medium"><?php echo htmlspecialchars($pinjam['nama_anggota']); ?></h4>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($pinjam['email_anggota']); ?></p>
                                    </div>
                                </td>
                                <td><?php echo format_date($pinjam['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="<?php echo (date('Y-m-d') > $pinjam['tgl_jatuh_tempo'] && $pinjam['status'] == 'Dipinjam') ? 'text-red-600 font-semibold' : ''; ?>">
                                        <?php echo format_date($pinjam['tgl_jatuh_tempo']); ?>
                                    </span>
                                    <?php if (date('Y-m-d') > $pinjam['tgl_jatuh_tempo'] && $pinjam['status'] == 'Dipinjam'): ?>
                                        <br><span class="text-xs text-red-600">Terlambat!</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['tgl_kembali']): ?>
                                        <?php echo format_date($pinjam['tgl_kembali']); ?>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['status'] == 'Dipinjam'): ?>
                                        <span class="status-badge status-badge--pending">Dipinjam</span>
                                    <?php else: ?>
                                        <span class="status-badge status-badge--approved">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($pinjam['catatan'])): ?>
                                        <span class="text-sm text-gray-600" title="<?php echo htmlspecialchars($pinjam['catatan']); ?>">
                                            <?php echo strlen($pinjam['catatan']) > 30 ? substr(htmlspecialchars($pinjam['catatan']), 0, 30) . '...' : htmlspecialchars($pinjam['catatan']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['denda'] > 0): ?>
                                        <span class="text-red-600 font-semibold">Rp <?php echo number_format($pinjam['denda'], 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex space-x-2">
                                        <button onclick="showDetail(<?php echo $pinjam['id_pinjam']; ?>)" 
                                                class="btn btn-outline btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($pinjam['status'] == 'Dipinjam'): ?>
                                            <button onclick="confirmKembalikan(<?php echo $pinjam['id_pinjam']; ?>, '<?php echo htmlspecialchars($pinjam['judul']); ?>')" 
                                                    class="btn btn-success btn-sm" title="Kembalikan">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-exchange-alt text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Peminjaman</h3>
                <p class="text-gray-500">
                    Belum ada data peminjaman buku.
                </p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <section class="py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-center">
                <nav class="flex space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                           class="btn btn-outline btn-sm">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="btn btn-primary btn-sm"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="btn btn-outline btn-sm"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                           class="btn btn-outline btn-sm">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Detail Peminjaman</h3>
            <button onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="detailContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Kembalikan Modal -->
<div id="kembalikanModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Konfirmasi Pengembalian</h3>
            <button onclick="closeKembalikanModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="kembalikanForm" method="POST">
            <input type="hidden" name="action" value="kembalikan">
            <input type="hidden" name="id_pinjam" id="kembalikanId">
            
            <div class="mb-4">
                <p class="text-gray-600">Apakah Anda yakin ingin mengembalikan buku ini?</p>
                <p class="text-sm text-gray-500 mt-2">Denda akan dihitung otomatis jika terlambat.</p>
            </div>
            
            <div class="flex space-x-3">
                <button type="submit" class="btn btn-success flex-1">
                    <i class="fas fa-check mr-2"></i>Ya, Kembalikan
                </button>
                <button type="button" onclick="closeKembalikanModal()" class="btn btn-outline flex-1">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
const bookCoverBaseUrl = '<?php echo $book_cover_base_url; ?>';
const bookCoverDefault = '<?php echo $book_cover_default; ?>';
function showDetail(id) {
    const detailContent = document.getElementById('detailContent');
    detailContent.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl"></i></div>';
    
    fetch('<?php echo BASE_URL; ?>api/get_peminjaman_detail.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const pinjam = data.peminjaman;
                const coverUrl = pinjam.cover_url || (pinjam.cover ? (bookCoverBaseUrl + pinjam.cover) : bookCoverDefault);
                let html = '<div class="space-y-4">';
                
                html += '<div class="flex items-center space-x-4">';
                html += '<img src="' + coverUrl + '" alt="' + pinjam.judul + '" class="w-20 h-28 object-cover rounded">';
                html += '<div>';
                html += '<h4 class="font-semibold text-lg">' + pinjam.judul + '</h4>';
                html += '<p class="text-gray-600">Penulis: ' + (pinjam.penulis || '-') + '</p>';
                html += '<p class="text-sm text-blue-600">Kategori: ' + (pinjam.kategori || '-') + '</p>';
                html += '</div>';
                html += '</div>';
                
                html += '<div class="grid grid-cols-2 gap-4">';
                html += '<div><strong>Peminjam:</strong><br>' + pinjam.nama_anggota + '<br>' + pinjam.email_anggota + '</div>';
                html += '<div><strong>Status:</strong><br>' + renderStatusBadge(pinjam.status) + '</div>';
                html += '<div><strong>Tanggal Pinjam:</strong><br>' + formatDate(pinjam.tgl_pinjam) + '</div>';
                html += '<div><strong>Jatuh Tempo:</strong><br>' + formatDate(pinjam.tgl_jatuh_tempo) + '</div>';
                html += '<div><strong>Tanggal Kembali:</strong><br>' + (pinjam.tgl_kembali ? formatDate(pinjam.tgl_kembali) : '-') + '</div>';
                html += '<div><strong>Denda:</strong><br>' + (pinjam.denda > 0 ? 'Rp ' + formatNumber(pinjam.denda) : '-') + '</div>';
                html += '</div>';
                
                if (pinjam.catatan) {
                    html += '<div class="mt-4 p-3 bg-gray-50 rounded">';
                    html += '<h5 class="font-semibold mb-2"><i class="fas fa-sticky-note text-yellow-500 mr-2"></i>Catatan:</h5>';
                    html += '<p class="text-gray-700">' + pinjam.catatan + '</p>';
                    html += '</div>';
                }
                
                html += '</div>';
                detailContent.innerHTML = html;
            } else {
                detailContent.innerHTML = '<p class="text-red-500 text-center">Gagal memuat detail.</p>';
            }
        })
        .catch(error => {
            detailContent.innerHTML = '<p class="text-red-500 text-center">Terjadi kesalahan.</p>';
        });
    
    document.getElementById('detailModal').classList.remove('hidden');
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.add('hidden');
}

function confirmKembalikan(id, judul) {
    document.getElementById('kembalikanId').value = id;
    document.getElementById('kembalikanModal').classList.remove('hidden');
}

function closeKembalikanModal() {
    document.getElementById('kembalikanModal').classList.add('hidden');
}

function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function renderStatusBadge(status) {
    const raw = (status || '').toString().trim();
    const normalized = raw.toUpperCase();
    let label = raw || 'Status';
    let modifier = 'done';

    if (normalized === 'DISETUJUI' || normalized === 'DIKEMBALIKAN') {
        label = normalized === 'DISETUJUI' ? 'DISETUJUI' : 'Dikembalikan';
        modifier = 'approved';
    } else if (normalized === 'DITOLAK') {
        label = 'DITOLAK';
        modifier = 'rejected';
    } else if (normalized === 'PENDING' || normalized === 'DIPINJAM') {
        label = normalized === 'PENDING' ? 'Pending' : 'Dipinjam';
        modifier = 'pending';
    } else if (normalized === 'SELESAI') {
        label = 'SELESAI';
        modifier = 'done';
    } else if (label) {
        label = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
    }

    return '<span class="status-badge status-badge--' + modifier + '">' + label + '</span>';
}

// Close modals when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDetailModal();
    }
});

document.getElementById('kembalikanModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeKembalikanModal();
    }
});

// Toggle Add Form
function toggleAddForm() {
    const form = document.getElementById('addPeminjamanForm');
    const btn = document.getElementById('toggleFormBtn');
    
    if (form.classList.contains('hidden')) {
        form.classList.remove('hidden');
        btn.innerHTML = '<i class="fas fa-chevron-up mr-2"></i>Sembunyikan Form';
        
        // Set default dates
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('tglPinjam').value = today;
        document.getElementById('tglJatuhTempo').value = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
    } else {
        form.classList.add('hidden');
        btn.innerHTML = '<i class="fas fa-chevron-down mr-2"></i>Tampilkan Form';
    }
}

// Reset Form
function resetForm() {
    document.getElementById('addPeminjamanForm').reset();
    
    // Reset dates to default
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('tglPinjam').value = today;
    document.getElementById('tglJatuhTempo').value = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
}

// Auto-set jatuh tempo when tgl_pinjam changes
document.getElementById('tglPinjam').addEventListener('change', function() {
    const pinjamDate = new Date(this.value);
    const jatuhTempoDate = new Date(pinjamDate.getTime() + 7 * 24 * 60 * 60 * 1000);
    document.getElementById('tglJatuhTempo').value = jatuhTempoDate.toISOString().split('T')[0];
});

// Validate dates
document.getElementById('addPeminjamanForm').addEventListener('submit', function(e) {
    const tglPinjam = document.getElementById('tglPinjam').value;
    const tglJatuhTempo = document.getElementById('tglJatuhTempo').value;
    
    if (tglPinjam && tglJatuhTempo && tglJatuhTempo <= tglPinjam) {
        e.preventDefault();
        alert('Tanggal jatuh tempo harus lebih dari tanggal pinjam!');
        return false;
    }
});
</script>
