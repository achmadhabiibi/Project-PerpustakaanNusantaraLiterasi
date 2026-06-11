<?php
require_once '../config.php';

function buku_column_exists(mysqli $conn, string $column): bool
{
    static $cache = [];
    if (isset($cache[$column])) {
        return $cache[$column];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return $cache[$column] = false;
    }
    $safe_column = $conn->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM buku LIKE '$safe_column'";
    $result = $conn->query($sql);
    $cache[$column] = $result && $result->num_rows > 0;
    return $cache[$column];
}

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

$page_title = 'Peminjaman Saya';
$member_id = $_SESSION['anggota']['id_anggota'];

// Get filter parameters
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "pb.id_anggota = ?";
$params = [$member_id];
$types = 'i';

if ($status) {
    $where_clause .= " AND pb.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Get total peminjaman
$count_sql = "SELECT COUNT(*) as total FROM peminjaman_buku pb WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
$count_params = $params;
stmt_bind_params($stmt, $types, $count_params);
$stmt->execute();
$total_peminjaman = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_peminjaman / $limit);

// Resolve dynamic columns
$penulis_column = buku_column_exists($conn, 'penulis') ? 'penulis' : (buku_column_exists($conn, 'pengarang') ? 'pengarang' : 'penulis');
$cover_column = null;
foreach (['cover', 'cover_file', 'foto', 'gambar'] as $candidate) {
    if (buku_column_exists($conn, $candidate)) {
        $cover_column = $candidate;
        break;
    }
}
$kategori_column = buku_column_exists($conn, 'kategori') ? 'kategori' : null;

// Get peminjaman with pagination
$select_sql = "SELECT pb.*, b.judul, b.{$penulis_column} as penulis";
$select_sql .= $cover_column ? ", b.{$cover_column} as cover" : ", NULL as cover";
$select_sql .= $kategori_column ? ", b.{$kategori_column} as kategori" : ", NULL as kategori";
$select_sql .= " FROM peminjaman_buku pb
        JOIN buku b ON pb.id_buku = b.id_buku
        WHERE $where_clause
        ORDER BY pb.created_at DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($select_sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';
$list_params = $params;
stmt_bind_params($stmt, $types, $list_params);
$stmt->execute();
$peminjaman = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_dipinjam = 0;
$total_dikembalikan = 0;
$total_denda = 0;

$sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dipinjam'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_dipinjam = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dikembalikan'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_dikembalikan = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT SUM(denda) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dikembalikan'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total_denda = $result['total'] ?: 0;
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Peminjaman Saya</h1>
                <p class="text-blue-100">Kelola dan pantau status peminjaman buku Anda</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <a href="<?php echo BASE_URL; ?>katalog.php" class="btn bg-white text-blue-600 hover:bg-gray-100">
                    <i class="fas fa-book mr-2"></i>Lihat Katalog Buku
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
                    <h3 class="animate-number" data-target="<?php echo $total_dipinjam; ?>">0</h3>
                    <p>Sedang Dipinjam</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_dikembalikan; ?>">0</h3>
                    <p>Dikembalikan</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon danger">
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

<!-- Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row justify-between items-center">
            <div class="flex flex-wrap gap-2 mb-4 md:mb-0">
                <a href="?status=" class="btn btn-sm <?php echo !$status ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-list mr-2"></i>Semua
                </a>
                <a href="?status=Dipinjam" class="btn btn-sm <?php echo $status === 'Dipinjam' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-book-open mr-2"></i>Dipinjam
                </a>
                <a href="?status=Dikembalikan" class="btn btn-sm <?php echo $status === 'Dikembalikan' ? 'btn-primary' : 'btn-outline'; ?>">
                    <i class="fas fa-check mr-2"></i>Dikembalikan
                </a>
            </div>
            
            <div class="relative">
                <input type="text" id="searchInput" placeholder="Cari buku..." 
                       class="form-control pl-10" data-search-table="peminjamanTable">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
    </div>
</section>

<!-- Peminjaman Table -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($peminjaman)): ?>
            <div class="overflow-x-auto">
                <table id="peminjamanTable" class="table">
                    <thead>
                        <tr>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($peminjaman as $index => $pinjam): ?>
                            <?php
                            $book_context = [
                                'id_buku' => $pinjam['id_buku'] ?? null,
                                'judul' => $pinjam['judul'] ?? '',
                                'cover' => $pinjam['cover'] ?? ''
                            ];
                            $cover_url = htmlspecialchars(get_book_cover_url($book_context), ENT_QUOTES, 'UTF-8');
                            $judul_display = htmlspecialchars($pinjam['judul'] ?? 'Tanpa Judul', ENT_QUOTES, 'UTF-8');
                            $penulis_display = htmlspecialchars($pinjam['penulis'] ?? 'Penulis tidak tersedia', ENT_QUOTES, 'UTF-8');
                            $kategori_display = htmlspecialchars($pinjam['kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td>
                                    <div class="flex items-center space-x-3">
                                        <img src="<?php echo $cover_url; ?>"
                                             alt="<?php echo $judul_display; ?>"
                                             class="w-12 h-16 object-cover rounded">
                                        <div>
                                            <h4 class="font-medium text-gray-800"><?php echo $judul_display; ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo $penulis_display; ?></p>
                                            <span class="text-xs text-gray-500"><?php echo $kategori_display; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo format_date($pinjam['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="<?php echo (date('Y-m-d') > $pinjam['tgl_jatuh_tempo'] && $pinjam['status'] == 'Dipinjam') ? 'text-red-600 font-semibold' : ''; ?>">
                                        <?php echo format_date($pinjam['tgl_jatuh_tempo']); ?>
                                    </span>
                                    <?php if (date('Y-m-d') > $pinjam['tgl_jatuh_tempo'] && $pinjam['status'] == 'Dipinjam'): ?>
                                        <br><span class="text-xs text-red-600">Terlambat!</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['tgl_kembali']): ?>
                                        <?php echo format_date($pinjam['tgl_kembali']); ?>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['status'] == 'Dipinjam'): ?>
                                        <span class="status-badge status-badge--pending">Dipinjam</span>
                                    <?php else: ?>
                                        <span class="status-badge status-badge--approved">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pinjam['denda'] > 0): ?>
                                        <span class="text-red-600 font-semibold">Rp <?php echo number_format($pinjam['denda'], 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex space-x-2">
                                        <button onclick="showDetail(<?php echo $pinjam['id_pinjam']; ?>)"
                                                class="btn btn-outline btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-book text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Peminjaman</h3>
                <p class="text-gray-500 mb-6">
                    Anda belum pernah meminjam buku. Mulai pinjam buku sekarang!
                </p>
                <a href="<?php echo BASE_URL; ?>katalog.php" class="btn btn-primary">
                    <i class="fas fa-book mr-2"></i>Jelajahi Katalog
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
            <h3 class="text-xl font-semibold">Detail Peminjaman</h3>
            <button onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="detailContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>


<?php include '../includes/footer.php'; ?>

<script>
function showDetail(id) {
    const detailContent = document.getElementById('detailContent');
    detailContent.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl"></i></div>';
    
    fetch('<?php echo BASE_URL; ?>api/get_peminjaman_detail.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const pinjam = data.peminjaman;
                let html = '<div class="space-y-4">';
                
                html += '<div class="flex items-center space-x-4">';
                const coverUrl = pinjam.cover_url || (pinjam.cover ? '<?php echo BASE_URL; ?>assets/images/' + pinjam.cover : '<?php echo BASE_URL; ?>assets/images/default-book.png');
                html += '<img src="' + coverUrl + '" alt="' + pinjam.judul + '" class="w-20 h-28 object-cover rounded">';
                html += '<div>';
                html += '<h4 class="font-semibold text-lg">' + pinjam.judul + '</h4>';
                html += '<p class="text-gray-600">Penulis: ' + (pinjam.penulis || '-') + '</p>';
                html += '<p class="text-gray-600">Kategori: ' + (pinjam.kategori || '-') + '</p>';
                html += '</div>';
                html += '</div>';
                
                html += '<div class="grid grid-cols-2 gap-4">';
                html += '<div><strong>Tanggal Pinjam:</strong><br>' + formatDate(pinjam.tgl_pinjam) + '</div>';
                html += '<div><strong>Jatuh Tempo:</strong><br>' + formatDate(pinjam.tgl_jatuh_tempo) + '</div>';
                html += '<div><strong>Tanggal Kembali:</strong><br>' + (pinjam.tgl_kembali ? formatDate(pinjam.tgl_kembali) : '-') + '</div>';
                html += '<div><strong>Status:</strong><br>' + renderStatusBadge(pinjam.status) + '</div>';
                html += '</div>';
                
                if (pinjam.denda > 0) {
                    html += '<div class="bg-red-50 p-3 rounded">';
                    html += '<p class="text-red-600"><strong>Denda:</strong> Rp ' + formatNumber(pinjam.denda) + '</p>';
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


function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function renderStatusBadge(status) {
    const raw = (status || '').toString().trim();
    const normalized = raw.toUpperCase();
    let label = raw || 'Status';
    let modifier = 'done';

    if (normalized === 'DISETUJUI' || normalized === 'DIKEMBALIKAN') {
        label = normalized === 'DISETUJUI' ? 'DISETUJUI' : 'Dikembalikan';
        modifier = 'approved';
    } else if (normalized === 'DITOLAK') {
        label = 'DITOLAK';
        modifier = 'rejected';
    } else if (normalized === 'PENDING' || normalized === 'DIPINJAM') {
        label = normalized === 'PENDING' ? 'Pending' : 'Dipinjam';
        modifier = 'pending';
    } else if (normalized === 'SELESAI') {
        label = 'SELESAI';
        modifier = 'done';
    } else if (label) {
        label = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
    }

    return '<span class="status-badge status-badge--' + modifier + '">' + label + '</span>';
}

// Close modals when clicking outside
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDetailModal();
    }
});

</script>
