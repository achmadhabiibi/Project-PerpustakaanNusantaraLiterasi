<?php
require_once '../config.php';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Laporan Booking Ruang';

function get_booking_date_bounds(mysqli $conn): array
{
    $default_start = date('Y-m-01');
    $default_end = date('Y-m-t');
    $sql = "SELECT MIN(tanggal) as min_date, MAX(tanggal) as max_date FROM booking_ruang";
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        if (!empty($row['min_date'])) {
            $start_ts = strtotime($row['min_date']);
            if ($start_ts !== false) {
                $default_start = date('Y-m-d', $start_ts);
            }
        }
        if (!empty($row['max_date'])) {
            $end_ts = strtotime($row['max_date']);
            if ($end_ts !== false) {
                $default_end = date('Y-m-d', $end_ts);
            }
        } elseif (!empty($row['min_date'])) {
            $default_end = $default_start;
        }
        $result->free();
    }
    return [$default_start, $default_end];
}

function normalize_report_date(?string $value, string $fallback): string
{
    if (empty($value)) {
        return $fallback;
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $fallback;
    }
    return date('Y-m-d', $timestamp);
}

// Handle PDF export
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    require_once '../assets/libraries/tcpdf/tcpdf_fixed.php';
    if (!defined('PDF_UNIT')) {
        define('PDF_UNIT', 'mm');
    }
    if (!defined('PDF_PAGE_FORMAT')) {
        define('PDF_PAGE_FORMAT', 'A4');
    }
    if (!defined('PDF_PAGE_ORIENTATION')) {
        define('PDF_PAGE_ORIENTATION', 'P');
    }
    
    // Get filter parameters
    $default_dates = get_booking_date_bounds($conn);
    $start_input = isset($_GET['start_date']) ? clean_input($_GET['start_date']) : '';
    $end_input = isset($_GET['end_date']) ? clean_input($_GET['end_date']) : '';
    $start_date = normalize_report_date($start_input, $default_dates[0]);
    $end_date = normalize_report_date($end_input, $default_dates[1]);
    if (strtotime($start_date) > strtotime($end_date)) {
        [$start_date, $end_date] = [$end_date, $start_date];
    }
    $status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
    
    // Build query
    $where_clause = "br.tanggal BETWEEN ? AND ?";
    $params = [$start_date, $end_date];
    $types = 'ss';
    
    if ($status) {
        $where_clause .= " AND br.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    // Get data
    $sql = "SELECT br.*, a.nama as nama_anggota, a.email as email_anggota, rd.nama_ruang, rd.kapasitas 
            FROM booking_ruang br 
            JOIN anggota a ON br.id_anggota = a.id_anggota 
            JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
            WHERE $where_clause 
            ORDER BY br.id_booking ASC";
    $stmt = $conn->prepare($sql);
    $export_params = $params;
    stmt_bind_params($stmt, $types, $export_params);
    $stmt->execute();
    $booking_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Create PDF
    $pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Perpustakaan Nusantara');
    $pdf->SetAuthor('Admin');
    $pdf->SetTitle('Laporan Booking Ruang Diskusi');
    
    // Add a page
    $pdf->AddPage();
    
    // Header
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'LAPORAN BOOKING RUANG DISKUSI', 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Periode: ' . format_date($start_date) . ' s/d ' . format_date($end_date), 0, 1, 'L');
    $pdf->Ln(10);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(10, 7, 'ID', 1, 0, 'C');
    $pdf->Cell(50, 7, 'Ruang', 1, 0, 'C');
    $pdf->Cell(50, 7, 'Pemesan', 1, 0, 'C');
    $pdf->Cell(25, 7, 'Tanggal', 1, 0, 'C');
    $pdf->Cell(30, 7, 'Waktu', 1, 0, 'C');
    $pdf->Cell(25, 7, 'Status', 1, 0, 'C');
    $pdf->Ln();
    
    // Table data
    $pdf->SetFont('helvetica', '', 9);
    foreach ($booking_data as $booking) {
        $pdf->Cell(10, 6, (int)$booking['id_booking'], 1, 0, 'C');
        $pdf->Cell(50, 6, substr($booking['nama_ruang'], 0, 30), 1, 0, 'C');
        $pdf->Cell(50, 6, substr($booking['nama_anggota'], 0, 30), 1, 0, 'C');
        $pdf->Cell(25, 6, format_date($booking['tanggal']), 1, 0, 'C');
        $pdf->Cell(30, 6, $booking['jam_mulai'] . ' - ' . $booking['jam_selesai'], 1, 0, 'C');
        $pdf->Cell(25, 6, $booking['status'], 1, 0, 'C');
        $pdf->Ln();
    }
    
    // Summary
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'RINGKASAN', 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('helvetica', '', 10);
    $total_booking = count($booking_data);
    $pending_count = count(array_filter($booking_data, function($b) { return $b['status'] == 'Pending'; }));
    $disetujui_count = count(array_filter($booking_data, function($b) { return $b['status'] == 'Disetujui'; }));
    $ditolak_count = count(array_filter($booking_data, function($b) { return $b['status'] == 'Ditolak'; }));
    $selesai_count = count(array_filter($booking_data, function($b) { return $b['status'] == 'Selesai'; }));
    
    $pdf->Cell(0, 6, 'Total Booking: ' . $total_booking, 0, 1, 'L');
    $pdf->Ln(4);
    $pdf->Cell(0, 6, 'Menunggu Konfirmasi: ' . $pending_count, 0, 1, 'L');
    $pdf->Ln(4);
    $pdf->Cell(0, 6, 'Disetujui: ' . $disetujui_count, 0, 1, 'L');
    $pdf->Ln(4);
    $pdf->Cell(0, 6, 'Ditolak: ' . $ditolak_count, 0, 1, 'L');
    $pdf->Ln(4);
    $pdf->Cell(0, 6, 'Selesai: ' . $selesai_count, 0, 1, 'L');
    
    // Output PDF
    $pdf->Output('laporan_booking_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// Get filter parameters
$default_dates = get_booking_date_bounds($conn);
$start_input = isset($_GET['start_date']) ? clean_input($_GET['start_date']) : '';
$end_input = isset($_GET['end_date']) ? clean_input($_GET['end_date']) : '';
$start_date = normalize_report_date($start_input, $default_dates[0]);
$end_date = normalize_report_date($end_input, $default_dates[1]);
if (strtotime($start_date) > strtotime($end_date)) {
    [$start_date, $end_date] = [$end_date, $start_date];
}
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "br.tanggal BETWEEN ? AND ?";
$params = [$start_date, $end_date];
$types = 'ss';

if ($status) {
    $where_clause .= " AND br.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Get total booking
$count_sql = "SELECT COUNT(*) as total FROM booking_ruang br 
               JOIN anggota a ON br.id_anggota = a.id_anggota 
               JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
               WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
$count_params = $params;
stmt_bind_params($stmt, $types, $count_params);
$stmt->execute();
$total_booking = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_booking / $limit);

// Get booking with pagination
$sql = "SELECT br.*, a.nama as nama_anggota, a.email as email_anggota, rd.nama_ruang, rd.kapasitas 
        FROM booking_ruang br 
        JOIN anggota a ON br.id_anggota = a.id_anggota 
        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang 
        WHERE $where_clause 
        ORDER BY br.id_booking ASC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';
$list_params = $params;
stmt_bind_params($stmt, $types, $list_params);
$stmt->execute();
$booking_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_pending = 0;
$total_disetujui = 0;
$total_ditolak = 0;
$total_selesai = 0;

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE tanggal BETWEEN ? AND ? AND status = 'Pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_pending = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE tanggal BETWEEN ? AND ? AND status = 'Disetujui'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_disetujui = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE tanggal BETWEEN ? AND ? AND status = 'Ditolak'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_ditolak = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE tanggal BETWEEN ? AND ? AND status = 'Selesai'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_selesai = $stmt->get_result()->fetch_assoc()['total'];
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Laporan Booking Ruang</h1>
                <p class="text-blue-100">Laporan dan analisis data booking ruang diskusi</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <a href="laporan_booking_pdf.php?<?php echo http_build_query(['start_date' => $start_date, 'end_date' => $end_date, 'status' => $status]); ?>" 
                   target="_blank" rel="noopener"
                   class="btn bg-white text-blue-600 hover:bg-gray-100">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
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
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label for="start_date" class="form-label">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" 
                       value="<?php echo $start_date; ?>"
                       class="form-control">
            </div>
            
            <div>
                <label for="end_date" class="form-label">Tanggal Selesai</label>
                <input type="date" id="end_date" name="end_date" 
                       value="<?php echo $end_date; ?>"
                       class="form-control">
            </div>
            
            <div>
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-control">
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
            
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <a href="laporan_booking.php" class="btn btn-outline ml-2">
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
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($booking_list as $index => $booking): ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td><?php echo (int)$booking['id_booking']; ?></td>
                                <td>
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($booking['nama_ruang']); ?></h4>
                                        <p class="text-sm text-gray-600">Kapasitas: <?php echo isset($booking['kapasitas']) ? (int)$booking['kapasitas'] : 0; ?> orang</p>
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
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-calendar text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Tidak Ada Data</h3>
                <p class="text-gray-500">
                    Tidak ada data booking pada periode yang dipilih.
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

<?php include '../includes/footer.php'; ?>
