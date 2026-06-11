<?php
require_once '../config.php';

function anggota_has_column(mysqli $conn, string $column): bool
{
    static $cache = [];
    if (isset($cache[$column])) {
        return $cache[$column];
    }

    $column = $conn->real_escape_string($column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM anggota LIKE '{$column}'");
        $cache[$column] = $result && $result->num_rows > 0;
    } catch (mysqli_sql_exception $e) {
        error_log("Anggota column check failed for {$column}: " . $e->getMessage());
        $cache[$column] = false;
    }

    return $cache[$column];
}

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Kelola Anggota';

$student_id_field = null;
foreach (['nim', 'npm', 'student_id', 'id_mahasiswa', 'no_mahasiswa'] as $field) {
    if (anggota_has_column($conn, $field)) {
        $student_id_field = $field;
        break;
    }
}

$program_studi_field = null;
foreach (['program_studi', 'prodi', 'jurusan'] as $field) {
    if (anggota_has_column($conn, $field)) {
        $program_studi_field = $field;
        break;
    }
}

$phone_field = null;
foreach (['no_hp', 'telepon', 'phone', 'hp', 'no_telp', 'nomor_hp'] as $field) {
    if (anggota_has_column($conn, $field)) {
        $phone_field = $field;
        break;
    }
}

$username_field = anggota_has_column($conn, 'username') ? 'username' : null;
$join_date_available = anggota_has_column($conn, 'created_at');

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        $nama = clean_input($_POST['nama']);
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        $student_id_input = $student_id_field ? clean_input($_POST['student_id'] ?? '') : '';
        $program_studi_input = $program_studi_field ? clean_input($_POST['program_studi'] ?? '') : '';
        $phone_input = $phone_field ? clean_input($_POST['phone'] ?? '') : '';
        $username_input = $username_field ? clean_input($_POST['username'] ?? '') : '';
        
        $errors = [];
        
        if (empty($nama)) $errors[] = 'Nama wajib diisi';
        if (empty($email)) $errors[] = 'Email wajib diisi';
        if ($student_id_field && empty($student_id_input)) $errors[] = 'NIM wajib diisi';
        if ($program_studi_field && empty($program_studi_input)) $errors[] = 'Program studi wajib diisi';
        if ($phone_field && empty($phone_input)) $errors[] = 'Nomor HP wajib diisi';
        if ($username_field && empty($username_input)) $errors[] = 'Username wajib diisi';
        if (empty($password)) $errors[] = 'Password wajib diisi';
        if (!empty($password) && strlen($password) < 6) $errors[] = 'Password minimal 6 karakter';
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email sudah digunakan';
        }
        
        if ($student_id_field && !empty($student_id_input)) {
            $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE {$student_id_field} = ?");
            $stmt->bind_param("s", $student_id_input);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'NIM sudah digunakan';
            }
        }
        
        if ($username_field && !empty($username_input)) {
            $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE {$username_field} = ?");
            $stmt->bind_param("s", $username_input);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Username sudah digunakan';
            }
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $columns = ['nama', 'email', 'password'];
            $placeholders = ['?', '?', '?'];
            $types = 'sss';
            $values = [$nama, $email, $hashed_password];
            
            if ($student_id_field) {
                $columns[] = $student_id_field;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $student_id_input;
            }
            if ($program_studi_field) {
                $columns[] = $program_studi_field;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $program_studi_input;
            }
            if ($phone_field) {
                $columns[] = $phone_field;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $phone_input;
            }
            if ($username_field) {
                $columns[] = $username_field;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $username_input;
            }
            
            $sql = "INSERT INTO anggota (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $conn->prepare($sql);
            $bind_values = $values;
            stmt_bind_params($stmt, $types, $bind_values);
            
            if ($stmt->execute()) {
                log_activity('Tambah Anggota', "Admin menambahkan anggota: $nama");
                $_SESSION['flash_message'] = 'Anggota berhasil ditambahkan!';
                $_SESSION['flash_type'] = 'success';
                redirect('admin/kelola_anggota.php');
            } else {
                $errors[] = 'Gagal menambahkan anggota';
            }
        }
    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        $nama = clean_input($_POST['nama']);
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        $student_id_input = $student_id_field ? clean_input($_POST['student_id'] ?? '') : '';
        $program_studi_input = $program_studi_field ? clean_input($_POST['program_studi'] ?? '') : '';
        $phone_input = $phone_field ? clean_input($_POST['phone'] ?? '') : '';
        $username_input = $username_field ? clean_input($_POST['username'] ?? '') : '';
        
        $errors = [];
        
        if (empty($nama)) $errors[] = 'Nama wajib diisi';
        if (empty($email)) $errors[] = 'Email wajib diisi';
        if ($student_id_field && empty($student_id_input)) $errors[] = 'NIM wajib diisi';
        if ($program_studi_field && empty($program_studi_input)) $errors[] = 'Program studi wajib diisi';
        if ($phone_field && empty($phone_input)) $errors[] = 'Nomor HP wajib diisi';
        if ($username_field && empty($username_input)) $errors[] = 'Username wajib diisi';
        
        // Check if email already exists (excluding current user)
        $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE email = ? AND id_anggota != ?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email sudah digunakan';
        }
        
        if ($student_id_field && !empty($student_id_input)) {
            $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE {$student_id_field} = ? AND id_anggota != ?");
            $stmt->bind_param("si", $student_id_input, $id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'NIM sudah digunakan';
            }
        }
        
        if ($username_field && !empty($username_input)) {
            $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE {$username_field} = ? AND id_anggota != ?");
            $stmt->bind_param("si", $username_input, $id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Username sudah digunakan';
            }
        }
        
        if (!empty($password) && strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter';
        }
        
        if (empty($errors)) {
            $setParts = ['nama = ?', 'email = ?'];
            $types = 'ss';
            $values = [$nama, $email];
            
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $setParts[] = 'password = ?';
                $types .= 's';
                $values[] = $hashed_password;
            }
            
            if ($student_id_field) {
                $setParts[] = "{$student_id_field} = ?";
                $types .= 's';
                $values[] = $student_id_input;
            }
            if ($program_studi_field) {
                $setParts[] = "{$program_studi_field} = ?";
                $types .= 's';
                $values[] = $program_studi_input;
            }
            if ($phone_field) {
                $setParts[] = "{$phone_field} = ?";
                $types .= 's';
                $values[] = $phone_input;
            }
            if ($username_field) {
                $setParts[] = "{$username_field} = ?";
                $types .= 's';
                $values[] = $username_input;
            }
            
            $types .= 'i';
            $values[] = $id;
            
            $sql = "UPDATE anggota SET " . implode(', ', $setParts) . " WHERE id_anggota = ?";
            $stmt = $conn->prepare($sql);
            $bind_values = $values;
            stmt_bind_params($stmt, $types, $bind_values);
            
            if ($stmt->execute()) {
                log_activity('Edit Anggota', "Admin mengedit anggota: $nama");
                $_SESSION['flash_message'] = 'Anggota berhasil diperbarui!';
                $_SESSION['flash_type'] = 'success';
                redirect('admin/kelola_anggota.php');
            } else {
                $errors[] = 'Gagal memperbarui anggota';
            }
        }
    } elseif ($action == 'delete') {
        $id = (int)$_POST['id'];
        
        // Check if member has active loans
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ? AND status = 'Dipinjam'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $active_loans = $stmt->get_result()->fetch_assoc()['total'];
        
        if ($active_loans > 0) {
            $_SESSION['flash_message'] = 'Tidak dapat menghapus anggota yang masih memiliki peminjaman aktif!';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Get member name for logging
            $stmt = $conn->prepare("SELECT nama FROM anggota WHERE id_anggota = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $member_name = $stmt->get_result()->fetch_assoc()['nama'];
            
            $sql = "DELETE FROM anggota WHERE id_anggota = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                log_activity('Hapus Anggota', "Admin menghapus anggota: $member_name");
                $_SESSION['flash_message'] = 'Anggota berhasil dihapus!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Gagal menghapus anggota!';
                $_SESSION['flash_type'] = 'error';
            }
        }
        
        redirect('admin/kelola_anggota.php');
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "1=1";
$params = [];
$types = '';

if ($search) {
    $where_clause .= " AND (nama LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

// Get total anggota
$count_sql = "SELECT COUNT(*) as total FROM anggota WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_params = $params;
    stmt_bind_params($stmt, $types, $count_params);
}
$stmt->execute();
$total_anggota = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_anggota / $limit);

// Get anggota with pagination
$sql = "SELECT * FROM anggota WHERE $where_clause ORDER BY id_anggota ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bindTypes = $types . 'ii';
$bindValues = array_merge($params, [$limit, $offset]);
$stmt_params = $bindValues;
stmt_bind_params($stmt, $bindTypes, $stmt_params);
$stmt->execute();
$anggota_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Latest member info (join date)
$latest_member = null;
if ($join_date_available) {
    try {
        $latestResult = $conn->query("SELECT nama, created_at FROM anggota ORDER BY created_at DESC LIMIT 1");
        if ($latestResult && $latestResult->num_rows > 0) {
            $latest_member = $latestResult->fetch_assoc();
        }
    } catch (mysqli_sql_exception $e) {
        error_log("Kelola anggota join info error: " . $e->getMessage());
        $join_date_available = false;
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Anggota</h1>
                <p class="text-blue-100">Tambah, edit, dan hapus data anggota perpustakaan</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <button onclick="showAddModal()" class="btn bg-white text-blue-600 hover:bg-gray-100">
                    <i class="fas fa-plus mr-2"></i>Tambah Anggota
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Search and Filter Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row justify-between items-center">
            <div class="relative mb-4 md:mb-0">
                <input type="text" id="searchInput" placeholder="Cari nama atau email..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="form-control pl-10" data-search-table="anggotaTable">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
            
            <div class="text-gray-600">
                Menampilkan <?php echo count($anggota_list); ?> dari <?php echo $total_anggota; ?> anggota
                <?php if ($join_date_available && $latest_member): ?>
                    <p class="text-sm text-gray-500 mt-1">
                        Anggota terbaru: <span class="font-semibold"><?php echo htmlspecialchars($latest_member['nama']); ?></span>
                        bergabung pada <?php echo format_date($latest_member['created_at']); ?>
                    </p>
                <?php elseif (!$join_date_available): ?>
                    <p class="text-sm text-gray-500 mt-1">Data tanggal bergabung belum tersedia.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Anggota Table -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($anggota_list)): ?>
            <div class="table-container">
                <table id="anggotaTable" class="table">
                    <thead>
                        <tr>
                            <th>ID Mahasiswa</th>
                            <th>ID Anggota</th>
                            <th>Nama</th>
                            <th>Program Studi</th>
                            <th>Email</th>
                            <th class="text-center">Total Peminjaman</th>
                            <th>Bergabung</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($anggota_list as $index => $anggota): ?>
                            <?php
                            $formatted_id = str_pad($anggota['id_anggota'], 6, '0', STR_PAD_LEFT);
                            $studentIdFilled = $student_id_field && !empty($anggota[$student_id_field]);
                            $studentIdDisplay = $studentIdFilled
                                ? htmlspecialchars($anggota[$student_id_field])
                                : '#' . $formatted_id;
                            $programStudiDisplay = ($program_studi_field && !empty($anggota[$program_studi_field]))
                                ? htmlspecialchars($anggota[$program_studi_field])
                                : 'Belum diisi';
                            ?>
                            <tr data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                <td class="id-meta no-label">
                                    <div class="id-value">
                                    <?php echo $studentIdDisplay; ?>
                                    </div>
                                    <?php if (!$studentIdFilled): ?>
                                        <p class="id-hint">Menggunakan ID anggota</p>
                                    <?php endif; ?>
                                </td>
                                <td class="id-meta text-center">
                                    <div class="id-label">ID Anggota</div>
                                    <div class="id-value">#<?php echo (int)$anggota['id_anggota']; ?></div>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($anggota['nama']); ?>
                                </td>
                                <td class="program-cell" title="<?php echo $programStudiDisplay; ?>"><?php echo $programStudiDisplay; ?></td>
                                <td class="email-cell" title="<?php echo htmlspecialchars($anggota['email']); ?>"><?php echo htmlspecialchars($anggota['email']); ?></td>
                                <td class="text-center">
                                    <?php
                                    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ?");
                                    $stmt->bind_param("i", $anggota['id_anggota']);
                                    $stmt->execute();
                                    $total_pinjam = $stmt->get_result()->fetch_assoc()['total'];
                                    echo $total_pinjam;
                                    ?>
                                </td>
                                <td>
                                    <?php echo isset($anggota['created_at']) ? format_date($anggota['created_at']) : '-'; ?>
                                </td>
                                <td class="table-actions">
                                    <button onclick="showEditModal(<?php echo $anggota['id_anggota']; ?>)"
                                            class="btn btn-outline btn-sm" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmDelete(<?php echo $anggota['id_anggota']; ?>, '<?php echo htmlspecialchars($anggota['nama']); ?>')"
                                            class="btn btn-danger btn-sm" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Anggota</h3>
                <p class="text-gray-500 mb-6">
                    Belum ada anggota yang terdaftar. Tambahkan anggota pertama sekarang!
                </p>
                <button onclick="showAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus mr-2"></i>Tambah Anggota
                </button>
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

<!-- Add/Edit Modal -->
<div id="anggotaModal" class="modal-overlay fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4">
    <div class="modal-panel bg-white rounded-lg max-w-2xl w-full">
        <div class="modal-header flex justify-between items-center px-8 py-4">
            <h3 class="text-xl font-semibold pl-2" id="modalTitle">Tambah Anggota</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="anggotaForm" method="POST" class="px-8 py-6">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="anggotaId">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Informasi Pribadi -->
                <div class="space-y-4">
                    <h4 class="text-lg font-medium text-gray-900 border-b pb-2">Informasi Pribadi</h4>
                    
                    <div>
                        <label for="nama" class="form-label">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" id="nama" name="nama" required
                               class="form-control"
                               placeholder="Masukkan nama lengkap">
                    </div>
                    
                    <div>
                        <label for="student_id" class="form-label">NIM / ID Mahasiswa
                            <?php if ($student_id_field): ?><span class="text-red-500">*</span><?php endif; ?>
                        </label>
                        <input type="text" id="student_id" name="student_id"
                               class="form-control"
                               placeholder="Contoh: 2410501001"
                               <?php echo $student_id_field ? 'required' : ''; ?>>
                        <?php if (!$student_id_field): ?>
                            <p class="text-xs text-gray-500 mt-1">Opsional: Kolom NIM tidak tersedia di database</p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label for="program_studi" class="form-label">Program Studi
                            <?php if ($program_studi_field): ?><span class="text-red-500">*</span><?php endif; ?>
                        </label>
                        <select id="program_studi" name="program_studi"
                                class="form-control"
                                <?php echo $program_studi_field ? 'required' : ''; ?>>
                            <option value="">-- Pilih Program Studi --</option>
                            <option value="D3 - Sistem Informasi">D3 - Sistem Informasi</option>
                            <option value="D3 - Manajemen Informatika">D3 - Manajemen Informatika</option>
                            <option value="S1 - Sistem Informasi">S1 - Sistem Informasi</option>
                            <option value="S1 - Teknik Informatika">S1 - Teknik Informatika</option>
                            <option value="S1 - Manajemen">S1 - Manajemen</option>
                            <option value="S1 - Akuntansi">S1 - Akuntansi</option>
                        </select>
                        <?php if (!$program_studi_field): ?>
                            <p class="text-xs text-gray-500 mt-1">Opsional: Kolom program studi tidak tersedia di database</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Informasi Kontak -->
                <div class="space-y-4">
                    <h4 class="text-lg font-medium text-gray-900 border-b pb-2">Informasi Kontak</h4>
                    
                    <div>
                        <label for="email" class="form-label">Email <span class="text-red-500">*</span></label>
                        <input type="email" id="email" name="email" required
                               class="form-control"
                               placeholder="contoh@email.com">
                    </div>
                    
                    <div>
                        <label for="phone" class="form-label">Nomor HP
                            <?php if ($phone_field): ?><span class="text-red-500">*</span><?php endif; ?>
                        </label>
                        <input type="tel" id="phone" name="phone"
                               class="form-control"
                               placeholder="08xxxxxxxxxx"
                               <?php echo $phone_field ? 'required' : ''; ?>>
                        <?php if (!$phone_field): ?>
                            <p class="text-xs text-gray-500 mt-1">Opsional: Kolom nomor HP tidak tersedia di database</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Informasi Akun -->
                <div class="space-y-4">
                    <h4 class="text-lg font-medium text-gray-900 border-b pb-2">Informasi Akun</h4>
                    
                    <div>
                        <label for="username" class="form-label">Username
                            <?php if ($username_field): ?><span class="text-red-500">*</span><?php endif; ?>
                        </label>
                        <input type="text" id="username" name="username"
                               class="form-control"
                               placeholder="Masukkan username"
                               <?php echo $username_field ? 'required' : ''; ?>>
                        <?php if (!$username_field): ?>
                            <p class="text-xs text-gray-500 mt-1">Opsional: Kolom username tidak tersedia di database</p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label for="password" class="form-label">
                            Password <span class="text-red-500">*</span>
                            <span id="passwordNote" class="text-gray-500 text-sm font-normal"></span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   class="form-control pr-10"
                                   placeholder="Minimal 6 karakter">
                            <button type="button" onclick="togglePassword('password', 'togglePasswordIcon')"
                                    class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                <i id="togglePasswordIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="mt-2">
                            <div class="flex items-center space-x-2 text-xs">
                                <i class="fas fa-info-circle text-gray-400"></i>
                                <span class="text-gray-600">Gunakan minimal 6 karakter dengan kombinasi huruf dan angka</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tips -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-lightbulb text-blue-400"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">Tips Pendaftaran</h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Pastikan data yang dimasukkan sudah benar</li>
                                    <li>Email akan digunakan untuk login dan notifikasi</li>
                                    <li>Password disarankan menggunakan kombinasi huruf besar, kecil, dan angka</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-8 pt-6 border-t border-gray-200">
                <button type="button" onclick="closeModal()" class="btn btn-outline px-6">
                    <i class="fas fa-times mr-2"></i>Batal
                </button>
                <button type="submit" class="btn btn-primary px-6">
                    <i class="fas fa-save mr-2"></i>Simpan Anggota
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
const studentIdInput = document.getElementById('student_id');
const programStudiInput = document.getElementById('program_studi');
const phoneInput = document.getElementById('phone');
const usernameInput = document.getElementById('username');

function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Anggota';
    document.getElementById('formAction').value = 'add';
    document.getElementById('anggotaId').value = '';
    document.getElementById('passwordNote').textContent = '';
    document.getElementById('password').required = true;
    document.getElementById('anggotaForm').reset();
    
    // Reset all form fields
    const form = document.getElementById('anggotaForm');
    form.reset();
    
    // Clear any existing values
    if (studentIdInput) studentIdInput.value = '';
    if (programStudiInput) programStudiInput.value = '';
    if (phoneInput) phoneInput.value = '';
    if (usernameInput) usernameInput.value = '';
    
    // Set required attributes for add mode
    if (studentIdInput && studentIdInput.dataset.field) studentIdInput.required = true;
    if (programStudiInput && programStudiInput.dataset.field) programStudiInput.required = true;
    if (phoneInput && phoneInput.dataset.field) phoneInput.required = true;
    if (usernameInput && usernameInput.dataset.field) usernameInput.required = true;
    
    document.getElementById('anggotaModal').classList.remove('hidden');
}

function showEditModal(id) {
    document.getElementById('modalTitle').textContent = 'Edit Anggota';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('anggotaId').value = id;
    document.getElementById('passwordNote').textContent = '(Kosongkan jika tidak ingin mengubah)';
    document.getElementById('password').required = false;
    
    // Load member data
    fetch('<?php echo BASE_URL; ?>api/get_anggota.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const anggota = data.anggota;
                document.getElementById('nama').value = anggota.nama;
                document.getElementById('email').value = anggota.email;
                document.getElementById('password').value = '';
                if (studentIdInput) {
                    const column = studentIdInput.dataset.field;
                    studentIdInput.value = column && anggota[column] ? anggota[column] : '';
                }
                if (programStudiInput) {
                    const column = programStudiInput.dataset.field;
                    programStudiInput.value = column && anggota[column] ? anggota[column] : '';
                }
                if (phoneInput) {
                    const column = phoneInput.dataset.field;
                    phoneInput.value = column && anggota[column] ? anggota[column] : '';
                }
                if (usernameInput) {
                    const column = usernameInput.dataset.field;
                    usernameInput.value = column && anggota[column] ? anggota[column] : '';
                }
                document.getElementById('anggotaModal').classList.remove('hidden');
            } else {
                showAlert.error('Error', 'Gagal memuat data anggota');
            }
        })
        .catch(error => {
            showAlert.error('Error', 'Terjadi kesalahan');
        });
}

function closeModal() {
    document.getElementById('anggotaModal').classList.add('hidden');
    document.getElementById('anggotaForm').reset();
}

function confirmDelete(id, name) {
    showAlert.confirm(
        'Hapus Anggota',
        `Apakah Anda yakin ingin menghapus anggota "${name}"? Tindakan ini tidak dapat dibatalkan.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        },
        'Ya, Hapus',
        'Batal'
    );
}

function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Close modal when clicking outside
document.getElementById('anggotaModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Form validation
document.getElementById('anggotaForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const action = document.getElementById('formAction').value;
    
    const requireField = (input, message) => {
        if (input && !input.disabled && !input.value.trim()) {
            e.preventDefault();
            showAlert.error('Error', message);
            return false;
        }
        return true;
    };
    
    if (!requireField(studentIdInput, 'NIM wajib diisi')) return;
    if (!requireField(programStudiInput, 'Program studi wajib diisi')) return;
    if (!requireField(phoneInput, 'Nomor HP wajib diisi')) return;
    if (!requireField(usernameInput, 'Username wajib diisi')) return;
    
    if (action === 'add' && password.length < 6) {
        e.preventDefault();
        showAlert.error('Error', 'Password minimal 6 karakter');
        return false;
    }
    
    if (action === 'edit' && password && password.length < 6) {
        e.preventDefault();
        showAlert.error('Error', 'Password minimal 6 karakter');
        return false;
    }
});

// Auto-submit search form
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        const searchValue = this.value;
        const url = new URL(window.location);
        if (searchValue) {
            url.searchParams.set('search', searchValue);
        } else {
            url.searchParams.delete('search');
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
});
</script>
