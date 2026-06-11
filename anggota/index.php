<?php
require_once '../config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

$page_title = 'Dashboard Member';
$member_id = $_SESSION['anggota']['id_anggota'];
$penulis_column_books = buku_column_optional($conn, 'penulis', ['pengarang']);
$stok_column_books = buku_column_optional($conn, 'stok', ['jumlah_eksemplar', 'jumlah']);
$kategori_column_books = buku_column_optional($conn, 'kategori', ['kategori_buku']);

// Get member statistics
$total_peminjaman = 0;
$active_peminjaman = 0;
$total_booking = 0;
$pending_booking = 0;

// Get total peminjaman
$sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$total_peminjaman = $result->fetch_assoc()['total'];

// Get active peminjaman
$sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dipinjam'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$active_peminjaman = $result->fetch_assoc()['total'];

// Get total booking
$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$total_booking = $result->fetch_assoc()['total'];

// Get pending booking
$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ? AND status = 'Pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$pending_booking = $result->fetch_assoc()['total'];

// Get recent peminjaman
$recent_peminjaman = [];
$recent_penulis_column = buku_column_optional($conn, 'penulis', ['pengarang']);
$penulis_select = $recent_penulis_column ? "b.{$recent_penulis_column} as penulis" : "'' as penulis";
$sql = "SELECT pb.*, b.judul, {$penulis_select} FROM peminjaman_buku pb
        JOIN buku b ON pb.id_buku = b.id_buku
        WHERE pb.id_anggota = ? ORDER BY pb.created_at DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_peminjaman[] = $row;
}

// Get recent booking
$recent_booking = [];
$sql = "SELECT br.*, rd.nama_ruang FROM booking_ruang br 
        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
        WHERE br.id_anggota = ? ORDER BY br.created_at DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_booking[] = $row;
}

// Get latest books
$latest_books = [];
$result = $conn->query("SELECT * FROM buku ORDER BY created_at DESC LIMIT 6");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $latest_books[] = normalize_book_fields($row, $penulis_column_books, $stok_column_books, $kategori_column_books);
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Welcome Section -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">
                    Selamat Datang, <?php echo htmlspecialchars($_SESSION['anggota']['nama']); ?>!
                </h1>
                <p class="text-blue-100">
                    Kelola peminjaman dan booking ruang Anda dengan mudah
                </p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <div class="flex items-center space-x-4">
                    <img src="<?php echo get_avatar_url($_SESSION['anggota']['foto'] ?? null, $_SESSION['anggota']['nama'] ?? 'Member'); ?>" 
                         alt="Profile" class="w-16 h-16 rounded-full border-3 border-white object-cover">
                    <div>
                        <p class="font-semibold"><?php echo htmlspecialchars($_SESSION['anggota']['nama']); ?></p>
                        <p class="text-blue-100 text-sm"><?php echo htmlspecialchars($_SESSION['anggota']['email']); ?></p>
                    </div>
                </div>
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
                    <i class="fas fa-book"></i>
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
                    <h3 class="animate-number" data-target="<?php echo $active_peminjaman; ?>">0</h3>
                    <p>Sedang Dipinjam</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_booking; ?>">0</h3>
                    <p>Total Booking</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon danger">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $pending_booking; ?>">0</h3>
                    <p>Booking Pending</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Actions -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6" data-aos="fade-up">Aksi Cepat</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <a href="<?php echo BASE_URL; ?>katalog.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="100">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                        <i class="fas fa-book text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Pinjam Buku</h3>
                        <p class="text-sm text-gray-600">Jelajahi katalog</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>anggota/peminjaman_saya.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="200">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center group-hover:bg-yellow-200 transition-colors">
                        <i class="fas fa-book-open text-yellow-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Peminjaman Saya</h3>
                        <p class="text-sm text-gray-600">Lihat status buku</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="300">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                        <i class="fas fa-door-open text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Pesan Ruang</h3>
                        <p class="text-sm text-gray-600">Booking ruang diskusi</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>anggota/profil.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="400">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition-colors">
                        <i class="fas fa-user text-green-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Profil Saya</h3>
                        <p class="text-sm text-gray-600">Edit profil</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- Recent Activities -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Peminjaman -->
            <div data-aos="fade-right">
                <div class="card-header">
                    <h3 class="card-title">Peminjaman Terbaru</h3>
                    <a href="<?php echo BASE_URL; ?>anggota/peminjaman_saya.php" class="text-blue-600 hover:text-blue-800 text-sm">
                        Lihat Semua &rarr;
                    </a>
                </div>
                
                <div class="card">
                    <?php if (!empty($recent_peminjaman)): ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_peminjaman as $pinjam): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($pinjam['judul']); ?></h4>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($pinjam['penulis']); ?></p>
                                        <p class="text-xs text-gray-500">Pinjam: <?php echo format_date($pinjam['tgl_pinjam']); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <?php if ($pinjam['status'] == 'Dipinjam'): ?>
                                            <span class="status-badge status-badge--pending">Dipinjam</span>
                                        <?php else: ?>
                                            <span class="status-badge status-badge--approved">Dikembalikan</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-book text-4xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500">Belum ada riwayat peminjaman</p>
                            <a href="<?php echo BASE_URL; ?>katalog.php" class="btn btn-primary btn-sm mt-3">
                                Pinjam Buku Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Booking -->
            <div data-aos="fade-left">
                <div class="card-header">
                    <h3 class="card-title">Booking Terbaru</h3>
                    <a href="<?php echo BASE_URL; ?>anggota/booking_saya.php" class="text-blue-600 hover:text-blue-800 text-sm">
                        Lihat Semua &rarr;
                    </a>
                </div>
                
                <div class="card">
                    <?php if (!empty($recent_booking)): ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_booking as $booking): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                        <p class="text-sm text-gray-600"><?php echo format_date($booking['tanggal']); ?></p>
                                        <p class="text-xs text-gray-500">
                                            <?php echo $booking['jam_mulai']; ?> - <?php echo $booking['jam_selesai']; ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <?php
                                        $statusValue = trim((string)($booking['status'] ?? ''));
                                        $rawStatus = strtoupper($statusValue);
                                        $statusClass = 'status-badge--done';
                                        $statusLabel = $statusValue !== '' ? $statusValue : 'Status';

                                        switch ($rawStatus) {
                                            case 'DISETUJUI':
                                                $statusClass = 'status-badge--approved';
                                                $statusLabel = 'DISETUJUI';
                                                break;
                                            case 'DITOLAK':
                                                $statusClass = 'status-badge--rejected';
                                                $statusLabel = 'DITOLAK';
                                                break;
                                            case 'PENDING':
                                                $statusClass = 'status-badge--pending';
                                                $statusLabel = 'Pending';
                                                break;
                                            case 'SELESAI':
                                                $statusClass = 'status-badge--done';
                                                $statusLabel = 'SELESAI';
                                                break;
                                            default:
                                                if ($statusValue === 'Disetujui') {
                                                    $statusClass = 'status-badge--approved';
                                                    $statusLabel = 'DISETUJUI';
                                                } elseif ($statusValue === 'Ditolak') {
                                                    $statusClass = 'status-badge--rejected';
                                                    $statusLabel = 'DITOLAK';
                                                } elseif ($statusValue === 'Pending') {
                                                    $statusClass = 'status-badge--pending';
                                                    $statusLabel = 'Pending';
                                                } elseif ($statusValue === 'Selesai') {
                                                    $statusClass = 'status-badge--done';
                                                    $statusLabel = 'SELESAI';
                                                } else {
                                                    $statusLabel = ucwords(strtolower($statusValue));
                                                }
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-calendar text-4xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500">Belum ada riwayat booking</p>
                            <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="btn btn-primary btn-sm mt-3">
                                Pesan Ruang Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Books -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-semibold text-gray-800" data-aos="fade-up">Buku Terbaru</h2>
            <a href="<?php echo BASE_URL; ?>katalog.php" class="text-blue-600 hover:text-blue-800" data-aos="fade-up">
                Lihat Semua &rarr;
            </a>
        </div>
        
        <div class="book-grid">
            <?php foreach ($latest_books as $index => $book): ?>
                <?php
                $cover_url = htmlspecialchars(get_book_cover_url($book), ENT_QUOTES, 'UTF-8');
                $judul_card = htmlspecialchars($book['judul'] ?? 'Tanpa Judul', ENT_QUOTES, 'UTF-8');
                $penulis_card = htmlspecialchars($book['penulis'] ?? 'Penulis tidak tersedia', ENT_QUOTES, 'UTF-8');
                $kategori_card = htmlspecialchars($book['kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8');
                $stok_card = isset($book['stok']) ? (int)$book['stok'] : 0;
                ?>
                <div class="book-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                    <img src="<?php echo $cover_url; ?>"
                         alt="<?php echo $judul_card; ?>"
                         class="book-cover">
                    <div class="book-info">
                        <h3 class="book-title"><?php echo $judul_card; ?></h3>
                        <p class="book-author">by <?php echo $penulis_card; ?></p>
                        <span class="book-category"><?php echo $kategori_card; ?></span>
                        <div class="mt-3 space-y-1">
                            <span class="text-sm text-gray-500 block">Stok: <?php echo $stok_card; ?></span>
                            <span class="text-xs text-blue-600 bg-blue-50 px-2 py-1 rounded">
                                Hubungi admin untuk peminjaman buku ini.
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
