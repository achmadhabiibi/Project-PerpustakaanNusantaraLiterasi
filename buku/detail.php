<?php
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "ID buku tidak valid.";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
$id_buku = (int)$_GET['id'];

// Proses submit review
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_review'])) {
    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && $_SESSION['role'] == 'anggota') {
        $id_anggota = $_SESSION['id'];
        $rating = (int)$_POST['rating'];
        $review = trim($_POST['review']);

        $sql_check = "SELECT id_rating FROM rating_buku WHERE id_buku = ? AND id_anggota = ?";
        if($stmt_check = $mysqli->prepare($sql_check)){
            $stmt_check->bind_param("ii", $id_buku, $id_anggota);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $sql_review = "UPDATE rating_buku SET rating = ?, review = ?, tgl_rating = NOW() WHERE id_buku = ? AND id_anggota = ?";
                $stmt_review = $mysqli->prepare($sql_review);
                $stmt_review->bind_param("isii", $rating, $review, $id_buku, $id_anggota);
            } else {
                $sql_review = "INSERT INTO rating_buku (id_buku, id_anggota, rating, review, tgl_rating) VALUES (?, ?, ?, ?, NOW())";
                $stmt_review = $mysqli->prepare($sql_review);
                $stmt_review->bind_param("iiis", $id_buku, $id_anggota, $rating, $review);
            }
            if(isset($stmt_review) && $stmt_review->execute()){
                // Flash message for success
            }
            if(isset($stmt_review)) $stmt_review->close();
            $stmt_check->close();
            header("Location: detail.php?id=" . $id_buku); exit();
        }
    }
}


// Use same approach as other files for consistency
function buku_column_exists(mysqli $conn, string $table, string $column): bool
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

$penulis_column = buku_column_exists($conn, 'buku', 'pengarang') ? 'pengarang' : 'penulis';
$stok_column = buku_column_exists($conn, 'buku', 'jumlah_eksemplar') ? 'jumlah_eksemplar' : 'stok';
$cover_column = buku_column_exists($conn, 'buku', 'cover_file') ? 'cover_file' : 'cover';
$created_column = buku_column_exists($conn, 'buku', 'created_at') ? 'created_at' : 'id_buku';
$kategori_column = buku_column_exists($conn, 'buku', 'kategori') ? 'kategori' : null;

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

// Ambil detail buku
$sql = "SELECT b.*";
$sql .= " FROM buku b";
$sql .= " WHERE b.id_buku = ? GROUP BY b.id_buku";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_buku);
$stmt->execute();
$result = $stmt->get_result();
$buku = $result->fetch_assoc();

if (!$buku) {
    echo "Buku tidak ditemukan.";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Ambil review
$sql_reviews = "SELECT r.*, a.nama as nama_anggota FROM rating_buku r JOIN anggota a ON r.id_anggota = a.id_anggota WHERE r.id_buku = ? ORDER BY r.tgl_rating DESC";
$stmt_reviews = $mysqli->prepare($sql_reviews);
$stmt_reviews->bind_param("i", $id_buku);
$stmt_reviews->execute();
$reviews_result = $stmt_reviews->get_result();

$cover_path = BASE_URL . '/uploads/cover_buku/' . ($buku['cover_file'] && file_exists(__DIR__.'/../uploads/cover_buku/'.$buku['cover_file']) ? htmlspecialchars($buku['cover_file']) : 'default.png');
?>

<div class="row">
    <div class="col-md-4 text-center">
        <img src="<?php echo $cover_path; ?>" class="img-fluid rounded shadow-lg" alt="Cover <?php echo htmlspecialchars($buku['judul']); ?>" style="max-height: 450px;">
    </div>
    <div class="col-md-8">
        <h1 class="display-6"><?php echo htmlspecialchars($buku['judul']); ?></h1>
        <p class="lead text-muted">oleh <?php echo htmlspecialchars($buku['pengarang']); ?></p>
        
        <div class="d-flex align-items-center mb-3">
            <div class="text-warning">
                <?php for($i=1; $i<=5; $i++): ?><i class="fa-star <?php echo $i <= $buku['avg_rating'] ? 'fas' : 'far'; ?>"></i><?php endfor; ?>
            </div>
            <span class="ms-2 text-muted">(<?php echo round($buku['avg_rating'], 1); ?> dari <?php echo $buku['total_reviews']; ?> ulasan)</span>
        </div>

        <ul class="list-group list-group-flush mb-4">
            <li class="list-group-item px-0"><strong>Penerbit:</strong> <?php echo htmlspecialchars($buku['penerbit']); ?></li>
            <li class="list-group-item px-0"><strong>Tahun Terbit:</strong> <?php echo htmlspecialchars($buku['tahun']); ?></li>
            <li class="list-group-item px-0"><strong>Kategori:</strong> <span class="status-badge status-badge--done"><?php echo htmlspecialchars($buku['kategori']); ?></span></li>
            <li class="list-group-item px-0"><strong>ISBN:</strong> <?php echo htmlspecialchars($buku['isbn']); ?></li>
        </ul>

        <h4>Ketersediaan</h4>
        <div class="alert <?php echo $buku['stok_tersedia'] > 0 ? 'alert-success' : 'alert-danger'; ?>">
            <?php echo $buku['stok_tersedia'] > 0 ? 'Tersedia ' . $buku['stok_tersedia'] . ' dari ' . $buku['jumlah_eksemplar'] . ' eksemplar' : 'Semua eksemplar sedang dipinjam'; ?>
        </div>
    </div>
</div>

<div class="row mt-5">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header">
                <h4 class="mb-0">Ulasan Buku</h4>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && $_SESSION['role'] == 'anggota'): ?>
                <div class="mb-4 p-3 bg-light rounded-2">
                    <h5>Berikan Ulasan Anda</h5>
                    <form action="detail.php?id=<?php echo $id_buku; ?>" method="POST">
                        <div class="mb-2">
                            <label for="rating" class="form-label">Rating Anda:</label>
                            <div id="rating-stars" class="fs-4" style="cursor: pointer;">
                                <i class="far fa-star text-warning" data-value="1"></i><i class="far fa-star text-warning" data-value="2"></i><i class="far fa-star text-warning" data-value="3"></i><i class="far fa-star text-warning" data-value="4"></i><i class="far fa-star text-warning" data-value="5"></i>
                            </div>
                            <input type="hidden" name="rating" id="rating-value" value="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="review" class="form-label">Ulasan (opsional)</label>
                            <textarea name="review" id="review" class="form-control" rows="3"></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary">Kirim Ulasan</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <a href="<?php echo BASE_URL; ?>/login_anggota.php">Login sebagai anggota</a> untuk memberikan ulasan.
                </div>
                <?php endif; ?>

                <?php if ($reviews_result->num_rows > 0): ?>
                    <?php while($review = $reviews_result->fetch_assoc()): ?>
                    <div class="d-flex mb-3 pt-3 border-top">
                        <div class="flex-shrink-0"><i class="fas fa-user-circle fa-3x text-muted"></i></div>
                        <div class="ms-3 w-100">
                            <div class="d-flex justify-content-between">
                                <h5 class="mt-0 mb-0"><?php echo htmlspecialchars($review['nama_anggota']); ?></h5>
                                <small class="text-muted"><?php echo date('d M Y', strtotime($review['tgl_rating'])); ?></small>
                            </div>
                            <div class="text-warning mb-1">
                                <?php for($i=1; $i<=5; $i++): ?><i class="fa-star fa-sm <?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?>"></i><?php endfor; ?>
                            </div>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-muted">Belum ada ulasan untuk buku ini. Jadilah yang pertama!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stars = document.querySelectorAll('#rating-stars .fa-star');
    const ratingInput = document.getElementById('rating-value');

    function highlightStars(value) {
        stars.forEach((star, idx) => {
            star.classList.toggle('fas', idx < value);
            star.classList.toggle('far', idx >= value);
        });
    }

    stars.forEach(star => {
        star.addEventListener('mouseover', function () { highlightStars(this.dataset.value); });
        star.addEventListener('mouseout', function () { highlightStars(ratingInput.value); });
        star.addEventListener('click', function () { ratingInput.value = this.dataset.value; highlightStars(ratingInput.value); });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
