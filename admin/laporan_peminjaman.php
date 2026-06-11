<?php
require_once '../config.php';

if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Laporan Peminjaman';

function get_peminjaman_date_bounds(mysqli $conn): array
{
    $default_start = date('Y-m-01');
    $default_end = date('Y-m-t');
    $sql = "SELECT MIN(tgl_pinjam) as min_date, MAX(tgl_pinjam) as max_date FROM peminjaman_buku";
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

function buku_column(mysqli $conn, string $primary, array $alternatives = []): ?string
{
    static $cache = [];
    $key = $primary . '|' . implode(',', $alternatives);
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $candidates = array_unique(array_merge([$primary], $alternatives));
    foreach ($candidates as $candidate) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $candidate)) {
            continue;
        }
        $safe = $conn->real_escape_string($candidate);
        $result = $conn->query("SHOW COLUMNS FROM buku LIKE '$safe'");
        if ($result && $result->num_rows > 0) {
            return $cache[$key] = $candidate;
        }
    }
    return $cache[$key] = null;
}

$penulis_column = buku_column($conn, 'penulis', ['pengarang']);
$penulis_select = $penulis_column ? "b.{$penulis_column} as penulis" : "'' as penulis";
$cover_column = buku_column($conn, 'cover', ['cover_file', 'gambar', 'foto']);

$default_dates = get_peminjaman_date_bounds($conn);
$start_input = isset($_GET['start_date']) ? clean_input($_GET['start_date']) : '';
$end_input = isset($_GET['end_date']) ? clean_input($_GET['end_date']) : '';
$start_date = normalize_report_date($start_input, $default_dates[0]);
$end_date = normalize_report_date($end_input, $default_dates[1]);
if (strtotime($start_date) > strtotime($end_date)) {
    [$start_date, $end_date] = [$end_date, $start_date];
}
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where_clause = "pb.tgl_pinjam BETWEEN ? AND ?";
$params = [$start_date, $end_date];
$types = 'ss';

if ($status) {
    $where_clause .= " AND pb.status = ?";
    $params[] = $status;
    $types .= 's';
}


$count_sql = "SELECT COUNT(*) as total FROM peminjaman_buku pb
               JOIN buku b ON pb.id_buku = b.id_buku
               JOIN anggota a ON pb.id_anggota = a.id_anggota
               WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
$count_params = $params;
stmt_bind_params($stmt, $types, $count_params);
$stmt->execute();
$total_peminjaman = (int)$stmt->get_result()->fetch_assoc()['total'];
$total_pages = max(1, ceil($total_peminjaman / $limit));

$cover_select = $cover_column ? "b.{$cover_column} as cover" : "NULL as cover";
$sql = "SELECT pb.*, a.nama as nama_anggota, a.email as email_anggota, b.judul, {$cover_select}
        FROM peminjaman_buku pb
        JOIN buku b ON pb.id_buku = b.id_buku
        JOIN anggota a ON pb.id_anggota = a.id_anggota
        WHERE $where_clause
        ORDER BY pb.id_pinjam ASC
        LIMIT ? OFFSET ?";
$params_with_limit = array_merge($params, [$limit, $offset]);
$types_with_limit = $types . 'ii';
$stmt = $conn->prepare($sql);
$list_params = $params_with_limit;
stmt_bind_params($stmt, $types_with_limit, $list_params);
$stmt->execute();
$peminjaman_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE tgl_pinjam BETWEEN ? AND ? AND status = 'Dipinjam'");
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$total_dipinjam = (int)$stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE tgl_pinjam BETWEEN ? AND ? AND status = 'Dikembalikan'");
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$total_dikembalikan = (int)$stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT SUM(denda) as total FROM peminjaman_buku WHERE tgl_pinjam BETWEEN ? AND ? AND status = 'Dikembalikan'");
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$total_denda = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

include '../includes/header.php';
?>

<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Laporan Peminjaman</h1>
                <p class="text-blue-100">Laporan dan analisis data peminjaman buku</p>
            </div>
            <div data-aos="fade-left" class="mt-4 md:mt-0">
                <a href="laporan_peminjaman_pdf.php?<?php echo http_build_query(['start_date' => $start_date, 'end_date' => $end_date, 'status' => $status]); ?>"
                   target="_blank" rel="noopener"
                   class="btn bg-white text-blue-600 hover:bg-gray-100">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </div>
        </div>
    </div>
</section>

<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon primary"><i class="fas fa-book"></i></div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_peminjaman; ?>">0</h3>
                    <p>Total Peminjaman</p>
                </div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon warning"><i class="fas fa-book-open"></i></div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_dipinjam; ?>">0</h3>
                    <p>Sedang Dipinjam</p>
                </div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_dikembalikan; ?>">0</h3>
                    <p>Dikembalikan</p>
                </div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon danger"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>Rp <?php echo number_format($total_denda, 0, ',', '.'); ?></h3>
                    <p>Total Denda</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="form-label" for="start_date">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date"
                       value="<?php echo $start_date; ?>" class="form-control">
            </div>
            <div>
                <label class="form-label" for="end_date">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date"
                       value="<?php echo $end_date; ?>" class="form-control">
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="Dipinjam" <?php echo $status === 'Dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                    <option value="Dikembalikan" <?php echo $status === 'Dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                <a href="laporan_peminjaman.php" class="btn btn-outline ml-2">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</section>

<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($peminjaman_list)): ?>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Buku</th>
                            <th>Anggota</th>
                            <th>Tgl Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($peminjaman_list as $index => $row): ?>
                            <?php
                            $book_context = [
                                'id_buku' => $row['id_buku'] ?? null,
                                'judul' => $row['judul'] ?? '',
                                'cover' => $row['cover'] ?? ''
                            ];
                            $cover_url = htmlspecialchars(get_book_cover_url($book_context), ENT_QUOTES, 'UTF-8');
                            $judul_display = htmlspecialchars($row['judul'] ?? 'Tanpa Judul', ENT_QUOTES, 'UTF-8');
                            $penulis_display = htmlspecialchars($row['penulis'] ?? 'Penulis tidak tersedia', ENT_QUOTES, 'UTF-8');
                            $nama_anggota = htmlspecialchars($row['nama_anggota'] ?? '-', ENT_QUOTES, 'UTF-8');
                            $email_anggota = htmlspecialchars($row['email_anggota'] ?? '-', ENT_QUOTES, 'UTF-8');
                            $status_badge = $row['status'] === 'Dipinjam' ? 'status-badge--pending' : 'status-badge--approved';
                            ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td><?php echo (int)$row['id_pinjam']; ?></td>
                                <td>
                                    <div class="flex items-center space-x-3">
                                        <img src="<?php echo $cover_url; ?>" alt="<?php echo $judul_display; ?>" class="w-10 h-14 object-cover rounded">
                                        <div>
                                            <p class="font-medium text-gray-800"><?php echo $judul_display; ?></p>
                                            <p class="text-sm text-gray-600"><?php echo $penulis_display; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <p class="font-medium text-gray-800"><?php echo $nama_anggota; ?></p>
                                        <p class="text-sm text-gray-500"><?php echo $email_anggota; ?></p>
                                    </div>
                                </td>
                                <td><?php echo format_date($row['tgl_pinjam']); ?></td>
                                <td><?php echo format_date($row['tgl_jatuh_tempo']); ?></td>
                                <td>
                                    <?php echo $row['tgl_kembali'] ? format_date($row['tgl_kembali']) : '<span class="text-gray-400">-</span>'; ?>
                                </td>
                                <td><span class="status-badge <?php echo $status_badge; ?>"><?php echo $row['status']; ?></span></td>
                                <td>
                                    <?php if (!empty($row['denda'])): ?>
                                        <span class="text-red-600 font-semibold">Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?></span>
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
                <i class="fas fa-clipboard-list text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Tidak ada data peminjaman</h3>
                <p class="text-gray-500">Ubah filter tanggal atau status untuk melihat data lainnya.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($total_pages > 1): ?>
    <section class="py-8 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-center">
                <nav class="flex space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-outline btn-sm">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="btn btn-primary btn-sm"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="btn btn-outline btn-sm"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-outline btn-sm">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
