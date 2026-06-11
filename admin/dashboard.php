<?php
require_once '../config.php';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Dashboard Admin';

// Get recent books added (last 30 days)
$recent_books_sql = "SELECT b.*,
                          (SELECT COUNT(*) FROM peminjaman_buku pb WHERE pb.id_buku = b.id_buku) as total_dipinjam
                   FROM buku b
                   WHERE b.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
                   ORDER BY b.created_at DESC
                   LIMIT 10";
$recent_books = $conn->query($recent_books_sql);

// Get recent rooms added (last 30 days)
$recent_rooms_sql = "SELECT r.*,
                          COUNT(br.id_booking) as total_booking
                   FROM ruang_diskusi r
                   LEFT JOIN booking_ruang br ON r.id_ruang = br.id_ruang
                   WHERE r.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
                   GROUP BY r.id_ruang
                   ORDER BY r.created_at DESC
                   LIMIT 10";

// Check if created_at column exists
$created_at_column = db_column_exists($conn, 'buku', 'created_at') ? 'created_at' : 'id_buku';
$room_created_column = db_column_exists($conn, 'ruang_diskusi', 'created_at') ? 'created_at' : 'id_ruang';

// Update query based on available columns
if ($created_at_column === 'id_buku') {
    $recent_books_sql = "SELECT b.*,
                          (SELECT COUNT(*) FROM peminjaman_buku pb WHERE pb.id_buku = b.id_buku) as total_dipinjam
                   FROM buku b
                   ORDER BY b.id_buku DESC
                   LIMIT 10";
}

if ($room_created_column === 'id_ruang') {
    $recent_rooms_sql = "SELECT r.*,
                          COUNT(br.id_booking) as total_booking
                   FROM ruang_diskusi r
                   LEFT JOIN booking_ruang br ON r.id_ruang = br.id_ruang
                   GROUP BY r.id_ruang
                   ORDER BY r.id_ruang DESC
                   LIMIT 10";
}

$recent_books = $conn->query($recent_books_sql);
$recent_rooms = $conn->query($recent_rooms_sql);

// Get statistics
$total_books_sql = "SELECT COUNT(*) as total FROM buku";
$total_books_result = $conn->query($total_books_sql);
$total_books = $total_books_result ? $total_books_result->fetch_assoc()['total'] : 0;

$total_rooms_sql = "SELECT COUNT(*) as total FROM ruang_diskusi";
$total_rooms_result = $conn->query($total_rooms_sql);
$total_rooms = $total_rooms_result ? $total_rooms_result->fetch_assoc()['total'] : 0;

$total_members_sql = "SELECT COUNT(*) as total FROM anggota";
$total_members_result = $conn->query($total_members_sql);
$total_members = $total_members_result ? $total_members_result->fetch_assoc()['total'] : 0;

// Get active borrowings
$active_borrowings_sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE status = 'Dipinjam'";
$active_borrowings_result = $conn->query($active_borrowings_sql);
$active_borrowings = $active_borrowings_result ? $active_borrowings_result->fetch_assoc()['total'] : 0;

// Get pending room bookings
$pending_bookings_sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Pending'";
$pending_bookings_result = $conn->query($pending_bookings_sql);
$pending_bookings = $pending_bookings_result ? $pending_bookings_result->fetch_assoc()['total'] : 0;

// Determine columns for display
$penulis_column = buku_column_optional($conn, 'pengarang', ['penulis', 'author']);
$stok_column = buku_column_optional($conn, 'jumlah_eksemplar', ['jumlah', 'stok', 'stock']);
$cover_column = buku_column_optional($conn, 'cover_file', ['cover', 'gambar', 'photo']);
$foto_column = db_column_exists($conn, 'ruang_diskusi', 'foto') ? 'foto' : null;
$kapasitas_column = db_column_exists($conn, 'ruang_diskusi', 'kapasitas') ? 'kapasitas' : null;
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-indigo-600 to-purple-700 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Dashboard Admin</h1>
                <p class="text-purple-100">Ringkasan aktivitas perpustakaan dan penambahan terbaru</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <div class="text-right">
                    <div class="text-sm text-purple-100 mb-1">Admin Online</div>
                    <div class="text-lg font-semibold"><?php echo htmlspecialchars($_SESSION['admin']['username'] ?? 'Admin'); ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon blue">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_books; ?>">0</h3>
                    <p>Total Buku</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon green">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_rooms; ?>">0</h3>
                    <p>Total Ruang</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon yellow">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_members; ?>">0</h3>
                    <p>Total Anggota</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon red">
                    <i class="fas fa-book-reader"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $active_borrowings; ?>">0</h3>
                    <p>Peminjaman Aktif</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="500">
                <div class="stat-icon orange">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $pending_bookings; ?>">0</h3>
                    <p>Booking Pending</p>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="600">
                <div class="stat-icon purple">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="100">0</h3>
                    <p>Persentase Tersedia</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Activity Section -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Books Added -->
            <div data-aos="fade-up" data-aos-delay="700">
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-blue-600 text-white px-6 py-4">
                        <h2 class="text-xl font-semibold flex items-center">
                            <i class="fas fa-book mr-2"></i>
                            Buku Baru Ditambahkan
                        </h2>
                    </div>
                    <div class="p-6">
                        <?php if ($recent_books && $recent_books->num_rows > 0): ?>
                            <div class="space-y-4">
                                <?php while ($book = $recent_books->fetch_assoc()): ?>
                                    <div class="flex items-center space-x-4 p-3 border rounded-lg hover:bg-gray-50 transition">
                                        <!-- Book Cover -->
                                        <div class="flex-shrink-0">
                                            <?php
                                            $cover_name = $cover_column ? ($book[$cover_column] ?? 'default-book.png') : 'default-book.png';
                                            $cover_path = BASE_URL . 'uploads/cover_buku/' . $cover_name;
                                            if (!file_exists(__DIR__ . '/../uploads/cover_buku/' . $cover_name)) {
                                                $cover_path = BASE_URL . 'assets/images/' . $cover_name;
                                            }
                                            ?>
                                            <img src="<?php echo $cover_path; ?>"
                                                 alt="<?php echo htmlspecialchars($book['judul']); ?>"
                                                 class="w-12 h-16 object-cover rounded border border-gray-200">
                                        </div>

                                        <!-- Book Details -->
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-medium text-gray-900 truncate"><?php echo htmlspecialchars($book['judul']); ?></h4>
                                            <p class="text-sm text-gray-600 truncate">
                                                oleh: <?php echo htmlspecialchars($book[$penulis_column] ?? 'Penulis tidak diketahui'); ?>
                                            </p>
                                            <?php if (isset($book[$stok_column])): ?>
                                                <p class="text-xs text-blue-600">
                                                    Stok: <?php echo (int)$book[$stok_column]; ?> eksemplar
                                                </p>
                                            <?php endif; ?>
                                            <?php if (isset($book['total_dipinjam']) && $book['total_dipinjam'] > 0): ?>
                                                <p class="text-xs text-green-600">
                                                    Dipinjam: <?php echo (int)$book['total_dipinjam']; ?> kali
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- View Button -->
                                        <div class="flex-shrink-0">
                                            <a href="kelola_buku.php" class="btn btn-outline btn-sm">
                                                <i class="fas fa-eye mr-1"></i>Lihat
                                            </a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>

                            <div class="mt-4 text-center">
                                <a href="kelola_buku.php" class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Kelola Semua Buku
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-600 mb-2">Belum Ada Buku Baru</h3>
                                <p class="text-gray-500 mb-4">
                                    Belum ada buku yang ditambahkan dalam 30 hari terakhir.
                                </p>
                                <a href="kelola_buku.php" class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Tambah Buku Pertama
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Rooms Added -->
            <div data-aos="fade-up" data-aos-delay="800">
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-purple-600 text-white px-6 py-4">
                        <h2 class="text-xl font-semibold flex items-center">
                            <i class="fas fa-door-open mr-2"></i>
                            Ruang Baru Ditambahkan
                        </h2>
                    </div>
                    <div class="p-6">
                        <?php if ($recent_rooms && $recent_rooms->num_rows > 0): ?>
                            <div class="space-y-4">
                                <?php while ($room = $recent_rooms->fetch_assoc()): ?>
                                    <div class="flex items-center space-x-4 p-3 border rounded-lg hover:bg-gray-50 transition">
                                        <!-- Room Icon/Image -->
                                        <div class="flex-shrink-0">
                                            <?php
                                            $room_image = get_room_image_url($room);
                                            ?>
                                            <img src="<?php echo $room_image; ?>"
                                                 alt="<?php echo htmlspecialchars($room['nama_ruang']); ?>"
                                                 class="w-16 h-12 object-cover rounded border border-gray-200">
                                        </div>

                                        <!-- Room Details -->
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-medium text-gray-900 truncate"><?php echo htmlspecialchars($room['nama_ruang']); ?></h4>
                                            <?php if ($kapasitas_column && isset($room[$kapasitas_column])): ?>
                                                <p class="text-sm text-gray-600">
                                                    Kapasitas: <?php echo (int)$room[$kapasitas_column]; ?> orang
                                                </p>
                                            <?php endif; ?>
                                            <?php if (isset($room['total_booking']) && $room['total_booking'] > 0): ?>
                                                <p class="text-xs text-purple-600">
                                                    Booking: <?php echo (int)$room['total_booking']; ?> kali
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- View Button -->
                                        <div class="flex-shrink-0">
                                            <a href="kelola_ruang.php" class="btn btn-outline btn-sm">
                                                <i class="fas fa-eye mr-1"></i>Lihat
                                            </a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>

                            <div class="mt-4 text-center">
                                <a href="kelola_ruang.php" class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Kelola Semua Ruang
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-door-open text-4xl text-gray-300 mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-600 mb-2">Belum Ada Ruang Baru</h3>
                                <p class="text-gray-500 mb-4">
                                    Belum ada ruang yang ditambahkan dalam 30 hari terakhir.
                                </p>
                                <a href="kelola_ruang.php" and class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Tambah Ruang Pertama
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-8">
            <div class="bg-white rounded-lg shadow-md p-6" data-aos="fade-up" data-aos-delay="900">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-rocket mr-2 text-blue-600"></i>
                    Aksi Cepat
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="kelola_buku.php" class="action-card">
                        <div class="action-icon blue">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="action-text">
                            <h4 class="font-medium">Tambah Buku</h4>
                            <p class="text-sm text-gray-600">Tambah buku baru ke koleksi</p>
                        </div>
                    </a>

                    <a href="kelola_ruang.php" class="action-card">
                        <div class="action-icon purple">
                            <i class="fas fa-door-open"></i>
                        </div>
                        <div class="action-text">
                            <h4 class="font-medium">Tambah Ruang</h4>
                            <p class="text-sm text-gray-600">Tambah ruang diskusi baru</p>
                        </div>
                    </a>

                    <a href="laporan_peminjaman.php" class="action-card">
                        <div class="action-icon green">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div class="action-text">
                            <h4 class="font-medium">Laporan Peminjaman</h4>
                            <p class="text-sm text-gray-600">Lihat laporan peminjaman buku</p>
                        </div>
                    </a>

                    <a href="laporan_booking.php" class="action-card">
                        <div class="action-icon orange">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="action-text">
                            <h4 class="font-medium">Laporan Booking</h4>
                            <p class="text-sm text-gray-600">Lihat laporan booking ruang</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<!-- Dashboard Styles -->
<style>
.action-card {
    @apply flex items-center p-4 bg-white border border-gray-200 rounded-lg hover:shadow-md hover:border-blue-300 transition-all duration-200;
}

.action-icon {
    @apply w-12 h-12 rounded-lg flex items-center justify-center text-white mr-4;
}

.action-text h4 {
    @apply text-gray-900 mb-1;
}

.action-text p {
    @apply text-sm text-gray-600;
}

/* Animation for numbers */
@keyframes countUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-number {
    animation: countUp 0.6s ease-out;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animate statistics numbers
    const counters = document.querySelectorAll('.animate-number');
    const speed = 200;

    counters.forEach(counter => {
        const target = +counter.getAttribute('data-target');
        const increment = target / speed;

        const updateCounter = () => {
            const value = +counter.innerText;
            if (value < target) {
                counter.innerText = Math.ceil(value + increment);
                setTimeout(updateCounter, 1);
            } else {
                counter.innerText = target.toLocaleString();
            }
        };

        updateCounter();
    });
});
</script>