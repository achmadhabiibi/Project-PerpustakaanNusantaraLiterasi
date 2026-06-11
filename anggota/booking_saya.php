<?php
require_once '../config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

$page_title = 'Booking Saya';
$member_id = $_SESSION['anggota']['id_anggota'];

// Get filter parameters
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "br.id_anggota = ?";
$params = [$member_id];
$types = 'i';

if ($status) {
    $where_clause .= " AND br.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Get total booking
$count_sql = "SELECT COUNT(*) as total FROM booking_ruang br WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
$count_params = $params;
stmt_bind_params($stmt, $types, $count_params);
$stmt->execute();
$total_booking = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_booking / $limit);

// Get booking with pagination
$sql = "SELECT br.*, rd.nama_ruang, rd.kapasitas 
        FROM booking_ruang br 
        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
        WHERE $where_clause 
        ORDER BY br.created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';
$list_params = $params;
stmt_bind_params($stmt, $types, $list_params);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_pending = 0;
$total_disetujui = 0;
$total_ditolak = 0;
$total_selesai = 0;

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ? AND status = 'Pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_pending = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ? AND status = 'Disetujui'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_disetujui = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ? AND status = 'Ditolak'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_ditolak = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ? AND status = 'Selesai'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_selesai = $stmt->get_result()->fetch_assoc()['total'];
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Booking Saya</h1>
                <p class="text-blue-100">Kelola dan pantau status booking ruang diskusi Anda</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="btn bg-white text-blue-600 hover:bg-gray-100">
                    <i class="fas fa-plus mr-2"></i>Pesan Ruang Baru
                </a>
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
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_booking; ?>">0</h3>
                    <p>Total Booking</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_pending; ?>">0</h3>
                    <p>Menunggu Konfirmasi</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_disetujui; ?>">0</h3>
                    <p>Disetujui</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_ditolak; ?>">0</h3>
                    <p>Ditolak</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row justify-between items-center">
            <div class="flex flex-wrap gap-2 mb-4 md:mb-0">
                <a href="?status=" class="btn btn-sm <?php echo !$status ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-list mr-2"></i>Semua
                </a>
                <a href="?status=Pending" class="btn btn-sm <?php echo $status === 'Pending' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-clock mr-2"></i>Pending
                </a>
                <a href="?status=Disetujui" class="btn btn-sm <?php echo $status === 'Disetujui' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-check mr-2"></i>Disetujui
                </a>
                <a href="?status=Ditolak" class="btn btn-sm <?php echo $status === 'Ditolak' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-times mr-2"></i>Ditolak
                </a>
                <a href="?status=Selesai" class="btn btn-sm <?php echo $status === 'Selesai' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-flag-checkered mr-2"></i>Selesai
                </a>
            </div>
            
            <div class="relative">
                <input type="text" id="searchInput" placeholder="Cari ruang..." 
                       class="form-control pl-10" data-search-table="bookingTable">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
    </div>
</section>

<!-- Booking Table -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($bookings)): ?>
            <div class="overflow-x-auto">
                <table id="bookingTable" class="table">
                    <thead>
                        <tr>
                            <th>Ruang</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $index => $booking): ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td>
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                        <p class="text-sm text-gray-600">Kapasitas: <?php echo isset($booking['kapasitas']) ? (int)$booking['kapasitas'] : 0; ?> orang</p>
                                    </div>
                                </td>
                                <td><?php echo format_date($booking['tanggal']); ?></td>
                                <td>
                                    <?php echo $booking['jam_mulai']; ?> - <?php echo $booking['jam_selesai']; ?>
                                </td>
                                <td>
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
                                </td>
                                <td>
                                    <?php if ($booking['keterangan']): ?>
                                        <p class="text-sm text-gray-600 max-w-xs truncate" title="<?php echo htmlspecialchars($booking['keterangan']); ?>">
                                            <?php echo htmlspecialchars($booking['keterangan']); ?>
                                        </p>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex space-x-2">
                                        <button onclick="showDetail(<?php echo $booking['id_booking']; ?>)" 
                                                class="btn btn-outline btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($booking['status'] == 'Pending'): ?>
                                            <button onclick="cancelBooking(<?php echo $booking['id_booking']; ?>)" 
                                                    class="btn btn-danger btn-sm" title="Batalkan">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php elseif ($booking['status'] == 'Disetujui'): ?>
                                            <button onclick="showSelesaiModal(<?php echo $booking['id_booking']; ?>)" 
                                                    class="btn btn-success btn-sm" title="Selesai">
                                                <i class="fas fa-check"></i>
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
                <i class="fas fa-calendar text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Booking</h3>
                <p class="text-gray-500 mb-6">
                    Anda belum pernah memesan ruang diskusi. Mulai pesan sekarang!
                </p>
                <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="btn btn-primary">
                    <i class="fas fa-door-open mr-2"></i>Pesan Ruang
                </a>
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

<!-- Selesai Modal -->
<div id="selesaiModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Konfirmasi Selesai</h3>
            <button onclick="closeSelesaiModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="selesaiForm" method="POST" action="<?php echo BASE_URL; ?>process_selesai_booking.php">
            <input type="hidden" name="id_booking" id="selesaiId">
            
            <div class="mb-4">
                <p class="text-gray-600">Apakah Anda yakin ingin menandai booking ini sebagai selesai?</p>
                <p class="text-sm text-gray-500 mt-2">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            
            <div class="flex space-x-3">
                <button type="submit" class="btn btn-success flex-1">
                    <i class="fas fa-check mr-2"></i>Ya, Selesai
                </button>
                <button type="button" onclick="closeSelesaiModal()" class="btn btn-outline flex-1">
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
                
                html += '<div>';
                html += '<h4 class="font-semibold text-lg">' + booking.nama_ruang + '</h4>';
                html += '<p class="text-gray-600">Kapasitas: ' + booking.kapasitas + ' orang</p>';
                html += '</div>';
                
                html += '<div class="grid grid-cols-2 gap-4">';
                html += '<div><strong>Tanggal:</strong><br>' + formatDate(booking.tanggal) + '</div>';
                html += '<div><strong>Waktu:</strong><br>' + booking.jam_mulai + ' - ' + booking.jam_selesai + '</div>';
                html += '<div><strong>Status:</strong><br>' + renderStatusBadge(booking.status) + '</div>';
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

function cancelBooking(id) {
    showAlert.confirm(
        'Batalkan Booking',
        'Apakah Anda yakin ingin membatalkan booking ini?',
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?php echo BASE_URL; ?>process_cancel_booking.php';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id_booking';
            idInput.value = id;
            
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        },
        'Ya, Batalkan',
        'Tidak'
    );
}

function showSelesaiModal(id) {
    document.getElementById('selesaiId').value = id;
    document.getElementById('selesaiModal').classList.remove('hidden');
}

function closeSelesaiModal() {
    document.getElementById('selesaiModal').classList.add('hidden');
}

function getStatusClass(status) {
    const raw = (status || '').toString().trim();
    const normalized = raw.toUpperCase();
    let label = raw || 'Status';
    let modifier = 'done';

    if (normalized === 'DISETUJUI') {
        label = 'DISETUJUI';
        modifier = 'approved';
    } else if (normalized === 'DITOLAK') {
        label = 'DITOLAK';
        modifier = 'rejected';
    } else if (normalized === 'PENDING') {
        label = 'Pending';
        modifier = 'pending';
    } else if (normalized === 'SELESAI') {
        label = 'SELESAI';
        modifier = 'done';
    } else if (label) {
        label = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
    }

    return 'status-badge status-badge--' + modifier;
}

function renderStatusBadge(status) {
    const raw = (status || '').toString().trim();
    const normalized = raw.toUpperCase();
    let label = raw || 'Status';
    let modifier = 'done';

    if (normalized === 'DISETUJUI') {
        label = 'DISETUJUI';
        modifier = 'approved';
    } else if (normalized === 'DITOLAK') {
        label = 'DITOLAK';
        modifier = 'rejected';
    } else if (normalized === 'PENDING') {
        label = 'Pending';
        modifier = 'pending';
    } else if (normalized === 'SELESAI') {
        label = 'SELESAI';
        modifier = 'done';
    } else if (label) {
        label = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
    }

    return '<span class="status-badge status-badge--' + modifier + '">' + label + '</span>';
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

document.getElementById('selesaiModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeSelesaiModal();
    }
});
</script>
