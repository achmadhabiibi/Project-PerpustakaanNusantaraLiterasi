<?php
while (ob_get_level()) ob_end_clean();
ob_start();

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

function get_peminjaman_date_bounds(mysqli $conn): array
{
    $default_start = date('Y-m-01');
    $default_end = date('Y-m-t');
    $sql = "SELECT MIN(tgl_pinjam) AS min_date, MAX(tgl_pinjam) AS max_date FROM peminjaman_buku";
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

$default_dates = get_peminjaman_date_bounds($conn);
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
// Abaikan filter status jika bukan nilai yang diizinkan
$allowed_status = ['Dipinjam', 'Dikembalikan'];
if (!in_array($status, $allowed_status, true)) {
    $status = '';
}

$where_clause = "DATE(pb.tgl_pinjam) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if ($status !== '') {
    $where_clause .= " AND pb.status = ?";
}

$sql = "SELECT pb.*, a.nama AS nama_anggota, b.judul AS judul_buku 
        FROM peminjaman_buku pb
        JOIN buku b ON pb.id_buku = b.id_buku
        JOIN anggota a ON pb.id_anggota = a.id_anggota
        WHERE {$where_clause}
        ORDER BY pb.id_pinjam ASC";
$stmt = $conn->prepare($sql);
if ($status !== '') {
    $stmt->bind_param('sss', $start_date, $end_date, $status);
} else {
    $stmt->bind_param('ss', $start_date, $end_date);
}
$stmt->execute();
$result = $stmt->get_result();
$peminjaman_data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$total_denda = 0;
foreach ($peminjaman_data as $row) {
    $total_denda += (int)($row['denda'] ?? 0);
}

$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Perpustakaan Nusantara');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Laporan Peminjaman Buku');
$pdf->AddPage();

$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'LAPORAN PEMINJAMAN BUKU', 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Periode: ' . date('d-m-Y', strtotime($start_date)) . ' s/d ' . date('d-m-Y', strtotime($end_date)), 0, 1, 'L');
$pdf->Cell(0, 6, 'Status: ' . ($status !== '' ? $status : 'Semua'), 0, 1, 'L');
$pdf->Ln(6);

$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(10, 7, 'No', 1, 0, 'C');
$pdf->Cell(40, 7, 'Anggota', 1, 0, 'C');
$pdf->Cell(60, 7, 'Buku', 1, 0, 'C');
$pdf->Cell(25, 7, 'Tgl Pinjam', 1, 0, 'C');
$pdf->Cell(25, 7, 'Jatuh Tempo', 1, 0, 'C');
$pdf->Cell(25, 7, 'Tgl Kembali', 1, 0, 'C');
$pdf->Cell(22, 7, 'Status', 1, 0, 'C');
$pdf->Cell(28, 7, 'Denda', 1, 1, 'C');

$pdf->SetFont('helvetica', '', 9);

if (!empty($peminjaman_data)) {
    $no = 1;
    foreach ($peminjaman_data as $row) {
        $pdf->Cell(10, 6, $no++, 1, 0, 'C');
        $pdf->Cell(40, 6, substr($row['nama_anggota'], 0, 30), 1, 0, 'L');
        $pdf->Cell(60, 6, substr($row['judul_buku'], 0, 45), 1, 0, 'L');
        $pdf->Cell(25, 6, date('d-m-Y', strtotime($row['tgl_pinjam'])), 1, 0, 'C');
        $pdf->Cell(25, 6, date('d-m-Y', strtotime($row['tgl_jatuh_tempo'])), 1, 0, 'C');
        $tgl_kembali = !empty($row['tgl_kembali']) ? date('d-m-Y', strtotime($row['tgl_kembali'])) : '-';
        $pdf->Cell(25, 6, $tgl_kembali, 1, 0, 'C');
        $pdf->Cell(22, 6, $row['status'], 1, 0, 'C');
        $pdf->Cell(28, 6, 'Rp ' . number_format((int)$row['denda'], 0, ',', '.'), 1, 1, 'R');
    }

    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(207, 7, 'Total Denda', 1, 0, 'R');
    $pdf->Cell(28, 7, 'Rp ' . number_format($total_denda, 0, ',', '.'), 1, 1, 'R');
} else {
    $pdf->Cell(235, 7, 'Tidak ada data peminjaman pada periode ini.', 1, 1, 'C');
}

$pdf->Output('laporan_peminjaman_' . date('Y-m-d') . '.pdf', 'I');
exit;