<?php
require_once 'config.php';
$page_title = 'Katalog Buku';

// Use the same approach as admin/kelola_buku.php for consistency
function buku_table_has_column(mysqli $conn, string $table, string $column): bool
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

function buku_table_exists(mysqli $conn, string $table): bool
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return $cache[$table] = false;
    }
    
    try {
        $result = $conn->query("SHOW TABLES LIKE '{$table}'");
        $cache[$table] = $result && $result->num_rows > 0;
    } catch (mysqli_sql_exception $e) {
        error_log("Table check failed for {$table}: " . $e->getMessage());
        $cache[$table] = false;
    }
    
    return $cache[$table];
}

$penulis_column = buku_table_has_column($conn, 'buku', 'pengarang') ? 'pengarang' : 'penulis';
$stok_column = buku_table_has_column($conn, 'buku', 'jumlah_eksemplar') ? 'jumlah_eksemplar' : 'stok';
$cover_column = buku_table_has_column($conn, 'buku', 'cover_file') ? 'cover_file' : 'cover';
$created_column = buku_table_has_column($conn, 'buku', 'created_at') ? 'created_at' : 'id_buku';
$kategori_column = buku_table_has_column($conn, 'buku', 'kategori') ? 'kategori' : null;

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$category = isset($_GET['category']) ? clean_input($_GET['category']) : '';
$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'created_at';
$sort_options = [
    'created_at' => 'created_at',
    'judul' => 'judul'
];
if ($penulis_column) {
    $sort_options['penulis'] = $penulis_column;
}
if ($stok_column) {
    $sort_options['stok'] = $stok_column;
}
$allowed_sorts = array_keys($sort_options);
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'created_at';
}
$sort_column = $sort_options[$sort] ?? 'created_at';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query using the same approach as admin/kelola_buku.php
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
        $params[] = $category;
        $types .= 's';
    }
}

$where_clause = implode(' AND ', $where_parts);

// Sort options matching admin/kelola_buku.php
$sort_options = [
    'created_at' => ['column' => "b.{$created_column}", 'direction' => 'DESC'],
    'judul' => ['column' => 'b.judul', 'direction' => 'ASC'],
    'penulis' => ['column' => "b.{$penulis_column}", 'direction' => 'ASC'],
    'stok' => ['column' => "b.{$stok_column}", 'direction' => 'DESC'],
];
$order = $sort_options[$sort] ?? $sort_options['created_at'];

// Get total books
$count_sql = "SELECT COUNT(*) as total FROM buku b WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_params = $params;
    stmt_bind_params($stmt, $types, $count_params);
}
$stmt->execute();
$total_books = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_books / $limit);

// Get books with pagination
$sql = "SELECT b.*";
$sql .= " FROM buku b";
$sql .= " WHERE $where_clause ORDER BY {$order['column']} {$order['direction']} LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bind_types = $types . 'ii';
$bind_values = array_merge($params, [$limit, $offset]);
$stmt_params = $bind_values;
stmt_bind_params($stmt, $bind_types, $stmt_params);
$stmt->execute();
$books_raw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Add normalize_book_fields function if it doesn't exist
if (!function_exists('normalize_book_fields')) {
    function normalize_book_fields($book, $penulis_column, $stok_column, $kategori_column) {
        $normalized = $book;
        if ($penulis_column && isset($book[$penulis_column])) {
            $normalized['penulis'] = $book[$penulis_column];
        }
        if ($stok_column && isset($book[$stok_column])) {
            $normalized['stok'] = $book[$stok_column];
        }
        if ($kategori_column && isset($book[$kategori_column])) {
            $normalized['kategori'] = $book[$kategori_column];
        }
        return $normalized;
    }
}

$books = array_map(function ($book) use ($penulis_column, $stok_column, $kategori_column) {
    $book = normalize_book_fields($book, $penulis_column, $stok_column, $kategori_column);
    return $book;
}, $books_raw);

// Get categories for filter
$categories = [];
if ($kategori_column) {
    try {
        $result = $conn->query("SELECT DISTINCT {$kategori_column} as kategori FROM buku ORDER BY {$kategori_column}");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = [
                    'value' => $row['kategori'],
                    'label' => $row['kategori']
                ];
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log("Fetch categories failed: " . $e->getMessage());
    }
}
?>

<?php include 'includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="text-center">
            <h1 class="text-4xl font-bold mb-4">Katalog Buku</h1>
            <p class="text-xl text-blue-100">
                Temukan buku yang Anda butuhkan dari koleksi lengkap kami
            </p>
        </div>
    </div>
</section>

<!-- Search and Filter Section -->
<section class="py-8 bg-white border-b">
    <div class="container mx-auto px-4">
        <form method="GET" action="katalog.php" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-1">
                    <label class="form-label text-sm">Pencarian</label>
                    <div class="relative">
                        <input type="text" name="search" placeholder="Cari judul atau penulis..."
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="form-control pl-10">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                
                <div class="md:col-span-1">
                    <label class="form-label text-sm">Kategori</label>
                    <select name="category" class="form-control">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars((string)$cat['value']); ?>"
                                    <?php echo ($category !== '' && $category == (string)$cat['value']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="md:col-span-1">
                    <label class="form-label text-sm">Urutkan</label>
                    <select name="sort" class="form-control">
                        <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>
                            Terbaru
                        </option>
                        <option value="judul" <?php echo $sort === 'judul' ? 'selected' : ''; ?>>
                            Judul A-Z
                        </option>
                        <?php if ($penulis_column): ?>
                            <option value="penulis" <?php echo $sort === 'penulis' ? 'selected' : ''; ?>>
                                Penulis A-Z
                            </option>
                        <?php endif; ?>
                        <?php if ($stok_column): ?>
                            <option value="stok" <?php echo $sort === 'stok' ? 'selected' : ''; ?>>
                                Stok Terbanyak
                            </option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-center space-x-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Cari Buku
                </button>
                <a href="katalog.php" class="btn btn-outline">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
        
        <div class="mt-4 text-gray-600">
            Menampilkan <?php echo count($books); ?> dari <?php echo $total_books; ?> buku
            <?php if ($kategori_column): ?>
                <br>Filter Kategori: <?php echo htmlspecialchars($category); ?> | Kolom: <?php echo htmlspecialchars($kategori_column); ?>
                <br>Jumlah Kategori: <?php echo count($categories); ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Results Section -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-semibold text-gray-800">
                    <?php if ($search): ?>
                        Hasil Pencarian: "<?php echo htmlspecialchars($search); ?>"
                    <?php elseif ($category): ?>
                        Kategori:
                        <?php
                        $selected_category = '';
                        foreach ($categories as $cat) {
                            if ((string)$cat['value'] === $category) {
                                $selected_category = $cat['label'];
                                break;
                            }
                        }
                        echo htmlspecialchars($selected_category ?: $category);
                        ?>
                    <?php else: ?>
                        Semua Buku
                    <?php endif; ?>
                </h2>
                <p class="text-gray-600">
                    Menampilkan <?php echo count($books); ?> dari <?php echo $total_books; ?> buku
                </p>
            </div>
            
            <?php if (is_anggota()): ?>
                <a href="<?php echo BASE_URL; ?>anggota/peminjaman_saya.php" class="btn btn-outline">
                    <i class="fas fa-book-open mr-2"></i>Peminjaman Saya
                </a>
            <?php endif; ?>
        </div>
        
        <?php if (count($books) > 0): ?>
            <div class="book-grid">
                <?php foreach ($books as $index => $book): ?>
                    <?php
                    $judul = htmlspecialchars($book['judul'] ?? 'Tanpa Judul', ENT_QUOTES, 'UTF-8');
                    $penulis = htmlspecialchars($book['penulis'] ?? 'Penulis tidak tersedia', ENT_QUOTES, 'UTF-8');
                    
                    // Handle category display properly
                    $kategori_label = htmlspecialchars($book['kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8');
                    
                    $stok_buku = isset($book['stok']) ? (int)$book['stok'] : 0;
                    $cover_url = htmlspecialchars(get_book_cover_url($book), ENT_QUOTES, 'UTF-8');
                    $deskripsi = htmlspecialchars(get_book_description($book), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="book-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <img src="<?php echo $cover_url; ?>"
                             alt="<?php echo $judul; ?>"
                             class="book-cover">
                        <div class="book-info">
                            <h3 class="book-title"><?php echo $judul; ?></h3>
                            <p class="book-author">by <?php echo $penulis; ?></p>
                            <?php if (!empty($book['isbn'])): ?>
                                <p class="text-xs text-gray-500">ISBN: <?php echo htmlspecialchars($book['isbn']); ?></p>
                            <?php endif; ?>
                            <span class="book-category font-semibold text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full"><?php echo $kategori_label; ?></span>
                            <p class="text-sm text-gray-600 mt-2 line-clamp-3"><?php echo $deskripsi; ?></p>
                            
                            <div class="mt-3 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500">Stok: <?php echo $stok_buku; ?></span>
                                    <?php if ($stok_buku > 0): ?>
                                        <span class="status-badge status-badge--approved">Tersedia</span>
                                    <?php else: ?>
                                        <span class="status-badge status-badge--rejected">Habis</span>
                                    <?php endif; ?>
                                </div>

                                <?php if (is_anggota()): ?>
                                    <div class="text-xs text-gray-500 bg-blue-50 text-blue-700 p-2 rounded">
                                        Hubungi petugas admin untuk mengajukan peminjaman.
                                    </div>
                                <?php else: ?>
                                    <a href="<?php echo BASE_URL; ?>login_anggota.php"
                                       class="btn btn-outline btn-sm w-full">
                                        <i class="fas fa-sign-in-alt mr-2"></i>Login untuk lihat status
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-book text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Tidak Ada Buku Ditemukan</h3>
                <p class="text-gray-500 mb-4">
                    Coba ubah kata kunci pencarian atau filter yang digunakan
                </p>
                <a href="katalog.php" class="btn btn-primary">
                    <i class="fas fa-redo mr-2"></i>Lihat Semua Buku
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <section class="py-8 bg-white border-t">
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

<?php include 'includes/footer.php'; ?>

<script>
// Auto-submit form when filter changes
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
