<?php
require_once __DIR__ . '/../config.php';

if (!is_admin()) {
    redirect('login_admin.php');
}

require_once __DIR__ . '/../assets/libraries/tcpdf/tcpdf.php';
if (!defined('PDF_UNIT')) {
    define('PDF_UNIT', 'mm');
}
if (!defined('PDF_PAGE_FORMAT')) {
    define('PDF_PAGE_FORMAT', 'A4');
}
if (!defined('PDF_PAGE_ORIENTATION')) {
    define('PDF_PAGE_ORIENTATION', 'P');
}

function get_booking_date_bounds(mysqli $conn): array
{
    $default_start = date('Y-m-01');
    $default_end = date('Y-m-t');
    $sql = "SELECT MIN(tanggal) AS min_date, MAX(tanggal) AS max_date FROM booking_ruang";
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        if (!empty($row['min_date'])) {
            $default_start = date('Y-m-d', strtotime($row['min_date']));
        }
        if (!empty($row['max_date'])) {
            $default_end = date('Y-m-d', strtotime($row['max_date']));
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

$default_dates = get_booking_date_bounds($conn);
$start_input = isset($_GET['start_date'])
    ? clean_input($_GET['start_date'])
    : (isset($_GET['tgl_mulai']) ? clean_input($_GET['tgl_mulai']) : '');
$end_input = isset($_GET['end_date'])
    ? clean_input($_GET['end_date'])
    : (isset($_GET['tgl_selesai']) ? clean_input($_GET['tgl_selesai']) : '');
$start_date = normalize_report_date($start_input, $default_dates[0]);
$end_date = normalize_report_date($end_input, $default_dates[1]);
if (strtotime($start_date) > strtotime($end_date)) {
    [$start_date, $end_date] = [$end_date, $start_date];
}
$status_raw = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$status = $status_raw !== '' ? $status_raw : '';
// Abaikan filter status jika bukan salah satu nilai yang diizinkan
$allowed_status = ['Pending', 'Disetujui', 'Ditolak', 'Selesai'];
if (!in_array($status, $allowed_status, true)) {
    $status = '';
}

$where_clause = "br.tanggal BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if ($status !== '') {
    $where_clause .= " AND br.status = ?";
}

$sql = "SELECT br.*, a.nama AS nama_anggota, a.email AS email_anggota, rd.nama_ruang, rd.kapasitas 
        FROM booking_ruang br
        JOIN anggota a ON br.id_anggota = a.id_anggota
        JOIN ruang_diskusi rd ON br.id_ruang = rd.id_ruang
        WHERE {$where_clause}
        ORDER BY br.id_booking ASC";
$stmt = $conn->prepare($sql);
if ($status !== '') {
    $stmt->bind_param('sss', $start_date, $end_date, $status);
} else {
    $stmt->bind_param('ss', $start_date, $end_date);
}
$stmt->execute();
$result = $stmt->get_result();
$booking_data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$total_booking = count($booking_data);
$pending_count = count(array_filter($booking_data, function ($b) { return ($b['status'] ?? '') === 'Pending'; }));
$disetujui_count = count(array_filter($booking_data, function ($b) { return ($b['status'] ?? '') === 'Disetujui'; }));
$ditolak_count = count(array_filter($booking_data, function ($b) { return ($b['status'] ?? '') === 'Ditolak'; }));
$selesai_count = count(array_filter($booking_data, function ($b) { return ($b['status'] ?? '') === 'Selesai'; }));

$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Perpustakaan Nusantara');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Laporan Booking Ruang Diskusi');
$pdf->AddPage();

$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'LAPORAN BOOKING RUANG DISKUSI', 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Periode: ' . date('d-m-Y', strtotime($start_date)) . ' s/d ' . date('d-m-Y', strtotime($end_date)), 0, 1, 'L');
$pdf->Cell(0, 6, 'Status: ' . ($status !== '' ? $status : 'Semua'), 0, 1, 'L');
$pdf->Ln(6);

$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(10, 7, 'No', 1, 0, 'C');
$pdf->Cell(50, 7, 'Ruang', 1, 0, 'C');
$pdf->Cell(50, 7, 'Pemesan', 1, 0, 'C');
$pdf->Cell(25, 7, 'Tanggal', 1, 0, 'C');
$pdf->Cell(30, 7, 'Waktu', 1, 0, 'C');
$pdf->Cell(25, 7, 'Status', 1, 0, 'C');
$pdf->Cell(45, 7, 'Keterangan', 1, 1, 'C');

$pdf->SetFont('helvetica', '', 9);

if (!empty($booking_data)) {
    $no = 1;
    foreach ($booking_data as $row) {
        $pdf->Cell(10, 6, $no++, 1, 0, 'C');
        $pdf->Cell(50, 6, substr($row['nama_ruang'], 0, 30), 1, 0, 'L');
        $pdf->Cell(50, 6, substr($row['nama_anggota'], 0, 30), 1, 0, 'L');
        $pdf->Cell(25, 6, date('d-m-Y', strtotime($row['tanggal'])), 1, 0, 'C');
        $pdf->Cell(30, 6, $row['jam_mulai'] . ' - ' . $row['jam_selesai'], 1, 0, 'C');
        $pdf->Cell(25, 6, $row['status'], 1, 0, 'C');
        $keterangan = isset($row['keterangan']) && $row['keterangan'] !== '' ? substr($row['keterangan'], 0, 60) : '-';
        $pdf->Cell(45, 6, $keterangan, 1, 1, 'L');
    }

    $pdf->Ln(6);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'Ringkasan', 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Total Booking: ' . $total_booking, 0, 1, 'L');
    $pdf->Cell(0, 6, 'Menunggu Konfirmasi: ' . $pending_count, 0, 1, 'L');
    $pdf->Cell(0, 6, 'Disetujui: ' . $disetujui_count, 0, 1, 'L');
    $pdf->Cell(0, 6, 'Ditolak: ' . $ditolak_count, 0, 1, 'L');
    $pdf->Cell(0, 6, 'Selesai: ' . $selesai_count, 0, 1, 'L');
} else {
    $pdf->Cell(235, 7, 'Tidak ada data booking pada periode ini.', 1, 1, 'C');
}

// Pastikan tidak ada output lain yang mengganggu PDF
while (function_exists('ob_get_level') && ob_get_level() > 0) {
    @ob_end_clean();
}
$pdf->Output('laporan_booking_' . date('Y-m-d') . '.pdf', 'I');
exit;
