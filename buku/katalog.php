<?php
require_once __DIR__ . '/../includes/header.php';

// Logika Pencarian dan Filter
$search_keyword = isset($_GET['keyword']) ? $mysqli->real_escape_string($_GET['keyword']) : '';
$filter_kategori = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'judul_asc';

$sql = "SELECT
            b.*,
            COALESCE(AVG(r.rating), 0) as avg_rating,
            (b.jumlah_eksemplar - (SELECT COUNT(*) FROM peminjaman_buku WHERE id_buku = b.id_buku AND status = 'Dipinjam')) as stok_tersedia
        FROM buku b
        LEFT JOIN rating_buku r ON b.id_buku = r.id_buku
        WHERE 1=1";

if (!empty($search_keyword)) {
    $sql .= " AND (b.judul LIKE '%$search_keyword%' OR b.pengarang LIKE '%$search_keyword%')";
}
if (!empty($filter_kategori)) {
    $sql .= " AND b.kategori = '" . $mysqli->real_escape_string($filter_kategori) . "'";
}

$sql .= " GROUP BY b.id_buku";

switch ($sort_by) {
    case 'rating_desc':
        $sql .= " ORDER BY avg_rating DESC, b.judul ASC";
        break;
    case 'populer_desc':
        $sql .= " ORDER BY b.total_dipinjam DESC, b.judul ASC";
        break;
    default:
        $sql .= " ORDER BY b.judul ASC";
}

$result = $mysqli->query($sql);
$kategori_result = $mysqli->query("SELECT DISTINCT kategori FROM buku ORDER BY kategori");
?>

<h1 class="h2 mb-4">Katalog Buku</h1>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-search me-2"></i>Pencarian Lanjutan</h5>
    </div>
    <div class="card-body">
        <form action="katalog.php" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="keyword" class="form-label">Judul atau Pengarang</label>
                    <input type="text" name="keyword" id="keyword" class="form-control" placeholder="Contoh: Laskar Pelangi" value="<?php echo htmlspecialchars($search_keyword); ?>">
                </div>
                <div class="col-md-3">
                    <label for="kategori" class="form-label">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php while($kat = $kategori_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($kat['kategori']); ?>" <?php echo ($filter_kategori == $kat['kategori']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kat['kategori']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="sort" class="form-label">Urutkan</label>
                    <select name="sort" id="sort" class="form-select">
                        <option value="judul_asc" <?php echo ($sort_by == 'judul_asc') ? 'selected' : ''; ?>>Judul (A-Z)</option>
                        <option value="populer_desc" <?php echo ($sort_by == 'populer_desc') ? 'selected' : ''; ?>>Paling Populer</option>
                        <option value="rating_desc" <?php echo ($sort_by == 'rating_desc') ? 'selected' : ''; ?>>Rating Tertinggi</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Cari</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
    <?php
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $cover_path = BASE_URL . '/uploads/cover_buku/' . ($row['cover_file'] && file_exists(__DIR__.'/../uploads/cover_buku/'.$row['cover_file']) ? htmlspecialchars($row['cover_file']) : 'default.png');
    ?>
            <div class="col">
                <div class="card h-100">
                    <a href="detail.php?id=<?php echo $row['id_buku']; ?>" class="text-decoration-none">
                        <img src="<?php echo $cover_path; ?>" class="card-img-top" alt="Cover <?php echo htmlspecialchars($row['judul']); ?>" style="height: 250px; object-fit: cover;">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title fs-6"><?php echo htmlspecialchars($row['judul']); ?></h5>
                        <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($row['pengarang']); ?></p>
                        <?php if (!empty($row['isbn'])): ?>
                            <p class="card-text text-muted small">ISBN: <?php echo htmlspecialchars($row['isbn']); ?></p>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div>
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="fa-star fa-xs <?php echo $i <= $row['avg_rating'] ? 'fas text-warning' : 'far text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-1 small">(<?php echo round($row['avg_rating'], 1); ?>)</span>
                            </div>
                            <span class="status-badge <?php echo $row['stok_tersedia'] > 0 ? 'status-badge--approved' : 'status-badge--rejected'; ?>">
                                <?php echo $row['stok_tersedia'] > 0 ? 'Tersedia' : 'Dipinjam'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-top-0">
                         <a href="detail.php?id=<?php echo $row['id_buku']; ?>" class="btn btn-sm btn-outline-primary w-100">Lihat Detail</a>
                    </div>
                </div>
            </div>
    <?php
        }
    } else {
        echo '<div class="col-12"><div class="alert alert-warning text-center">Tidak ada buku yang cocok dengan kriteria pencarian Anda.</div></div>';
    }
    ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
