<?php
require_once '../config.php';

/**
 * Run a dashboard query while ignoring missing tables or other SQL issues.
 */
function run_safe_query(mysqli $conn, string $sql)
{
    try {
        return $conn->query($sql);
    } catch (mysqli_sql_exception $e) {
        error_log("Dashboard query failed: " . $e->getMessage());
        return false;
    }
}

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Dashboard Admin';

// Get statistics
$total_anggota = 0;
$total_buku = 0;
$total_peminjaman = 0;
$total_booking = 0;
$active_peminjaman = 0;
$pending_booking = 0;
$total_denda = 0;

// Get total anggota
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM anggota");
if ($result) $total_anggota = $result->fetch_assoc()['total'];

// Get total buku
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM buku");
if ($result) $total_buku = $result->fetch_assoc()['total'];

// Get total peminjaman
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM peminjaman_buku");
if ($result) $total_peminjaman = $result->fetch_assoc()['total'];

// Get active peminjaman
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM peminjaman_buku WHERE status = 'Dipinjam'");
if ($result) $active_peminjaman = $result->fetch_assoc()['total'];

// Get total booking
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM booking_ruang");
if ($result) $total_booking = $result->fetch_assoc()['total'];

// Get pending booking
$result = run_safe_query($conn, "SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Pending'");
if ($result) $pending_booking = $result->fetch_assoc()['total'];

// Get total denda
$result = run_safe_query($conn, "SELECT SUM(denda) as total FROM peminjaman_buku WHERE status = 'Dikembalikan'");
if ($result) {
    $row = $result->fetch_assoc();
    $total_denda = $row['total'] ?: 0;
}

// Get recent activities
$recent_activities = [];
$result = run_safe_query($conn, "SELECT * FROM aktivitas ORDER BY tanggal DESC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Get recent peminjaman
$recent_peminjaman = [];
$result = run_safe_query($conn, "SELECT pb.*, a.nama as nama_anggota, b.judul FROM peminjaman_buku pb 
                        JOIN anggota a ON pb.id_anggota = a.id_anggota 
                        JOIN buku b ON pb.id_buku = b.id_buku 
                        ORDER BY pb.created_at DESC LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_peminjaman[] = $row;
    }
}

// Get pending bookings
$pending_bookings = [];
$result = run_safe_query($conn, "SELECT br.*, a.nama as nama_anggota, rd.nama_ruang FROM booking_ruang br 
                        JOIN anggota a ON br.id_anggota = a.id_anggota 
                        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
                        WHERE br.status = 'Pending' 
                        ORDER BY br.created_at DESC LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pending_bookings[] = $row;
    }
}

// Get popular books
$popular_books = [];
$result = run_safe_query($conn, "SELECT b.*, COUNT(pb.id_buku) as dipinjam_count FROM buku b 
                        LEFT JOIN peminjaman_buku pb ON b.id_buku = pb.id_buku 
                        GROUP BY b.id_buku 
                        ORDER BY dipinjam_count DESC, b.judul ASC 
                        LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $popular_books[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Welcome Section -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Dashboard Admin</h1>
                <p class="text-blue-100">Kelola seluruh sistem perpustakaan dengan mudah</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <div class="flex items-center space-x-4">
                    <img src="<?php echo get_avatar_url($_SESSION['admin']['foto'] ?? null, $_SESSION['admin']['nama'] ?? 'Admin'); ?>" 
                         alt="Admin" class="w-16 h-16 rounded-full border-3 border-white">
                    <div>
                        <p class="font-semibold">
                            <?php echo isset($_SESSION['admin']['nama']) ? htmlspecialchars($_SESSION['admin']['nama']) : 'Admin'; ?>
                        </p>
                        <p class="text-blue-100 text-sm">Administrator</p>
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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_anggota; ?>">0</h3>
                    <p>Total Anggota</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon success">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_buku; ?>">0</h3>
                    <p>Total Buku</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon warning">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $active_peminjaman; ?>">0</h3>
                    <p>Peminjaman Aktif</p>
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
        
        <!-- Second Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="500">
                <div class="stat-icon info">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_peminjaman; ?>">0</h3>
                    <p>Total Peminjaman</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="600">
                <div class="stat-icon purple">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_booking; ?>">0</h3>
                    <p>Total Booking</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="700">
                <div class="stat-icon success">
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

<!-- Quick Actions -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6" data-aos="fade-up">Aksi Cepat</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <a href="<?php echo BASE_URL; ?>admin/kelola_anggota.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="100">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                        <i class="fas fa-users text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Kelola Anggota</h3>
                        <p class="text-sm text-gray-600">Tambah/Edit anggota</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>admin/kelola_buku.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="200">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition-colors">
                        <i class="fas fa-book text-green-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Kelola Buku</h3>
                        <p class="text-sm text-gray-600">Tambah/Edit buku</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>admin/peminjaman.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="300">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center group-hover:bg-yellow-200 transition-colors">
                        <i class="fas fa-exchange-alt text-yellow-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Peminjaman</h3>
                        <p class="text-sm text-gray-600">Kelola peminjaman</p>
                    </div>
                </div>
            </a>
            
            <a href="<?php echo BASE_URL; ?>admin/booking_list.php" 
               class="card hover:shadow-lg transition-all duration-300 group" data-aos="fade-up" data-aos-delay="400">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center group-hover:bg-purple-200 transition-colors">
                        <i class="fas fa-calendar-check text-purple-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold">Booking Ruang</h3>
                        <p class="text-sm text-gray-600">Kelola booking</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- Dashboard Content -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Recent Activities -->
            <div class="lg:col-span-2" data-aos="fade-right">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Aktivitas Terbaru</h3>
                        <a href="#" class="text-blue-600 hover:text-blue-800 text-sm">Lihat Semua ?</a>
                    </div>
                    
                    <div class="space-y-4">
                        <?php if (!empty($recent_activities)): ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg">
                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-info text-blue-600 text-xs"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-800"><?php echo htmlspecialchars($activity['detail']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo format_datetime($activity['tanggal']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-history text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada aktivitas</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div data-aos="fade-left">
                <!-- Pending Bookings -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h3 class="card-title">Booking Pending</h3>
                        <a href="<?php echo BASE_URL; ?>admin/booking_list.php?status=Pending" 
                           class="text-blue-600 hover:text-blue-800 text-sm">Lihat Semua ?</a>
                    </div>
                    
                    <?php if (!empty($pending_bookings)): ?>
                        <div class="space-y-3">
                            <?php foreach ($pending_bookings as $booking): ?>
                                <div class="p-3 bg-yellow-50 rounded-lg">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($booking['nama_anggota']); ?></p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo format_date($booking['tanggal']); ?> &bull; <?php echo $booking['jam_mulai']; ?>
                                            </p>
                                        </div>
                                        <div class="flex space-x-1">
                                            <button onclick="approveBooking(<?php echo $booking['id_booking']; ?>)" 
                                                    class="btn btn-success btn-xs" title="Setujui">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button onclick="rejectBooking(<?php echo $booking['id_booking']; ?>)" 
                                                    class="btn btn-danger btn-xs" title="Tolak">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-gray-500">Tidak ada booking pending</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Popular Books -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Buku Populer</h3>
                        <a href="<?php echo BASE_URL; ?>admin/kelola_buku.php" 
                           class="text-blue-600 hover:text-blue-800 text-sm">Kelola ?</a>
                    </div>
                    
                    <?php if (!empty($popular_books)): ?>
                        <div class="space-y-3">
                            <?php foreach ($popular_books as $book): ?>
                                <div class="flex items-center space-x-3">
                                    <img src="<?php echo get_book_cover_url($book); ?>"
                                         alt="<?php echo htmlspecialchars($book['judul'] ?? 'Buku Tanpa Judul'); ?>"
                                         class="w-10 h-14 object-cover rounded"
                                         onerror="this.src='<?php echo BASE_URL; ?>assets/images/default-book.png'">
                                    <div class="flex-1">
                                        <h4 class="font-medium text-gray-800 text-sm">
                                            <?php echo htmlspecialchars($book['judul'] ?? 'Buku Tanpa Judul'); ?>
                                        </h4>
                                        <p class="text-xs text-gray-500">
                                            <?php echo isset($book['dipinjam_count']) ? (int)$book['dipinjam_count'] : 0; ?>x dipinjam
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-gray-500">Belum ada data</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<script>
function approveBooking(id) {
    showAlert.confirm(
        'Setujui Booking',
        'Apakah Anda yakin ingin menyetujui booking ini?',
        function() {
            updateBookingStatus(id, 'Disetujui');
        },
        'Ya, Setujui',
        'Batal'
    );
}

function rejectBooking(id) {
    Swal.fire({
        title: 'Tolak Booking',
        input: 'textarea',
        inputLabel: 'Alasan penolakan',
        inputPlaceholder: 'Masukkan alasan penolakan...',
        inputAttributes: {
            'aria-label': 'Alasan penolakan'
        },
        showCancelButton: true,
        confirmButtonText: 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        preConfirm: (reason) => {
            if (!reason) {
                Swal.showValidationMessage('Alasan penolakan wajib diisi');
                return false;
            }
            return reason;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            updateBookingStatus(id, 'Ditolak', result.value);
        }
    });
}

function updateBookingStatus(id, status, reason = '') {
    showAlert.loading('Memproses', 'Mohon tunggu...');
    
    fetch('<?php echo BASE_URL; ?>api/update_booking.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `id=${id}&status=${status}&reason=${encodeURIComponent(reason)}`
    })
    .then(response => response.json())
    .then(data => {
        showAlert.close();
        
        if (data.success) {
            showAlert.success('Berhasil', data.message);
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showAlert.error('Error', data.message);
        }
    })
    .catch(error => {
        showAlert.close();
        showAlert.error('Error', 'Terjadi kesalahan. Silakan coba lagi.');
    });
}
</script>
