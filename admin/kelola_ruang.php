<?php
require_once '../config.php';

function table_column_exists(mysqli $conn, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return $cache[$key] = false;
    }

    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '{$column}'");
        $cache[$key] = $result && $result->num_rows > 0;
    } catch (mysqli_sql_exception $e) {
        error_log("Schema check failed for {$table}.{$column}: " . $e->getMessage());
        $cache[$key] = false;
    }

    return $cache[$key];
}

function resolve_room_image(array $room): string
{
    global $foto_column;
    $foto = $foto_column ? ($room[$foto_column] ?? '') : '';
    
    // Check if custom photo exists in assets/images/room/
    if ($foto && file_exists(__DIR__ . '/../assets/images/room/' . $foto)) {
        return BASE_URL . 'assets/images/room/' . $foto;
    }
    
    // Check if custom photo exists in assets/images/
    if ($foto && file_exists(__DIR__ . '/../assets/images/' . $foto)) {
        return BASE_URL . 'assets/images/' . $foto;
    }

    // Room-specific images based on room name
    $room_name = strtolower($room['nama_ruang'] ?? '');
    
    // Define room-specific images (using local assets/images/room/ directory)
    $room_images = [
        'diponegoro' => BASE_URL . 'assets/images/room/diponegoro.png?v=20241124',
        'soedirman'  => BASE_URL . 'assets/images/room/soedirman.png?v=20241124',
        'kartini'    => BASE_URL . 'assets/images/room/kartini.png?v=20241124',
        'pattimura'  => BASE_URL . 'assets/images/room/pattimura.png?v=20241124',
        'jati'       => BASE_URL . 'assets/images/room/jati.png?v=20241124',
        'anggrek'    => BASE_URL . 'assets/images/room/anggrek.jpg?v=20241124',
        'mawar'      => BASE_URL . 'assets/images/room/mawar.jpg?v=20241124',
        'a'          => BASE_URL . 'assets/images/room/a.jpg?v=20241124',
        'b'          => BASE_URL . 'assets/images/room/b.jpg?v=20241124',
        'c'          => BASE_URL . 'assets/images/room/c.jpg?v=20241124',
    ];

    // Try to match room name with predefined images
    foreach ($room_images as $key => $url) {
        if (strpos($room_name, $key) !== false) {
            return $url;
        }
    }

    // Generate unique image based on room name hash
    if (!empty($room_name)) {
        $hash = md5($room_name);
        $seed = substr($hash, 0, 8);
        return "https://picsum.photos/seed/{$seed}/900/600.jpg";
    }

    return "https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=900&q=80&sig=defaultroom";
}

const ROOM_DESC_FILE = __DIR__ . '/../data/room_descriptions.json';

$room_description_store = [];
if (empty($room_description_store)) {
    $room_description_store = load_room_descriptions();
}

function load_room_descriptions(): array
{
    if (!file_exists(ROOM_DESC_FILE)) {
        return [];
    }
    $json = file_get_contents(ROOM_DESC_FILE);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function save_room_descriptions(array $data): void
{
    $dir = dirname(ROOM_DESC_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents(ROOM_DESC_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function get_room_description_from_store(int $id): string
{
    global $room_description_store;
    return $room_description_store[$id]['deskripsi'] ?? '';
}

function set_room_description_in_store(int $id, string $deskripsi): void
{
    global $room_description_store;
    $room_description_store[$id]['deskripsi'] = $deskripsi;
    save_room_descriptions($room_description_store);
}

function delete_room_description_from_store(int $id): void
{
    global $room_description_store;
    if (isset($room_description_store[$id])) {
        unset($room_description_store[$id]);
        save_room_descriptions($room_description_store);
    }
}

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

// Use the function from config.php instead
$deskripsi_column = db_column_exists($conn, 'ruang_diskusi', 'deskripsi') ? 'deskripsi' : null;
$lokasi_column = db_column_exists($conn, 'ruang_diskusi', 'lokasi') ? 'lokasi' : null;
$foto_column = db_column_exists($conn, 'ruang_diskusi', 'foto') ? 'foto' : null;
$google_calendar_column = db_column_exists($conn, 'ruang_diskusi', 'google_calendar') ? 'google_calendar' : null;

$page_title = 'Kelola Ruang Diskusi';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add') {
        $nama_ruang = clean_input($_POST['nama_ruang']);
        $kapasitas = (int)$_POST['kapasitas'];
        $deskripsi_input = clean_input($_POST['deskripsi']);
        $deskripsi = $deskripsi_column ? $deskripsi_input : '';
        $google_calendar = $google_calendar_column ? clean_input($_POST['google_calendar']) : '';
        
        $errors = [];
        
        if (empty($nama_ruang)) $errors[] = 'Nama ruang wajib diisi';
        if (empty($kapasitas)) $errors[] = 'Kapasitas wajib diisi';
        if ($kapasitas < 1) $errors[] = 'Kapasitas minimal 1 orang';
        if ($deskripsi_column && empty($deskripsi)) $errors[] = 'Deskripsi wajib diisi';
        
        // Validate Google Calendar URL if provided
        if ($google_calendar_column && !empty($google_calendar)) {
            if (!filter_var($google_calendar, FILTER_VALIDATE_URL) || strpos($google_calendar, 'calendar.google.com') === false) {
                $errors[] = 'Link Google Calendar tidak valid';
            }
        }
        
        // Handle file upload
        $foto = 'default-room.png';
        if ($foto_column && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['foto']['type'], $allowed_types)) {
                $errors[] = 'Format foto harus JPEG, PNG, atau GIF';
            }
            
            if ($_FILES['foto']['size'] > $max_size) {
                $errors[] = 'Ukuran foto maksimal 2MB';
            }
            
            if (empty($errors)) {
                $upload_dir = '../assets/images/room/';
                $file_name = time() . '_' . basename($_FILES['foto']['name']);
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto = $file_name;
                } else {
                    $errors[] = 'Gagal mengupload foto';
                }
            }
        }
        
        if (empty($errors)) {
            $columns = ['nama_ruang', 'kapasitas'];
            $placeholders = ['?', '?'];
            $types = 'si';
            $values = [$nama_ruang, $kapasitas];
            
            if ($deskripsi_column) {
                $columns[] = $deskripsi_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $deskripsi;
            }
            if ($foto_column) {
                $columns[] = $foto_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $foto;
            }
            if ($lokasi_column) {
                $columns[] = $lokasi_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = clean_input($_POST['lokasi'] ?? '');
            }
            if ($google_calendar_column) {
                $columns[] = $google_calendar_column;
                $placeholders[] = '?';
                $types .= 's';
                $values[] = $google_calendar;
            }
            
            $sql = "INSERT INTO ruang_diskusi (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            
            // Debug logging
            error_log("Room Add Debug - SQL: " . $sql);
            error_log("Room Add Debug - Types: " . $types);
            error_log("Room Add Debug - Values: " . print_r($values, true));
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                error_log("Room Add Debug - Prepare failed: " . $conn->error);
                $errors[] = 'Prepare statement failed: ' . $conn->error;
            } else {
                stmt_bind_params($stmt, $types, $values);
                
                if ($stmt->execute()) {
                    $new_id = $conn->insert_id;
                    error_log("Room Add Debug - Success! Insert ID: " . $new_id);
                    if ($deskripsi_column) {
                        set_room_description_in_store($new_id, $deskripsi_input);
                    }
                    log_activity('Tambah Ruang', "Admin menambahkan ruang: $nama_ruang");
                    $_SESSION['flash_message'] = 'Ruang berhasil ditambahkan!';
                    $_SESSION['flash_type'] = 'success';
                    redirect('admin/kelola_ruang.php');
                } else {
                    error_log("Room Add Debug - Execute failed: " . $stmt->error);
                    $errors[] = 'Gagal menambahkan ruang: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        
        // Display errors if any
        if (!empty($errors)) {
            error_log("Room Add Errors: " . print_r($errors, true));
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        $nama_ruang = clean_input($_POST['nama_ruang']);
        $kapasitas = (int)$_POST['kapasitas'];
        $deskripsi_input = clean_input($_POST['deskripsi']);
        $deskripsi = $deskripsi_column ? $deskripsi_input : '';
        $google_calendar = $google_calendar_column ? clean_input($_POST['google_calendar']) : '';
        
        $errors = [];
        
        if (empty($nama_ruang)) $errors[] = 'Nama ruang wajib diisi';
        if (empty($kapasitas)) $errors[] = 'Kapasitas wajib diisi';
        if ($kapasitas < 1) $errors[] = 'Kapasitas minimal 1 orang';
        if ($deskripsi_column && empty($deskripsi)) $errors[] = 'Deskripsi wajib diisi';
        
        // Validate Google Calendar URL if provided
        if ($google_calendar_column && !empty($google_calendar)) {
            if (!filter_var($google_calendar, FILTER_VALIDATE_URL) || strpos($google_calendar, 'calendar.google.com') === false) {
                $errors[] = 'Link Google Calendar tidak valid';
            }
        }
        
        // Handle file upload
        $foto = $_POST['current_foto']; // Keep current photo by default
        if ($foto_column && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['foto']['type'], $allowed_types)) {
                $errors[] = 'Format foto harus JPEG, PNG, atau GIF';
            }
            
            if ($_FILES['foto']['size'] > $max_size) {
                $errors[] = 'Ukuran foto maksimal 2MB';
            }
            
            if (empty($errors)) {
                $upload_dir = '../assets/images/room/';
                $file_name = time() . '_' . basename($_FILES['foto']['name']);
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    // Delete old photo if not default
                    if ($_POST['current_foto'] !== 'default-room.png' && file_exists($upload_dir . $_POST['current_foto'])) {
                        unlink($upload_dir . $_POST['current_foto']);
                    }
                    $foto = $file_name;
                } else {
                    $errors[] = 'Gagal mengupload foto';
                }
            }
        }
        
        if (empty($errors)) {
            $set = [
                "nama_ruang = ?",
                "kapasitas = ?"
            ];
            $types = 'si';
            $values = [$nama_ruang, $kapasitas];
            
            if ($deskripsi_column) {
                $set[] = "{$deskripsi_column} = ?";
                $types .= 's';
                $values[] = $deskripsi;
            }
            if ($foto_column) {
                $set[] = "{$foto_column} = ?";
                $types .= 's';
                $values[] = $foto;
            }
            if ($lokasi_column) {
                $lokasi = clean_input($_POST['lokasi'] ?? '');
                $set[] = "{$lokasi_column} = ?";
                $types .= 's';
                $values[] = $lokasi;
            }
            if ($google_calendar_column) {
                $set[] = "{$google_calendar_column} = ?";
                $types .= 's';
                $values[] = $google_calendar;
            }
            
            $types .= 'i';
            $values[] = $id;
            
            $sql = "UPDATE ruang_diskusi SET " . implode(', ', $set) . " WHERE id_ruang = ?";
            
            // Debug logging
            error_log("Room Edit Debug - SQL: " . $sql);
            error_log("Room Edit Debug - Types: " . $types);
            error_log("Room Edit Debug - Values: " . print_r($values, true));
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                error_log("Room Edit Debug - Prepare failed: " . $conn->error);
                $errors[] = 'Prepare statement failed: ' . $conn->error;
            } else {
                stmt_bind_params($stmt, $types, $values);
                
                if ($stmt->execute()) {
                    error_log("Room Edit Debug - Success! Updated ID: " . $id);
                    // Always save description to JSON store for backup
                    set_room_description_in_store($id, $deskripsi_input);
                    log_activity('Edit Ruang', "Admin mengedit ruang: $nama_ruang");
                    $_SESSION['flash_message'] = 'Ruang berhasil diperbarui!';
                    $_SESSION['flash_type'] = 'success';
                    redirect('admin/kelola_ruang.php');
                } else {
                    error_log("Room Edit Debug - Execute failed: " . $stmt->error);
                    $errors[] = 'Gagal memperbarui ruang: ' . $stmt->error;
                }
                $stmt->close();
            }
        }

        // Display errors if any
        if (!empty($errors)) {
            error_log("Room Edit Errors: " . print_r($errors, true));
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
    } elseif ($action == 'delete') {
        $id = (int)$_POST['id'];
        
        // Check if room has active bookings
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang WHERE id_ruang = ? AND status IN ('Pending', 'Disetujui')");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $active_bookings = $stmt->get_result()->fetch_assoc()['total'];
        
        if ($active_bookings > 0) {
            $_SESSION['flash_message'] = 'Tidak dapat menghapus ruang yang memiliki booking aktif!';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Get room data for logging and file deletion
            $foto_field = $foto_column ?: 'NULL';
            $stmt = $conn->prepare("SELECT nama_ruang, {$foto_field} as foto FROM ruang_diskusi WHERE id_ruang = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $room_data = $stmt->get_result()->fetch_assoc();
            
            $sql = "DELETE FROM ruang_diskusi WHERE id_ruang = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                // Delete photo file if not default
                if ($foto_column && $room_data['foto'] && $room_data['foto'] !== 'default-room.png' && file_exists('../assets/images/room/' . $room_data['foto'])) {
                    unlink('../assets/images/room/' . $room_data['foto']);
                }
                delete_room_description_from_store($id);
                
                log_activity('Hapus Ruang', "Admin menghapus ruang: " . $room_data['nama_ruang']);
                $_SESSION['flash_message'] = 'Ruang berhasil dihapus!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Gagal menghapus ruang!';
                $_SESSION['flash_type'] = 'error';
            }
        }
        
        redirect('admin/kelola_ruang.php');
    }
}

// Get search parameter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$where_clause = "1=1";
$params = [];
$types = '';

if ($search) {
    $search_param = "%$search%";
    $where_clause .= " AND (nama_ruang LIKE ?";
    $params[] = $search_param;
    $types .= 's';
    if ($deskripsi_column) {
        $where_clause .= " OR {$deskripsi_column} LIKE ?";
        $params[] = $search_param;
        $types .= 's';
    }
    $where_clause .= ")";
}

// Get total ruang
$count_sql = "SELECT COUNT(*) as total FROM ruang_diskusi WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    stmt_bind_params($stmt, $types, $params);
}
$stmt->execute();
$total_ruang = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_ruang / $limit);

// Get ruang with pagination
$sql = "SELECT * FROM ruang_diskusi WHERE $where_clause ORDER BY nama_ruang ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$bind_types = $types . 'ii';
$bind_values = array_merge($params, [$limit, $offset]);
stmt_bind_params($stmt, $bind_types, $bind_values);
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_rooms = 0;
$total_capacity = 0;
$total_bookings = 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM ruang_diskusi");
$stmt->execute();
$total_rooms = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT SUM(kapasitas) as total FROM ruang_diskusi");
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total_capacity = $result['total'] ?: 0;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking_ruang");
$stmt->execute();
$total_bookings = $stmt->get_result()->fetch_assoc()['total'];
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Ruang Diskusi</h1>
                <p class="text-purple-100">Tambah, edit, dan hapus ruang diskusi perpustakaan</p>
            </div>
            <div class="mt-4 md:mt-0" data-aos="fade-left">
                <div class="flex flex-col sm:flex-row gap-2">
                    <button onclick="showAddModal()" class="btn bg-white text-blue-600 hover:bg-gray-100">
                        <i class="fas fa-plus mr-2"></i>Tambah Ruang
                      </button>
                  </div>
              </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon primary">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_rooms; ?>">0</h3>
                    <p>Total Ruang</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon success">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_capacity; ?>">0</h3>
                    <p>Total Kapasitas</p>
                </div>
            </div>
            
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon warning">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3 class="animate-number" data-target="<?php echo $total_bookings; ?>">0</h3>
                    <p>Total Booking</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Search Section -->
<section class="py-6 bg-gray-50">
    <div class="container mx-auto px-4">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" placeholder="Cari nama atau deskripsi ruang..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="form-control pl-10">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Cari Ruang
                </button>
                <a href="kelola_ruang.php" class="btn btn-outline ml-2">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
        
        <div class="mt-4 text-gray-600">
            Menampilkan <?php echo count($rooms); ?> dari <?php echo $total_ruang; ?> ruang
        </div>
    </div>
</section>

<!-- Rooms Grid -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <?php if (!empty($rooms)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($rooms as $index => $room): ?>
                    <div class="room-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="relative">
                            <img src="<?php echo resolve_room_image($room); ?>" 
                                 alt="<?php echo htmlspecialchars($room['nama_ruang']); ?>" 
                                 class="room-image">
                        </div>
                        
                        <div class="room-info">
                            <h3 class="room-name"><?php echo htmlspecialchars($room['nama_ruang']); ?></h3>
                            
                            <div class="space-y-2">
                                    <div class="flex items-center text-gray-600">
                                        <i class="fas fa-users mr-2 text-purple-600"></i>
                                        <span>Kapasitas: <?php echo isset($room['kapasitas']) ? (int)$room['kapasitas'] : 0; ?> orang</span>
                                    </div>
                                
                                <div class="text-gray-600">
                                    <?php
                                    $room_desc = get_room_description_from_store((int)$room['id_ruang']);
                                    if (!$room_desc && $deskripsi_column) {
                                        $room_desc = $room[$deskripsi_column] ?? '';
                                    }
                                    ?>
                                    <p class="text-sm line-clamp-3"><?php echo htmlspecialchars($room_desc ?: 'Tidak ada deskripsi'); ?></p>
                                </div>
                            </div>
                            
                            <div class="mt-4 flex flex-col space-y-3">
                                <div class="flex justify-between items-center">
                                    <div class="flex space-x-1">
                                        <button onclick="showEditModal(<?php echo $room['id_ruang']; ?>)"
                                                class="btn btn-outline btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $room['id_ruang']; ?>, '<?php echo htmlspecialchars($room['nama_ruang']); ?>')"
                                                class="btn btn-danger btn-sm" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    
                                    <a href="booking_list.php?id_ruang=<?php echo $room['id_ruang']; ?>"
                                       class="text-purple-600 hover:text-purple-800 text-sm">
                                        Lihat Booking &rarr;
                                    </a>
                                </div>
                                
                                <?php if ($google_calendar_column && !empty($room[$google_calendar_column])): ?>
                                <div class="flex justify-center">
                                    <a href="<?php echo htmlspecialchars($room[$google_calendar_column]); ?>"
                                       target="_blank"
                                       class="btn btn-google-calendar btn-sm w-full justify-center"
                                       title="Buka Google Calendar">
                                        <i class="fab fa-google mr-2"></i>Google Calendar
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-door-open text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Ruang</h3>
                <p class="text-gray-500 mb-6">
                    Belum ada ruang diskusi. Tambahkan ruang pertama sekarang!
                </p>
                <button onclick="showAddModal()" class="btn btn-primary">
                    <i class="fas fa-plus mr-2"></i>Tambah Ruang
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
<div id="ruangModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold" id="modalTitle">Tambah Ruang</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="ruangForm" method="POST" action="kelola_ruang.php" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="ruangId">
            <input type="hidden" name="current_foto" id="currentFoto">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="nama_ruang" class="form-label">Nama Ruang</label>
                    <input type="text" id="nama_ruang" name="nama_ruang" required
                           class="form-control" placeholder="Contoh: Ruang Diskusi A">
                </div>
                
                <div>
                    <label for="kapasitas" class="form-label">Kapasitas (Orang)</label>
                    <input type="number" id="kapasitas" name="kapasitas" required min="1"
                           class="form-control" placeholder="Contoh: 10">
                </div>
            </div>
            
            <div class="mt-4">
                <label for="deskripsi" class="form-label">Deskripsi</label>
                <?php if ($deskripsi_column): ?>
                    <textarea id="deskripsi" name="deskripsi" required rows="4"
                              class="form-control"
                              placeholder="Jelaskan fasilitas dan kegunaan ruang..."></textarea>
                <?php else: ?>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              class="form-control"
                              placeholder="Jelaskan fasilitas dan kegunaan ruang..."></textarea>
                    <p class="text-xs text-gray-500 mt-1">Deskripsi akan disimpan terpisah (tidak di database)</p>
                <?php endif; ?>
            </div>
            
            <?php if ($lokasi_column): ?>
            <div class="mt-4">
                <label for="lokasi" class="form-label">Lokasi</label>
                <input type="text" id="lokasi" name="lokasi"
                       class="form-control" placeholder="Lokasi/lantai/gedung">
            </div>
            <?php endif; ?>
            
            <?php if ($google_calendar_column): ?>
            <div class="mt-4">
                <label for="google_calendar" class="form-label">Link Google Calendar</label>
                <input type="url" id="google_calendar" name="google_calendar"
                       class="form-control" placeholder="https://calendar.google.com/calendar/...">
                <p class="text-xs text-gray-500 mt-1">
                    Masukkan link Google Calendar untuk ruangan ini (opsional)
                </p>
            </div>
            <?php endif; ?>
            
            <div class="mt-4">
                <label for="foto" class="form-label">Foto Ruang</label>
                <div class="flex items-center space-x-4">
                <img id="fotoPreview" src="<?php echo BASE_URL; ?>assets/images/room/default-room.png"
                     alt="Foto Preview" class="w-24 h-32 object-cover rounded border-2 border-gray-300">
                <div class="flex-1">
                    <input type="file" id="foto" name="foto" accept="image/*"
                           class="form-control" onchange="previewFoto(this)">
                    <p class="text-xs text-gray-500 mt-1">
                        Format: JPEG, PNG, GIF. Maksimal: 2MB. Upload foto ruangan ke folder assets/images/room/
                    </p>
                </div>
            </div>
            </div>
            
            <div class="flex space-x-3 mt-6">
                <button type="submit" class="btn btn-primary flex-1">
                    <i class="fas fa-save mr-2"></i>Simpan
                </button>
                <button type="button" onclick="closeModal()" class="btn btn-outline flex-1">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
const roomDeskripsiField = '<?php echo $deskripsi_column ?: ''; ?>';
const roomLokasiField = '<?php echo $lokasi_column ?: ''; ?>';
const roomFotoField = '<?php echo $foto_column ?: ''; ?>';
const roomGoogleCalendarField = '<?php echo $google_calendar_column ?: ''; ?>';
const defaultRoomPhoto = '<?php echo BASE_URL; ?>assets/images/room/default-room.png';
const photoBaseUrl = '<?php echo BASE_URL; ?>assets/images/room/';
const roomDescriptions = <?php echo json_encode($room_description_store, JSON_UNESCAPED_UNICODE); ?>;

function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Ruang';
    document.getElementById('formAction').value = 'add';
    document.getElementById('ruangId').value = '';
    document.getElementById('currentFoto').value = '';
    document.getElementById('ruangForm').reset();
    document.getElementById('fotoPreview').src = defaultRoomPhoto;
    document.getElementById('ruangModal').classList.remove('hidden');
}

function showEditModal(id) {
    document.getElementById('modalTitle').textContent = 'Edit Ruang';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('ruangId').value = id;
    
    // Load room data
    fetch('<?php echo BASE_URL; ?>api/get_ruang.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const ruang = data.ruang;
                document.getElementById('nama_ruang').value = ruang.nama_ruang;
                document.getElementById('kapasitas').value = ruang.kapasitas;
                
                // Priority: JSON store > database field > empty
                const descValue = (roomDescriptions[id] && roomDescriptions[id].deskripsi) ||
                                (ruang.deskripsi_json || '') ||
                                (roomDeskripsiField ? (ruang[roomDeskripsiField] || '') : '');
                const descInput = document.getElementById('deskripsi');
                if (descInput) descInput.value = descValue || '';
                
                const lokasiInput = document.getElementById('lokasi');
                if (lokasiInput) {
                    lokasiInput.value = roomLokasiField ? (ruang[roomLokasiField] || '') : '';
                }
                
                const googleCalendarInput = document.getElementById('google_calendar');
                if (googleCalendarInput) {
                    googleCalendarInput.value = roomGoogleCalendarField ? (ruang[roomGoogleCalendarField] || '') : '';
                }
                
                const fotoName = roomFotoField ? (ruang[roomFotoField] || 'default-room.png') : 'default-room.png';
                document.getElementById('currentFoto').value = fotoName;
                document.getElementById('fotoPreview').src = photoBaseUrl + fotoName;
                document.getElementById('ruangModal').classList.remove('hidden');
            } else {
                showAlert.error('Error', 'Gagal memuat data ruang');
            }
        })
        .catch(error => {
            showAlert.error('Error', 'Terjadi kesalahan');
        });
}

function closeModal() {
    document.getElementById('ruangModal').classList.add('hidden');
    document.getElementById('ruangForm').reset();
    document.getElementById('fotoPreview').src = defaultRoomPhoto;
}

function previewFoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('fotoPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function confirmDelete(id, name) {
    showAlert.confirm(
        'Hapus Ruang',
        `Apakah Anda yakin ingin menghapus ruang "${name}"? Tindakan ini tidak dapat dibatalkan.`,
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

// Close modal when clicking outside
document.getElementById('ruangModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>
