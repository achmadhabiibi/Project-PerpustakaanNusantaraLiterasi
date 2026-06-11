<?php
require_once '../config.php';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Daftar Booking Ruang';

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id_booking = (int)$_POST['id_booking'];
    
    if ($action == 'approve') {
        $sql = "UPDATE booking_ruang SET status = 'Disetujui' WHERE id_booking = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_booking);
        
        if ($stmt->execute()) {
            log_activity('Setujui Booking', "Admin menyetujui booking ID: $id_booking");
            $_SESSION['flash_message'] = "Booking berhasil disetujui!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'Gagal menyetujui booking!';
            $_SESSION['flash_type'] = 'error';
        }
    } elseif ($action == 'reject') {
        $alasan_penolakan = clean_input($_POST['alasan_penolakan']);
        
        if (empty($alasan_penolakan)) {
            $_SESSION['flash_message'] = 'Alasan penolakan wajib diisi!';
            $_SESSION['flash_type'] = 'error';
        } else {
            $sql = "UPDATE booking_ruang SET status = 'Ditolak', alasan_penolakan = ? WHERE id_booking = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $alasan_penolakan, $id_booking);
            
            if ($stmt->execute()) {
                log_activity('Tolak Booking', "Admin menolak booking ID: $id_booking");
                $_SESSION['flash_message'] = 'Booking berhasil ditolak!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Gagal menolak booking!';
                $_SESSION['flash_type'] = 'error';
            }
        }
    } elseif ($action == 'selesai') {
        $sql = "UPDATE booking_ruang SET status = 'Selesai' WHERE id_booking = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_booking);
        
        if ($stmt->execute()) {
            log_activity('Selesaikan Booking', "Admin menyelesaikan booking ID: $id_booking");
            $_SESSION['flash_message'] = 'Booking berhasil diselesaikan!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'Gagal menyelesaikan booking!';
            $_SESSION['flash_type'] = 'error';
        }
    }
    
    redirect('admin/booking_list.php');
}

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$id_ruang = isset($_GET['id_ruang']) ? (int)$_GET['id_ruang'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "1=1";
$params = [];
$types = '';

if ($search) {
    $where_clause .= " AND (br.keterangan LIKE ? OR a.nama LIKE ? OR a.email LIKE ? OR rd.nama_ruang LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ssss';
}

if ($status) {
    $where_clause .= " AND br.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($id_ruang) {
    $where_clause .= " AND br.id_ruang = ?";
    $params[] = $id_ruang;
    $types .= 'i';
}

// Get total booking
$count_sql = "SELECT COUNT(*) as total FROM booking_ruang br 
               JOIN anggota a ON br.id_anggota = a.id_anggota 
               JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
               WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_params = $params;
    stmt_bind_params($stmt, $types, $count_params);
}
$stmt->execute();
$total_booking = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_booking / $limit);

// Get booking with pagination
$sql = "SELECT br.*, a.nama as nama_anggota, a.email as email_anggota, rd.nama_ruang, rd.kapasitas
        FROM booking_ruang br
        JOIN anggota a ON br.id_anggota = a.id_anggota
        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang
        WHERE $where_clause
        ORDER BY
            CASE
                WHEN br.status = 'Pending' THEN 0
                ELSE COALESCE(br.id_booking, 999999)
            END ASC,
            CASE
                WHEN br.status = 'Pending' THEN 1
                WHEN br.status = 'Disetujui' THEN 2
                WHEN br.status = 'Ditolak' THEN 3
                WHEN br.status = 'Selesai' THEN 4
                ELSE 5
            END,
            br.tanggal DESC, br.jam_mulai ASC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bindTypes = $types . 'ii';
$bindValues = array_merge($params, [$limit, $offset]);
$stmt_params = $bindValues;
stmt_bind_params($stmt, $bindTypes, $stmt_params);
$stmt->execute();
$booking_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_pending = 0;
$total_disetujui = 0;
$total_ditolak = 0;
$total_selesai = 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Pending'");
$stmt->execute();
$total_pending = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Disetujui'");
$stmt->execute();
$total_disetujui = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Ditolak'");
$stmt->execute();
$total_ditolak = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang WHERE status = 'Selesai'");
$stmt->execute();
$total_selesai = $stmt->get_result()->fetch_assoc()['total'];

// Get rooms for filter
$rooms = [];
$result = $conn->query("SELECT id_ruang, nama_ruang FROM ruang_diskusi ORDER BY nama_ruang");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
}

function resolve_status_badge_class(string $statusValue): array
{
    $value = trim($statusValue);
    if ($value === '') {
        return ['status-badge--done', 'Status'];
    }

    $normalized = strtoupper($value);
    $mapping = [
        'PENDING'   => ['status-badge--pending', 'Pending'],
        'DISETUJUI' => ['status-badge--approved', 'DISETUJUI'],
        'DITOLAK'   => ['status-badge--rejected', 'DITOLAK'],
        'CANCEL'    => ['status-badge--rejected', 'DITOLAK'],
        'SELESAI'   => ['status-badge--done', 'Selesai'],
        'DONE'      => ['status-badge--done', 'Selesai'],
        'FINISH'    => ['status-badge--done', 'Selesai'],
        'SUCCESS'   => ['status-badge--done', 'Selesai'],
    ];

    foreach ($mapping as $key => $data) {
        if ($normalized === $key || strpos($normalized, $key) !== false) {
            return $data;
        }
    }

    return ['status-badge--done', ucwords(strtolower($value))];
}
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Daftar Booking Ruang</h1>
                <p class="text-indigo-100">Kelola dan pantau semua booking ruang diskusi</p>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_pending; ?>">0</h3>
                    <p>Menunggu Konfirmasi</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_disetujui; ?>">0</h3>
                    <p>Disetujui</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_ditolak; ?>">0</h3>
                    <p>Ditolak</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon info">
                    <i class="fas fa-flag-checkered"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_selesai; ?>">0</h3>
                    <p>Selesai</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <div class="relative">
                    <input type="text" name="search" placeholder="Cari nama, email, atau keterangan..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="form-control pl-10">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <select name="id_ruang" class="form-control">
                    <option value="">Semua Ruang</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['id_ruang']; ?>" 
                                <?php echo $id_ruang == $room['id_ruang'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($room['nama_ruang']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>
                        Pending
                    </option>
                    <option value="Disetujui" <?php echo $status === 'Disetujui' ? 'selected' : ''; ?>>
                        Disetujui
                    </option>
                    <option value="Ditolak" <?php echo $status === 'Ditolak' ? 'selected' : ''; ?>>
                        Ditolak
                    </option>
                    <option value="Selesai" <?php echo $status === 'Selesai' ? 'selected' : ''; ?>>
                        Selesai
                    </option>
                </select>
            </div>
            
            <div class="md:col-span-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Cari Booking
                </button>
                <a href="booking_list.php" class="btn btn-outline ml-2">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
        
        <div class="mt-4 text-gray-600">
            Menampilkan <?php echo count($booking_list); ?> dari <?php echo $total_booking; ?> booking
        </div>
    </div>
</section>

<!-- Booking Table -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($booking_list)): ?>
            <!-- Pending Booking Section -->
            <?php
            $pending_bookings = array_filter($booking_list, function($booking) {
                return $booking['status'] === 'Pending';
            });
            
            $other_bookings = array_filter($booking_list, function($booking) {
                return $booking['status'] !== 'Pending';
            });
            ?>
            
            <?php if (!empty($pending_bookings)): ?>
                <div class="mb-8">
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mr-3"></i>
                            <h3 class="text-lg font-semibold text-yellow-800">Booking Menunggu Konfirmasi</h3>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead>
                                    <tr class="bg-yellow-100">
                                        <th>No. Urut</th>
                                        <th>Ruang</th>
                                        <th>Pemesan</th>
                                        <th>Tanggal</th>
                                        <th>Waktu</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pending_bookings as $index => $booking): ?>
                                        <tr class="bg-yellow-50 hover:bg-yellow-100" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                            <td>
                                                <span class="text-gray-500">-</span>
                                            </td>
                                            <td>
                                                <div>
                                                    <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                                    <p class="text-sm text-gray-600">Kapasitas: <?php echo $booking['kapasitas']; ?> orang</p>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <h4 class="font-medium"><?php echo htmlspecialchars($booking['nama_anggota']); ?></h4>
                                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($booking['email_anggota']); ?></p>
                                                </div>
                                            </td>
                                            <td><?php echo format_date($booking['tanggal']); ?></td>
                                            <td><?php echo $booking['jam_mulai']; ?> - <?php echo $booking['jam_selesai']; ?></td>
                                            <td>
                                                <span class="status-badge status-badge--pending" data-label="Pending">Pending</span>
                                            </td>
                                            <td>
                                                <div class="flex space-x-2">
                                                    <button onclick="showDetail(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-outline btn-sm" title="Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <button onclick="approveBooking(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-success btn-sm" title="Setujui">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button onclick="showRejectModal(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-danger btn-sm" title="Tolak">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Other Bookings Section -->
            <?php if (!empty($other_bookings)): ?>
                <div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Booking Lainnya</h3>
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Ruang</th>
                                    <th>Pemesan</th>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($other_bookings as $index => $booking): ?>
                                    <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                        <td><?php echo (int)$booking['id_booking']; ?></td>
                                        <td>
                                            <div>
                                                <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                                <p class="text-sm text-gray-600">Kapasitas: <?php echo $booking['kapasitas']; ?> orang</p>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <h4 class="font-medium"><?php echo htmlspecialchars($booking['nama_anggota']); ?></h4>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($booking['email_anggota']); ?></p>
                                            </div>
                                        </td>
                                        <td><?php echo format_date($booking['tanggal']); ?></td>
                                        <td><?php echo $booking['jam_mulai']; ?> - <?php echo $booking['jam_selesai']; ?></td>
                                        <td>
                                            <?php
                                            [$statusClass, $statusLabel] = resolve_status_badge_class((string)($booking['status'] ?? ''));
                                            ?>
                                            <span class="status-badge <?php echo $statusClass; ?>" data-label="<?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="flex space-x-2">
                                                <button onclick="showDetail(<?php echo $booking['id_booking']; ?>)"
                                                        class="btn btn-outline btn-sm" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if ($booking['status'] == 'Pending'): ?>
                                                    <button onclick="approveBooking(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-success btn-sm" title="Setujui">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button onclick="showRejectModal(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-danger btn-sm" title="Tolak">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php elseif ($booking['status'] == 'Disetujui'): ?>
                                                    <button onclick="confirmSelesai(<?php echo $booking['id_booking']; ?>)"
                                                            class="btn btn-info btn-sm" title="Selesaikan">
                                                        <i class="fas fa-flag-checkered"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-calendar-check text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Booking</h3>
                <p class="text-gray-500">
                    Belum ada data booking ruang.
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
            <h3 class="text-xl font-semibold">Detail Booking</h3>
            <button onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="detailContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Tolak Booking</h3>
            <button onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="rejectForm" method="POST">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id_booking" id="rejectId">
            
            <div class="mb-4">
                <label for="alasan_penolakan" class="form-label">Alasan Penolakan</label>
                <textarea id="alasan_penolakan" name="alasan_penolakan" required rows="4"
                          class="form-control" 
                          placeholder="Masukkan alasan penolakan booking..."></textarea>
            </div>
            
            <div class="flex space-x-3">
                <button type="submit" class="btn btn-danger flex-1">
                    <i class="fas fa-times mr-2"></i>Tolak Booking
                </button>
                <button type="button" onclick="closeRejectModal()" class="btn btn-outline flex-1">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function showDetail(id) {
    const detailContent = document.getElementById('detailContent');
    detailContent.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl"></i></div>';
    
    fetch('<?php echo BASE_URL; ?>api/get_booking_detail.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const booking = data.booking;
                let html = '<div class="space-y-4">';
                
                html += '<div class="grid grid-cols-2 gap-4">';
                html += '<div><strong>Ruang:</strong><br>' + booking.nama_ruang + '</div>';
                html += '<div><strong>Kapasitas:</strong><br>' + booking.kapasitas + ' orang</div>';
                html += '<div><strong>Pemesan:</strong><br>' + booking.nama_anggota + '<br>' + booking.email_anggota + '</div>';
                html += '<div><strong>Status:</strong><br>' + renderStatusBadge(booking.status) + '</div>';
                html += '</div>';
                
                html += '<div class="grid grid-cols-2 gap-4">';
                html += '<div><strong>Tanggal:</strong><br>' + formatDate(booking.tanggal) + '</div>';
                html += '<div><strong>Waktu:</strong><br>' + booking.jam_mulai + ' - ' + booking.jam_selesai + '</div>';
                html += '<div><strong>Dibuat:</strong><br>' + formatDateTime(booking.created_at) + '</div>';
                html += '</div>';
                
                if (booking.keterangan) {
                    html += '<div>';
                    html += '<strong>Keterangan:</strong>';
                    html += '<p class="text-gray-600 mt-1">' + booking.keterangan + '</p>';
                    html += '</div>';
                }
                
                if (booking.alasan_penolakan) {
                    html += '<div class="bg-red-50 p-3 rounded">';
                    html += '<p class="text-red-600"><strong>Alasan Penolakan:</strong> ' + booking.alasan_penolakan + '</p>';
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

function approveBooking(id) {
    showAlert.confirm(
        'Setujui Booking',
        'Apakah Anda yakin ingin menyetujui booking ini?',
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'approve';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id_booking';
            idInput.value = id;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        },
        'Ya, Setujui',
        'Batal'
    );
}

function showRejectModal(id) {
    document.getElementById('rejectId').value = id;
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
    document.getElementById('rejectForm').reset();
}

function confirmSelesai(id) {
    showAlert.confirm(
        'Selesaikan Booking',
        'Apakah Anda yakin ingin menyelesaikan booking ini?',
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'selesai';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id_booking';
            idInput.value = id;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        },
        'Ya, Selesaikan',
        'Batal'
    );
}

function renderStatusBadge(status) {
    const raw = (status || '').toString().trim();
    const normalized = raw.toUpperCase();
    let label = raw || 'Status';
    let modifier = 'done';

    if (normalized.includes('DISETUJUI')) {
        label = 'DISETUJUI';
        modifier = 'approved';
    } else if (normalized.includes('DITOLAK') || normalized.includes('CANCEL')) {
        label = 'DITOLAK';
        modifier = 'rejected';
    } else if (normalized.includes('PENDING')) {
        label = 'Pending';
        modifier = 'pending';
    } else if (
        normalized.includes('SELESAI') ||
        normalized.includes('DONE') ||
        normalized.includes('FINISH') ||
        normalized.includes('SUCCESS')
    ) {
        label = 'Selesai';
        modifier = 'done';
    } else if (label) {
        label = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
    }

    return '<span class="status-badge status-badge--' + modifier + '" data-label="' + label + '">' + label + '</span>';
}

function formatDate(dateString) {
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function formatDateTime(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

// Close modals when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDetailModal();
    }
});

document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectModal();
    }
});
</script>
