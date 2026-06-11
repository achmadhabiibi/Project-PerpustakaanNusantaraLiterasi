<?php
require_once '../config.php';

$penulis_column = buku_column_optional($conn, 'pengarang', ['penulis']) ?? 'penulis';
$stok_column = buku_column_optional($conn, 'jumlah_eksemplar', ['jumlah', 'stok']) ?? 'stok';
$cover_column = buku_column_optional($conn, 'cover_file', ['cover', 'cover_path', 'foto', 'gambar']) ?? 'cover';
$created_column = buku_column_optional($conn, 'created_at', ['tanggal_dibuat', 'dibuat_pada', 'id_buku']) ?? 'id_buku';
$kategori_column = buku_column_optional($conn, 'id_kategori', ['kategori', 'kategori_buku', 'kategori_id']);
$kategori_is_fk = $kategori_column ? (bool)preg_match('/(^id_|_id$|id_kategori$)/i', $kategori_column) : false;
$penerbit_column = buku_column_optional($conn, 'penerbit', ['penerbit_buku', 'publisher', 'nama_penerbit']);
$tahun_column = buku_column_optional($conn, 'tahun', ['tahun_terbit', 'tahun_penerbitan', 'tahun_rilis']);
$isbn_column = buku_column_optional($conn, 'isbn', ['kode_isbn', 'nomor_isbn']);
$kategori_reference_ready = $kategori_is_fk
    && db_column_exists($conn, 'kategori_buku', 'id_kategori')
    && db_column_exists($conn, 'kategori_buku', 'nama_kategori');
$default_cover_relative = file_exists(__DIR__ . '/../uploads/cover_buku/default-book.png')
    ? 'uploads/cover_buku/default-book.png'
    : 'assets/images/default-book.png';
$default_cover_url = BASE_URL . $default_cover_relative;

if (!function_exists('buku_fetch_category_id')) {
    function buku_fetch_category_id(mysqli $conn, string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        try {
            $stmt = $conn->prepare("SELECT id_kategori FROM kategori_buku WHERE nama_kategori = ? LIMIT 1");
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return $row ? (int)$row['id_kategori'] : null;
        } catch (mysqli_sql_exception $e) {
            error_log('Kategori lookup failed: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('buku_create_category_id')) {
    function buku_create_category_id(mysqli $conn, string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        try {
            $stmt = $conn->prepare("INSERT INTO kategori_buku (nama_kategori) VALUES (?)");
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $insert_id = (int)$conn->insert_id;
                $stmt->close();
                return $insert_id;
            }
            $stmt->close();
            return null;
        } catch (mysqli_sql_exception $e) {
            error_log('Kategori insert failed: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('buku_prepare_category_binding')) {
    function buku_prepare_category_binding(mysqli $conn, ?string $kategori_column, bool $kategori_is_fk, string $kategori_input): array
    {
        global $kategori_reference_ready;
        $result = ['type' => null, 'value' => null, 'error' => null];
        if (!$kategori_column) {
            return $result;
        }

        $kategori_input = trim($kategori_input);
        if (!$kategori_is_fk) {
            $result['type'] = 's';
            $result['value'] = $kategori_input;
            return $result;
        }

        if (!$kategori_reference_ready) {
            $result['error'] = 'Referensi kategori tidak tersedia';
            return $result;
        }

        if ($kategori_input === '') {
            $result['error'] = 'Kategori wajib diisi';
            return $result;
        }

        $kategori_id = buku_fetch_category_id($conn, $kategori_input);
        if ($kategori_id === null) {
            $kategori_id = buku_create_category_id($conn, $kategori_input);
        }

        if ($kategori_id === null) {
            $result['error'] = 'Kategori gagal disimpan';
            return $result;
        }

        $result['type'] = 'i';
        $result['value'] = $kategori_id;
        return $result;
    }
}

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Kelola Buku';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        $judul = clean_input($_POST['judul']);
        $penulis = clean_input($_POST['penulis']);
        $penerbit = clean_input($_POST['penerbit'] ?? '');
        $tahun = (int)($_POST['tahun'] ?? 0);
        $kategori = clean_input($_POST['kategori']);
        $isbn = clean_input($_POST['isbn'] ?? '');
        $stok = (int)$_POST['stok'];
        
        $errors = [];
        
        if (empty($judul)) $errors[] = 'Judul wajib diisi';
        if (empty($penulis)) $errors[] = 'Penulis wajib diisi';
        if (empty($kategori)) $errors[] = 'Kategori wajib diisi';
        if ($tahun < 0 || $tahun > 9999) $errors[] = 'Tahun tidak valid';
        
        // Validate ISBN format (basic validation)
        if (!empty($isbn) && !preg_match('/^[\d-]{10,17}$/', $isbn)) {
            $errors[] = 'Format ISBN tidak valid (hanya angka dan tanda hubung)';
        }
        
        // Handle file upload
        $cover = 'default-book.png';
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['cover']['type'], $allowed_types)) {
                $errors[] = 'Format cover harus JPEG, PNG, atau GIF';
            }
            
            if ($_FILES['cover']['size'] > $max_size) {
                $errors[] = 'Ukuran cover maksimal 2MB';
            }
            
            if (empty($errors)) {
                $upload_dir = '../uploads/cover_buku/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_name = time() . '_' . basename($_FILES['cover']['name']);
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_path)) {
                    $cover = $file_name;
                } else {
                    $errors[] = 'Gagal mengupload cover';
                }
            }
        }
        
        if (empty($errors)) {
            $columns = ['judul', $penulis_column];
            $placeholders = ['?', '?'];
            $types = 'ss';
            $values = [$judul, $penulis];
            
            if ($penerbit_column) {
                $columns[] = $penerbit_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $penerbit;
            }

            if ($tahun_column) {
                $columns[] = $tahun_column;
                $placeholders[] = '?';
                $types .= 'i';
                $values[] = $tahun;
            }

            $kategori_binding = buku_prepare_category_binding($conn, $kategori_column, $kategori_is_fk, $kategori);
            if ($kategori_column) {
                if (!empty($kategori_binding['error'])) {
                    $errors[] = $kategori_binding['error'];
                } else {
                    $columns[] = $kategori_column;
                    $placeholders[] = '?';
                    $types .= $kategori_binding['type'];
                    $values[] = $kategori_binding['value'];
                }
            }
            
            $columns[] = $stok_column;
            $placeholders[] = '?';
            $types .= 'i';
            $values[] = $stok;
            
            if ($isbn_column) {
                $columns[] = $isbn_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $isbn;
            }
            
            if ($cover_column) {
                $columns[] = $cover_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $cover;
            }
            
            if (empty($errors)) {
                $sql = "INSERT INTO buku (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                
                error_log("Book Add Debug - SQL: " . $sql);
                error_log("Book Add Debug - Types: " . $types);
                error_log("Book Add Debug - Values: " . print_r($values, true));
                
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    error_log("Book Add Debug - Prepare failed: " . $conn->error);
                    $errors[] = 'Prepare statement failed: ' . $conn->error;
                } else {
                    stmt_bind_params($stmt, $types, $values);
                    
                    if ($stmt->execute()) {
                        $insert_id = $conn->insert_id;
                        error_log("Book Add Debug - Success! Insert ID: " . $insert_id);
                        log_activity('Tambah Buku', "Admin menambahkan buku: $judul");
                        $_SESSION['flash_message'] = 'Buku berhasil ditambahkan!';
                        $_SESSION['flash_type'] = 'success';
                        redirect('admin/kelola_buku.php');
                    } else {
                        error_log("Book Add Debug - Execute failed: " . $stmt->error);
                        $errors[] = 'Gagal menambahkan buku: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
        
        // Display errors if any
        if (!empty($errors)) {
            error_log("Book Add Errors: " . print_r($errors, true));
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        $judul = clean_input($_POST['judul']);
        $penulis = clean_input($_POST['penulis']);
        $penerbit = clean_input($_POST['penerbit'] ?? '');
        $tahun = (int)($_POST['tahun'] ?? 0);
        $kategori = clean_input($_POST['kategori']);
        $isbn = clean_input($_POST['isbn'] ?? '');
        $stok = (int)$_POST['stok'];
        
        $errors = [];
        
        if (empty($judul)) $errors[] = 'Judul wajib diisi';
        if (empty($penulis)) $errors[] = 'Penulis wajib diisi';
        if ($tahun < 0 || $tahun > 9999) $errors[] = 'Tahun tidak valid';
        if (empty($kategori)) $errors[] = 'Kategori wajib diisi';
        
        // Validate ISBN format (basic validation)
        if (!empty($isbn) && !preg_match('/^[\d-]{10,17}$/', $isbn)) {
            $errors[] = 'Format ISBN tidak valid (hanya angka dan tanda hubung)';
        }
        
        // Handle file upload
        $cover = $_POST['current_cover']; // Keep current cover by default
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['cover']['type'], $allowed_types)) {
                $errors[] = 'Format cover harus JPEG, PNG, atau GIF';
            }
            
            if ($_FILES['cover']['size'] > $max_size) {
                $errors[] = 'Ukuran cover maksimal 2MB';
            }
            
            if (empty($errors)) {
                $upload_dir = '../uploads/cover_buku/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_name = time() . '_' . basename($_FILES['cover']['name']);
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_path)) {
                    // Delete old cover if not default
                    $old_cover_path = $upload_dir . $_POST['current_cover'];
                    if ($_POST['current_cover'] !== 'default-book.png' && file_exists($old_cover_path)) {
                        unlink($old_cover_path);
                    }
                    $cover = $file_name;
                } else {
                    $errors[] = 'Gagal mengupload cover';
                }
            }
        }
        
        if (empty($errors)) {
            $set_parts = [
                "judul = ?",
                "{$penulis_column} = ?"
            ];
            $types = 'ss';
            $values = [$judul, $penulis];
            
            if ($penerbit_column) {
                $set_parts[] = "{$penerbit_column} = ?";
                $types .= 's';
                $values[] = $penerbit;
            }

            if ($tahun_column) {
                $set_parts[] = "{$tahun_column} = ?";
                $types .= 'i';
                $values[] = $tahun;
            }

            $kategori_binding = buku_prepare_category_binding($conn, $kategori_column, $kategori_is_fk, $kategori);
            if ($kategori_column) {
                if (!empty($kategori_binding['error'])) {
                    $errors[] = $kategori_binding['error'];
                } else {
                    $set_parts[] = "{$kategori_column} = ?";
                    $types .= $kategori_binding['type'];
                    $values[] = $kategori_binding['value'];
                }
            }
            
            $set_parts[] = "{$stok_column} = ?";
            $types .= 'i';
            $values[] = $stok;
            
            if ($isbn_column) {
                $set_parts[] = "{$isbn_column} = ?";
                $types .= 's';
                $values[] = $isbn;
            }
            
            if ($cover_column) {
                $set_parts[] = "{$cover_column} = ?";
                $types .= 's';
                $values[] = $cover;
            }
            
            $types .= 'i';
            $values[] = $id;
            
            if (empty($errors)) {
                $sql = "UPDATE buku SET " . implode(', ', $set_parts) . " WHERE id_buku = ?";
                $stmt = $conn->prepare($sql);
                stmt_bind_params($stmt, $types, $values);
                
                if ($stmt->execute()) {
                    log_activity('Edit Buku', "Admin mengedit buku: $judul");
                    $_SESSION['flash_message'] = 'Buku berhasil diperbarui!';
                    $_SESSION['flash_type'] = 'success';
                    redirect('admin/kelola_buku.php');
                } else {
                    $errors[] = 'Gagal memperbarui buku';
                }
            }
        }
    } elseif ($action == 'delete') {
        $id = (int)$_POST['id'];
        
        // Check if book has active loans
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_buku = ? AND status = 'Dipinjam'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $active_loans = $stmt->get_result()->fetch_assoc()['total'];
        
        if ($active_loans > 0) {
            $_SESSION['flash_message'] = 'Tidak dapat menghapus buku yang sedang dipinjam!';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Get book data for logging and file deletion
            $stmt = $conn->prepare("SELECT judul, {$cover_column} as cover_name FROM buku WHERE id_buku = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $book_data = $stmt->get_result()->fetch_assoc();
            
            $sql = "DELETE FROM buku WHERE id_buku = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $cover_to_remove = $book_data['cover_name'] ?? '';
                if ($cover_to_remove && $cover_to_remove !== 'default-book.png') {
                    $cover_path = __DIR__ . '/../uploads/cover_buku/' . $cover_to_remove;
                    if (file_exists($cover_path)) {
                        unlink($cover_path);
                    }
                }
                
                log_activity('Hapus Buku', "Admin menghapus buku: {$book_data['judul']}");
                $_SESSION['flash_message'] = 'Buku berhasil dihapus!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Gagal menghapus buku!';
                $_SESSION['flash_type'] = 'error';
            }
        }
        
        redirect('admin/kelola_buku.php');
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'created_at';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$where_parts = ['1=1'];
$params = [];
$types = '';

if ($search) {
    $where_parts[] = "(b.judul LIKE ? OR b.{$penulis_column} LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if ($category !== '') {
    if ($kategori_column) {
        $where_parts[] = "b.{$kategori_column} = ?";
        if ($kategori_is_fk) {
            $params[] = (int)$category;
            $types .= 'i';
        } else {
            $params[] = $category;
            $types .= 's';
        }
    }
}

$where_clause = implode(' AND ', $where_parts);

$sort_options = [
    'created_at' => ['column' => "b.{$created_column}", 'direction' => 'DESC'],
    'judul' => ['column' => 'b.judul', 'direction' => 'ASC'],
    'penulis' => ['column' => "b.{$penulis_column}", 'direction' => 'ASC'],
    'stok' => ['column' => "b.{$stok_column}", 'direction' => 'DESC'],
];
$order = $sort_options[$sort] ?? $sort_options['created_at'];

// Get total buku
$count_sql = "SELECT COUNT(*) as total FROM buku b WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_params = $params;
    stmt_bind_params($stmt, $types, $count_params);
}
$stmt->execute();
$total_buku = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_buku / $limit);

// Get buku with pagination
$sql = "SELECT b.*";
$sql .= " FROM buku b";
$sql .= " WHERE $where_clause ORDER BY {$order['column']} {$order['direction']} LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bind_types = $types . 'ii';
$bind_values = array_merge($params, [$limit, $offset]);
$stmt_params = $bind_values;
stmt_bind_params($stmt, $bind_types, $stmt_params);
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get categories for filter and lookup
$categories = [];
$kategori_lookup = [];
if ($kategori_column) {
    try {
        if ($kategori_is_fk && $kategori_reference_ready) {
            $result = $conn->query("SELECT id_kategori as value, nama_kategori as label FROM kategori_buku ORDER BY nama_kategori");
        } else {
            $result = $conn->query("SELECT DISTINCT {$kategori_column} as value FROM buku ORDER BY {$kategori_column}");
        }
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $value = $row['value'];
                $label = $row['label'] ?? $value;
                $categories[] = [
                    'value' => $value,
                    'label' => $label
                ];
                $kategori_lookup[(string)$value] = $label;
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log("Fetch categories failed: " . $e->getMessage());
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Buku</h1>
                <p class="text-blue-100">Tambah, edit, dan hapus koleksi buku perpustakaan</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <div class="flex flex-col sm:flex-row gap-2">
                    <button onclick="showAddModal()" class="btn bg-white text-blue-600 hover:bg-gray-100">
                        <i class="fas fa-plus mr-2"></i>Tambah Buku
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Search and Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <div class="relative">
                    <input type="text" name="search" placeholder="Cari judul atau penulis..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="form-control pl-10">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <select name="category" class="form-control">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $cat_value = (string)$cat['value']; ?>
                        <option value="<?php echo htmlspecialchars($cat_value); ?>" 
                                <?php echo ($category !== '' && (string)$category === $cat_value) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <select name="sort" class="form-control">
                    <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>
                        Terbaru
                    </option>
                    <option value="judul" <?php echo $sort === 'judul' ? 'selected' : ''; ?>>
                        Judul A-Z
                    </option>
                    <option value="penulis" <?php echo $sort === 'penulis' ? 'selected' : ''; ?>>
                        Penulis A-Z
                    </option>
                    <option value="stok" <?php echo $sort === 'stok' ? 'selected' : ''; ?>>
                        Stok Terbanyak
                    </option>
                </select>
            </div>
            
            <div class="md:col-span-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Cari Buku
                </button>
                <a href="kelola_buku.php" class="btn btn-outline ml-2">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
        
        <div class="mt-4 text-gray-600">
            Menampilkan <?php echo count($books); ?> dari <?php echo $total_buku; ?> buku
        </div>
    </div>
</section>

<!-- Books Grid -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($books)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($books as $index => $book): ?>
                    <?php
                    $cover_name = $book[$cover_column] ?? '';
                    $cover_name = $cover_name ?: 'default-book.png';
                    $cover_relative = 'uploads/cover_buku/' . $cover_name;
                    $cover_full_path = __DIR__ . '/../' . $cover_relative;
                    $cover_url = file_exists($cover_full_path) ? BASE_URL . $cover_relative : $default_cover_url;
                    
                    $judul = $book['judul'] ?? 'Buku Tanpa Judul';
                    $penulis_display = $book[$penulis_column] ?? 'Penulis Tidak Diketahui';
                    if ($kategori_column) {
                        $raw_kategori = $book[$kategori_column] ?? '';
                        if ($kategori_is_fk) {
                            $kategori_key = (string)$raw_kategori;
                            $kategori_display = $kategori_lookup[$kategori_key] ?? 'Tanpa Kategori';
                        } else {
                            $kategori_display = $raw_kategori !== '' ? $raw_kategori : 'Tanpa Kategori';
                        }
                    } else {
                        $kategori_display = 'Tanpa Kategori';
                    }
                    $isbn_value = $isbn_column ? ($book[$isbn_column] ?? '') : ($book['isbn'] ?? '');
                    $stok = isset($book[$stok_column]) ? (int)$book[$stok_column] : 0;
                    $id_buku = $book['id_buku'] ?? 0;
                    ?>
                    <div class="book-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="book-card-inner">
                            <div class="book-cover-wrapper">
                                <img src="<?php echo $cover_url; ?>"
                                     alt="<?php echo htmlspecialchars($judul); ?>"
                                     class="book-cover">
                                <div class="book-stock-badge">
                                    <?php if ($stok > 0): ?>
                                        <span class="status-badge status-badge--approved">Stok: <?php echo $stok; ?></span>
                                    <?php else: ?>
                                        <span class="status-badge status-badge--rejected">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="book-content">
                                <div class="book-details">
                                    <h3 class="book-title"><?php echo htmlspecialchars($judul); ?></h3>
                                    <p class="book-author">by <?php echo htmlspecialchars($penulis_display); ?></p>
                                    <?php if (!empty($isbn_value)): ?>
                                        <p class="book-isbn text-xs text-gray-500">ISBN: <?php echo htmlspecialchars($isbn_value); ?></p>
                                    <?php endif; ?>
                                    <span class="book-category"><?php echo htmlspecialchars($kategori_display); ?></span>
                                </div>
                                
                                <div class="book-actions-bar">
                                    <div class="book-stock-info">
                                        <span class="book-stock-label">Stok</span>
                                    <span class="book-stock-value <?php echo $stok > 0 ? 'text-blue-600' : 'text-red-600'; ?>">
                                            <?php echo $stok; ?>
                                        </span>
                                    </div>
                                    <div class="book-actions">
                                        <button onclick="showEditModal(<?php echo $id_buku; ?>)"
                                                class="btn btn-outline btn-xs" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $id_buku; ?>, '<?php echo htmlspecialchars($judul); ?>')"
                                                class="btn btn-danger btn-xs" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-book text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Buku</h3>
                <p class="text-gray-500 mb-6">
                    Belum ada buku dalam koleksi. Tambahkan buku pertama sekarang!
                </p>
                <button onclick="showAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus mr-2"></i>Tambah Buku
                </button>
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

<!-- Add/Edit Modal -->
<div id="bukuModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold" id="modalTitle">Tambah Buku</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="bukuForm" method="POST" action="kelola_buku.php" enctype="multipart/form-data" onsubmit="return validateForm()">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="bukuId">
            <input type="hidden" name="current_cover" id="currentCover">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="judul" class="form-label">Judul Buku</label>
                    <input type="text" id="judul" name="judul" required
                           class="form-control">
                </div>
                
                <div>
                    <label for="penulis" class="form-label">Penulis</label>
                    <input type="text" id="penulis" name="penulis" required
                           class="form-control">
                </div>
                
                <div>
                    <label for="penerbit" class="form-label">Penerbit</label>
                    <input type="text" id="penerbit" name="penerbit"
                           class="form-control" placeholder="Contoh: Gramedia, Erlangga" required>
                </div>

                <div>
                    <label for="tahun" class="form-label">Tahun Terbit</label>
                    <input type="number" id="tahun" name="tahun"
                           class="form-control" placeholder="Contoh: 2023" min="1900" max="9999" required>
                </div>

                <div>
                    <label for="isbn" class="form-label">ISBN</label>
                    <input type="text" id="isbn" name="isbn"
                           class="form-control" placeholder="Contoh: 978-602-291-123-4" required>
                    <p class="text-xs text-gray-500 mt-1">ISBN wajib diisi, format: 10 atau 13 digit (dengan/ tanpa tanda hubung)</p>
                </div>
                
                <div>
                    <label for="kategori" class="form-label">Kategori</label>
                    <input type="text" id="kategori" name="kategori" required
                           class="form-control" placeholder="Contoh: Teknologi, Fiksi, Pendidikan">
                </div>
                
                <div>
                    <label for="stok" class="form-label">Stok</label>
                    <input type="number" id="stok" name="stok" required min="0"
                           class="form-control">
                </div>
            </div>
            
            <div class="mt-4">
                <label for="cover" class="form-label">Cover Buku</label>
                <div class="flex items-center space-x-4">
                    <img id="coverPreview" src="<?php echo $default_cover_url; ?>" 
                         alt="Cover Preview" class="w-20 h-28 object-cover rounded border-2 border-gray-300">
                    <div class="flex-1">
                        <input type="file" id="cover" name="cover" accept="image/*" 
                               class="form-control" onchange="previewCover(this)">
                        <p class="text-xs text-gray-500 mt-1">
                            Format: JPEG, PNG, GIF. Maksimal: 2MB. Kosongkan jika tidak ingin mengubah.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-3 mt-6">
                <button type="submit" class="btn btn-primary flex-1">
                    <i class="fas fa-save mr-2"></i>Simpan
                </button>
                <button type="button" onclick="closeModal()" class="btn btn-outline flex-1">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
const penulisFieldName = '<?php echo $penulis_column; ?>';
const stokFieldName = '<?php echo $stok_column; ?>';
const coverFieldName = '<?php echo $cover_column; ?>';
const kategoriFieldName = '<?php echo $kategori_column ?? ''; ?>';
const penerbitFieldName = '<?php echo $penerbit_column ?? ''; ?>';
const tahunFieldName = '<?php echo $tahun_column ?? ''; ?>';
const isbnFieldName = '<?php echo $isbn_column ?? ''; ?>';
const kategoriIsForeignKey = <?php echo $kategori_is_fk ? 'true' : 'false'; ?>;
const kategoriLookup = <?php echo json_encode($kategori_lookup, JSON_UNESCAPED_UNICODE); ?>;
const coverBaseUrl = '<?php echo BASE_URL; ?>uploads/cover_buku/';
const defaultCover = '<?php echo $default_cover_url; ?>';

function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Buku';
    document.getElementById('formAction').value = 'add';
    document.getElementById('bukuId').value = '';
    document.getElementById('currentCover').value = '';
    document.getElementById('bukuForm').reset();
    const kategoriField = document.getElementById('kategori');
    if (kategoriField) {
        kategoriField.value = '';
    }
    document.getElementById('coverPreview').src = defaultCover;
    document.getElementById('bukuModal').classList.remove('hidden');
}

function showEditModal(id) {
    document.getElementById('modalTitle').textContent = 'Edit Buku';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('bukuId').value = id;
    
    fetch('<?php echo BASE_URL; ?>api/get_buku.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const buku = data.buku;
                document.getElementById('judul').value = buku.judul || '';
                const penulisValue = penulisFieldName ? (buku[penulisFieldName] || '') : (buku.penulis || '');
                document.getElementById('penulis').value = penulisValue;
                const penerbitInput = document.getElementById('penerbit');
                if (penerbitInput) {
                    const penerbitValue = penerbitFieldName ? (buku[penerbitFieldName] || '') : (buku.penerbit || '');
                    penerbitInput.value = penerbitValue;
                }
                const tahunInput = document.getElementById('tahun');
                if (tahunInput) {
                    const tahunValue = tahunFieldName ? (buku[tahunFieldName] || '') : (buku.tahun || '');
                    tahunInput.value = tahunValue;
                }
                const isbnInput = document.getElementById('isbn');
                if (isbnInput) {
                    const isbnValue = isbnFieldName ? (buku[isbnFieldName] || '') : (buku.isbn || '');
                    isbnInput.value = isbnValue;
                }
                const kategoriField = document.getElementById('kategori');
                if (kategoriField) {
                    let kategoriValue = '';
                    if (kategoriIsForeignKey) {
                        const rawKategori = kategoriFieldName ? (buku[kategoriFieldName] ?? '') : '';
                        if (rawKategori !== null && rawKategori !== undefined) {
                            const lookupKey = String(rawKategori);
                            kategoriValue = kategoriLookup[lookupKey] || '';
                        }
                    } else {
                        kategoriValue = kategoriFieldName ? (buku[kategoriFieldName] || '') : (buku.kategori || '');
                    }
                    kategoriField.value = kategoriValue;
                }
                document.getElementById('stok').value = stokFieldName ? (buku[stokFieldName] ?? 0) : (buku.stok ?? 0);
                const coverFile = buku[coverFieldName] || 'default-book.png';
                document.getElementById('currentCover').value = coverFile;
                const coverSrc = coverFile && coverFile !== 'default-book.png'
                    ? coverBaseUrl + coverFile
                    : defaultCover;
                document.getElementById('coverPreview').src = coverSrc;
                document.getElementById('bukuModal').classList.remove('hidden');
            } else {
                showAlert.error('Error', 'Gagal memuat data buku');
            }
        })
        .catch(error => {
            showAlert.error('Error', 'Terjadi kesalahan');
        });
}

function closeModal() {
    document.getElementById('bukuModal').classList.add('hidden');
    document.getElementById('bukuForm').reset();
    document.getElementById('coverPreview').src = defaultCover;
}

function previewCover(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('coverPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function confirmDelete(id, title) {
    showAlert.confirm(
        'Hapus Buku',
        `Apakah Anda yakin ingin menghapus buku "${title}"? Tindakan ini tidak dapat dibatalkan.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        },
        'Ya, Hapus',
        'Batal'
    );
}

document.getElementById('bukuModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.querySelector('select[name="category"]');
    const sortSelect = document.querySelector('select[name="sort"]');
    
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            this.form.submit();
        });
    }
    
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            this.form.submit();
        });
    }
});
</script>

<script>
function validateForm() {
    const form = document.getElementById('bukuForm');
    const judul = form.judul.value.trim();
    const penulis = form.penulis.value.trim();
    const kategoriField = form.kategori;
    const kategoriValue = kategoriField ? kategoriField.value.trim() : '';
    const stok = parseInt(form.stok.value);
    
    // Basic validation
    if (!judul) {
        showAlert.error('Validation Error', 'Judul buku wajib diisi');
        form.judul.focus();
        return false;
    }
    
    if (!penulis) {
        showAlert.error('Validation Error', 'Penulis wajib diisi');
        form.penulis.focus();
        return false;
    }
    
    if (kategoriField && !kategoriValue) {
        showAlert.error('Validation Error', 'Kategori wajib diisi');
        kategoriField.focus();
        return false;
    }
    
    if (isNaN(stok) || stok < 0) {
        showAlert.error('Validation Error', 'Stok harus berupa angka dan tidak boleh negatif');
        form.stok.focus();
        return false;
    }
    
    return true;
}

// Prevent form from freezing
document.getElementById('bukuForm').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
        e.preventDefault();
        const formElements = Array.from(this.elements);
        const currentIndex = formElements.indexOf(e.target);
        const nextElement = formElements[currentIndex + 1];
        if (nextElement && nextElement.focus) {
            nextElement.focus();
        }
    }
});

// Fix tabbing in modal
document.getElementById('bukuModal').addEventListener('keydown', function(e) {
    if (e.key === 'Tab') {
        const formElements = Array.from(document.getElementById('bukuForm').elements);
        const focusedElement = document.activeElement;
        const currentIndex = formElements.indexOf(focusedElement);
        
        if (e.shiftKey) {
            // Shift + Tab (go backwards)
            e.preventDefault();
            const prevElement = formElements[currentIndex - 1];
            if (prevElement && prevElement.focus && !prevElement.disabled) {
                prevElement.focus();
            }
        } else {
            // Tab (go forwards)
            e.preventDefault();
            const nextElement = formElements[currentIndex + 1];
            if (nextElement && nextElement.focus && !nextElement.disabled) {
                nextElement.focus();
            }
        }
    }
});
</script>
