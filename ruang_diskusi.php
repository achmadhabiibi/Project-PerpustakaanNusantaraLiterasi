<?php
require_once 'config.php';
$page_title = 'Ruang Diskusi';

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
    if ($foto && file_exists(__DIR__ . '/assets/images/room/' . $foto)) {
        return BASE_URL . 'assets/images/room/' . $foto;
    }
    
    // Check if custom photo exists in assets/images/
    if ($foto && file_exists(__DIR__ . '/assets/images/' . $foto)) {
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

function get_room_image_url(array $room): string
{
    return resolve_room_image($room);
}

const ROOM_DESC_FILE = __DIR__ . '/data/room_descriptions.json';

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

function get_room_description_from_store(int $id): string
{
    global $room_description_store;
    return $room_description_store[$id]['deskripsi'] ?? '';
}

function resolve_room_description(array $room): string
{
    global $deskripsi_column;
    if (!empty($room['deskripsi'])) {
        return $room['deskripsi'];
    }
    if ($deskripsi_column && !empty($room[$deskripsi_column])) {
        return $room[$deskripsi_column];
    }
    return 'Deskripsi ruang belum tersedia.';
}

// Check database columns
$foto_column = table_column_exists($conn, 'ruang_diskusi', 'foto') ? 'foto' : null;
$deskripsi_column = table_column_exists($conn, 'ruang_diskusi', 'deskripsi') ? 'deskripsi' : null;
$google_calendar_column = table_column_exists($conn, 'ruang_diskusi', 'google_calendar') ? 'google_calendar' : null;

// Get all rooms
$rooms = [];
$result = $conn->query("SELECT * FROM ruang_diskusi ORDER BY nama_ruang ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get description from JSON store first, then from database
        $room_desc = get_room_description_from_store((int)$row['id_ruang']);
        if (!$room_desc && $deskripsi_column) {
            $room_desc = $row[$deskripsi_column] ?? '';
        }
        $row['deskripsi'] = $room_desc ?: '';
        $rooms[] = $row;
    }
}

// Get today's bookings for each room
$today_bookings = [];
foreach ($rooms as $room) {
    $room_id = $room['id_ruang'];
    $today = date('Y-m-d');
    
    $sql = "SELECT * FROM booking_ruang WHERE id_ruang = ? AND tanggal = ? AND status IN ('Pending', 'Disetujui') ORDER BY jam_mulai";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $room_id, $today);
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $today_bookings[$room_id] = $bookings;
}
?>

<?php include 'includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="text-center">
            <h1 class="text-4xl font-bold mb-4">Ruang Diskusi</h1>
            <p class="text-xl text-blue-100">
                Pesan ruang diskusi nyaman untuk kegiatan belajar kelompok atau meeting Anda
            </p>
        </div>
    </div>
</section>

<!-- Room Filter Section -->
<section class="py-8 bg-white border-b">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row justify-between items-center">
            <div>
                <h2 class="text-2xl font-semibold text-gray-800">Pilih Ruang Diskusi</h2>
                <p class="text-gray-600">
                    <?php echo count($rooms); ?> ruang tersedia untuk dibooking
                </p>
            </div>
            
            <div class="mt-4 md:mt-0">
                <div class="flex items-center space-x-4">
                    <span class="flex items-center">
                        <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
                        Tersedia
                    </span>
                    <span class="flex items-center">
                        <span class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></span>
                        Terbatas
                    </span>
                    <span class="flex items-center">
                        <span class="w-3 h-3 bg-red-500 rounded-full mr-2"></span>
                        Penuh
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Rooms Grid -->
<section class="py-12 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="room-grid">
            <?php foreach ($rooms as $index => $room): ?>
                <?php
                $room_id = $room['id_ruang'];
                $today_bookings_room = isset($today_bookings[$room_id]) ? $today_bookings[$room_id] : [];
                $current_time = date('H:i:s');
                $is_available_now = true;
                
                // Check if room is available now
                foreach ($today_bookings_room as $booking) {
                    if ($current_time >= $booking['jam_mulai'] && $current_time <= $booking['jam_selesai']) {
                        $is_available_now = false;
                        break;
                    }
                }
                
                // Count today's bookings
                $today_booking_count = count($today_bookings_room);
                $availability_status = $is_available_now ? 'available' : 'busy';
                ?>
                
                <?php
                $room_image_url = htmlspecialchars(get_room_image_url($room), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="room-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="relative">
                        <img src="<?php echo $room_image_url; ?>"
                             alt="<?php echo htmlspecialchars($room['nama_ruang']); ?>"
                             class="room-image">
                        <div class="absolute top-4 right-4">
                            <?php if ($is_available_now): ?>
                                <span class="status-badge status-badge--approved">Tersedia Sekarang</span>
                            <?php else: ?>
                                <span class="status-badge status-badge--pending">Sedang Digunakan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="room-info">
                        <h3 class="room-name"><?php echo htmlspecialchars($room['nama_ruang']); ?></h3>

                        <div class="space-y-3">
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-users mr-3 text-blue-600"></i>
                                <span>Kapasitas: <?php echo isset($room['kapasitas']) ? (int)$room['kapasitas'] : 0; ?> orang</span>
                            </div>

                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-calendar-day mr-3 text-blue-600"></i>
                                <span><?php echo $today_booking_count; ?> booking hari ini</span>
                            </div>

                            <div class="text-gray-600">
                                <i class="fas fa-info-circle mr-3 text-blue-600"></i>
                                <p><?php echo htmlspecialchars(resolve_room_description($room)); ?></p>
                            </div>
                        </div>
                        
                        <div class="mt-4 flex flex-col space-y-2">
                            <?php if (is_anggota()): ?>
                                <button type="button"
                                        class="btn btn-primary btn-sm w-full"
                                        onclick="showBookingModal(<?php echo (int)$room_id; ?>, '<?php echo htmlspecialchars($room['nama_ruang'], ENT_QUOTES); ?>', <?php echo (int)($room['kapasitas'] ?? 0); ?>)">
                                    <i class="fas fa-calendar-plus mr-2"></i>Pesan Sekarang
                                </button>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>login_anggota.php" class="btn btn-primary btn-sm w-full">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Login untuk Memesan
                                </a>
                            <?php endif; ?>
                            <button type="button"
                                    class="btn btn-outline btn-sm w-full"
                                    onclick="showSchedule(<?php echo (int)$room_id; ?>)">
                                <i class="fas fa-calendar-alt mr-2"></i>Lihat Jadwal
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($rooms)): ?>
            <div class="text-center py-12">
                <i class="fas fa-door-open text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Ruang Diskusi</h3>
                <p class="text-gray-500">
                    Ruang diskusi akan segera tersedia. Silakan cek kembali nanti.
                </p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Booking Guidelines Section -->
<section class="py-12 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-4xl mx-auto">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Panduan Pemesanan</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex items-start space-x-4">
                    <div class="bg-purple-100 w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-purple-600 font-semibold">1</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-2">Login sebagai Member</h3>
                        <p class="text-gray-600 text-sm">
                            Pastikan Anda sudah login sebagai anggota perpustakaan untuk dapat memesan ruang.
                        </p>
                    </div>
                </div>
                
                <div class="flex items-start space-x-4">
                    <div class="bg-purple-100 w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-purple-600 font-semibold">2</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-2">Pilih Ruang dan Waktu</h3>
                        <p class="text-gray-600 text-sm">
                            Pilih ruang yang tersedia dan tentukan tanggal serta jam penggunaan.
                        </p>
                    </div>
                </div>
                
                <div class="flex items-start space-x-4">
                    <div class="bg-purple-100 w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-purple-600 font-semibold">3</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-2">Tunggu Konfirmasi</h3>
                        <p class="text-gray-600 text-sm">
                            Admin akan memproses pemesanan Anda. Status dapat dicek di menu "Booking Saya".
                        </p>
                    </div>
                </div>
                
                <div class="flex items-start space-x-4">
                    <div class="bg-purple-100 w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-purple-600 font-semibold">4</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-2">Gunakan Ruang</h3>
                        <p class="text-gray-600 text-sm">
                            Setelah disetujui, Anda dapat menggunakan ruang sesuai jadwal yang ditentukan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Booking Modal -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden lg:flex">
        <div class="bg-gradient-to-br from-blue-600 to-purple-600 text-white p-6 lg:w-2/5 flex flex-col justify-between">
            <div>
                <h3 class="text-2xl font-semibold mb-2">Pesan Ruang</h3>
                <p class="text-blue-100 text-sm">Lengkapi data berikut dan admin akan segera meninjau permintaan Anda.</p>
            </div>
            <div class="mt-6 space-y-3 text-sm">
                <div class="flex items-center">
                    <i class="fas fa-shield-alt mr-3"></i>
                    <span>Konfirmasi manual oleh petugas</span>
                </div>
                <div class="flex items-center">
                    <i class="fas fa-info-circle mr-3"></i>
                    <span>Pastikan jadwal tidak bertabrakan</span>
                </div>
            </div>
            <button onclick="closeBookingModal()" class="mt-6 inline-flex items-center justify-center px-4 py-2 bg-white/20 hover:bg-white/30 rounded-full transition">
                <i class="fas fa-times mr-2"></i>Tutup
            </button>
        </div>
        <div class="p-6 lg:w-3/5">
            <form id="bookingForm" method="POST" action="<?php echo BASE_URL; ?>process_booking.php" class="space-y-5">
                <input type="hidden" name="id_ruang" id="roomId">

                <div>
                    <label class="form-label">Ruang Diskusi</label>
                    <input type="text" id="roomName" readonly class="form-control bg-gray-100 font-semibold">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" id="bookingDate" required
                               class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div>
                        <label class="form-label">Jumlah Peserta</label>
                        <div class="relative">
                            <input type="number" name="jumlah_peserta" id="jumlahPeserta"
                                   min="1" required class="form-control pr-20">
                            <span class="absolute inset-y-0 right-3 flex items-center text-xs text-gray-500">
                                Maks <span id="maxCapacity" class="ml-1 font-semibold"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" name="jam_mulai" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" name="jam_selesai" required class="form-control">
                    </div>
                </div>

                <div>
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" rows="3" class="form-control"
                              placeholder="Contoh: Presentasi tim, diskusi tugas akhir, dsb."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-full flex items-center justify-center gap-2">
                    <i class="fas fa-paper-plane"></i>Kirim Permintaan
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Schedule Modal -->
<div id="scheduleModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold">Jadwal Ruang</h3>
            <button onclick="closeScheduleModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <div id="scheduleContent">
            <!-- Schedule will be loaded here -->
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function showBookingModal(roomId, roomName, capacity) {
    document.getElementById('roomId').value = roomId;
    document.getElementById('roomName').value = roomName;
    document.getElementById('maxCapacity').textContent = capacity;
    document.getElementById('jumlahPeserta').max = capacity;
    
    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('bookingDate').min = today;
    document.getElementById('bookingDate').value = today;
    
    document.getElementById('bookingModal').classList.remove('hidden');
}

function closeBookingModal() {
    document.getElementById('bookingModal').classList.add('hidden');
    document.getElementById('bookingForm').reset();
}

function showSchedule(roomId) {
    const scheduleContent = document.getElementById('scheduleContent');
    scheduleContent.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl"></i></div>';
    
    fetch('<?php echo BASE_URL; ?>api/get_room_schedule.php?id=' + roomId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = '<div class="space-y-4">';
                
                if (data.bookings.length === 0) {
                    html += '<p class="text-gray-500 text-center">Tidak ada jadwal booking untuk ruang ini.</p>';
                } else {
                    html += '<div class="overflow-x-auto">';
                    html += '<table class="table">';
                    html += '<thead><tr><th>Tanggal</th><th>Jam</th><th>Status</th><th>Pemesan</th></tr></thead>';
                    html += '<tbody>';
                    
                    data.bookings.forEach(booking => {
                        const statusClass = booking.status === 'Disetujui' ? 'status-badge--approved' :
                                         booking.status === 'Pending' ? 'status-badge--pending' :
                                         booking.status === 'Selesai' ? 'status-badge--done' : 'status-badge--rejected';
                        
                        let statusLabel = booking.status;
                        if (booking.status === 'Selesai') {
                            statusLabel = 'SELESAI';
                        }
                        
                        html += '<tr>';
                        html += '<td>' + formatDate(booking.tanggal) + '</td>';
                        html += '<td>' + booking.jam_mulai + ' - ' + booking.jam_selesai + '</td>';
                        html += '<td><span class="status-badge ' + statusClass + '">' + statusLabel + '</span></td>';
                        html += '<td>' + booking.nama_anggota + '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table></div>';
                }
                
                html += '</div>';
                scheduleContent.innerHTML = html;
            } else {
                scheduleContent.innerHTML = '<p class="text-red-500 text-center">Gagal memuat jadwal.</p>';
            }
        })
        .catch(error => {
            scheduleContent.innerHTML = '<p class="text-red-500 text-center">Terjadi kesalahan.</p>';
        });
    
    document.getElementById('scheduleModal').classList.remove('hidden');
}

function closeScheduleModal() {
    document.getElementById('scheduleModal').classList.add('hidden');
}

function formatDate(dateString) {
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

// Close modals when clicking outside
document.getElementById('bookingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});

document.getElementById('scheduleModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeScheduleModal();
    }
});
</script>
