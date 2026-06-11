<?php
require_once 'config.php';
$page_title = 'Beranda';

// Get statistics for dashboard
$total_buku = 0;
$total_anggota = 0;
$total_peminjaman = 0;
$total_ruang = 0;

$result = $conn->query("SELECT COUNT(*) as total FROM buku");
if ($result) $total_buku = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM anggota");
if ($result) $total_anggota = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM peminjaman_buku WHERE status = 'Dipinjam'");
if ($result) $total_peminjaman = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM ruang_diskusi");
if ($result) $total_ruang = $result->fetch_assoc()['total'];

// Get latest books
$latest_books = [];
$book_penulis_column = buku_column_optional($conn, 'penulis', ['pengarang']);
$book_kategori_column = buku_column_optional($conn, 'kategori', ['kategori_buku']);
$book_stok_column = buku_column_optional($conn, 'stok', ['jumlah_eksemplar', 'jumlah']);

$result = $conn->query("SELECT * FROM buku ORDER BY created_at DESC LIMIT 6");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $latest_books[] = normalize_book_fields($row, $book_penulis_column, $book_stok_column, $book_kategori_column);
    }
}

// Add room image resolution function (same as ruang_diskusi.php)
function resolve_room_image(array $room): string
{
    // Check if custom photo exists in assets/images/room/
    if (isset($room['foto']) && $room['foto']) {
        $foto = $room['foto'];
        if (file_exists(__DIR__ . '/assets/images/room/' . $foto)) {
            return BASE_URL . 'assets/images/room/' . $foto;
        }
        
        // Check if custom photo exists in assets/images/
        if (file_exists(__DIR__ . '/assets/images/' . $foto)) {
            return BASE_URL . 'assets/images/' . $foto;
        }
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

// Add room description loading logic (same as ruang_diskusi.php)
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

// Get available rooms
$available_rooms = [];
$result = $conn->query("SELECT * FROM ruang_diskusi ORDER BY nama_ruang ASC LIMIT 3");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get description from JSON store
        $room_desc = get_room_description_from_store((int)$row['id_ruang']);
        $row['deskripsi'] = $room_desc ?: '';
        $available_rooms[] = $row;
    }
}
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-20">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
            <div data-aos="fade-right" class="md:pl-8">
                <h1 class="text-4xl md:text-5xl font-bold mb-6">
                    Selamat Datang di Perpustakaan Nusantara Literasi
                </h1>
                <p class="text-xl mb-8 text-blue-100">
                    Temukan koleksi buku lengkap dan ruang diskusi nyaman untuk mendukung 
                    kegiatan belajar dan literasi Anda.
                </p>
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="<?php echo BASE_URL; ?>katalog.php" class="btn bg-white text-blue-600 hover:bg-gray-100 px-8 py-3">
                        <i class="fas fa-book mr-2"></i>Jelajahi Katalog
                    </a>
                    <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="btn bg-white text-blue-600 hover:bg-gray-100 px-8 py-3">
                        <i class="fas fa-door-open mr-2"></i>Pesan Ruang
                    </a>
                </div>
            </div>
            <div data-aos="fade-left" class="flex justify-center md:justify-end md:-ml-12">
                <img src="<?php echo BASE_URL; ?>assets/images/library-hero.jpg" alt="Perpustakaan Nusantara Literasi" class="rounded-lg shadow-2xl w-full max-w-xl h-80 object-cover">
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="text-center" data-aos="fade-up" data-aos-delay="100">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-book text-blue-600 text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo number_format($total_buku); ?></h3>
                <p class="text-gray-600">Koleksi Buku</p>
            </div>
            
            <div class="text-center" data-aos="fade-up" data-aos-delay="200">
                <div class="bg-green-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-users text-green-600 text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo number_format($total_anggota); ?></h3>
                <p class="text-gray-600">Anggota Aktif</p>
            </div>
            
            <div class="text-center" data-aos="fade-up" data-aos-delay="300">
                <div class="bg-yellow-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-book-open text-yellow-600 text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo number_format($total_peminjaman); ?></h3>
                <p class="text-gray-600">Buku Dipinjam</p>
            </div>
            
            <div class="text-center" data-aos="fade-up" data-aos-delay="400">
                <div class="bg-purple-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-door-open text-purple-600 text-3xl"></i>
                </div>
                <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo number_format($total_ruang); ?></h3>
                <p class="text-gray-600">Ruang Diskusi</p>
            </div>
        </div>
    </div>
</section>

<!-- Latest Books Section -->
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12" data-aos="fade-up">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Buku Terbaru</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Temukan koleksi buku terbaru yang telah ditambahkan ke perpustakaan kami
            </p>
        </div>
        
        <div class="book-grid">
            <?php foreach ($latest_books as $book): ?>
                <?php
                $judul = htmlspecialchars($book['judul'] ?? 'Tanpa Judul', ENT_QUOTES, 'UTF-8');
                $penulis = htmlspecialchars($book['penulis'] ?? 'Penulis tidak tersedia', ENT_QUOTES, 'UTF-8');
                $kategori = htmlspecialchars($book['kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8');
                $stok = isset($book['stok']) ? (int)$book['stok'] : 0;
                $cover_url = htmlspecialchars(get_book_cover_url($book), ENT_QUOTES, 'UTF-8');
                $deskripsi = htmlspecialchars(get_book_description($book), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="book-card" data-aos="fade-up" data-aos-delay="<?php echo array_search($book, $latest_books) * 100; ?>">
                    <img src="<?php echo $cover_url; ?>" 
                         alt="<?php echo $judul; ?>" 
                         class="book-cover">
                    <div class="book-info">
                        <h3 class="book-title"><?php echo $judul; ?></h3>
                        <p class="book-author">by <?php echo $penulis; ?></p>
                        <span class="book-category"><?php echo $kategori; ?></span>
                        <p class="text-sm text-gray-600 mt-2 line-clamp-3"><?php echo $deskripsi; ?></p>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-sm text-gray-500">Stok: <?php echo $stok; ?></span>
                            <a href="<?php echo BASE_URL; ?>login_anggota.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                Pinjam Buku
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-8">
            <a href="<?php echo BASE_URL; ?>katalog.php" class="btn btn-primary">
                <i class="fas fa-th-large mr-2"></i>Lihat Semua Buku
            </a>
        </div>
    </div>
</section>

<!-- Available Rooms Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12" data-aos="fade-up">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Ruang Diskusi Tersedia</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Pesan ruang diskusi nyaman untuk kegiatan belajar kelompok atau diskusi Anda
            </p>
        </div>
        
        <div class="room-grid">
            <?php foreach ($available_rooms as $room): ?>
                <?php
                $room_image_url = htmlspecialchars(get_room_image_url($room), ENT_QUOTES, 'UTF-8');
                $room_desc = isset($room['deskripsi']) ? (string)$room['deskripsi'] : '';
                ?>
                <div class="room-card" data-aos="fade-up" data-aos-delay="<?php echo array_search($room, $available_rooms) * 100; ?>">
                    <img src="<?php echo $room_image_url; ?>" 
                         alt="<?php echo htmlspecialchars($room['nama_ruang']); ?>" 
                         class="room-image">
                    <div class="room-info">
                        <h3 class="room-name"><?php echo htmlspecialchars($room['nama_ruang']); ?></h3>
                        <p class="room-capacity">
                            <i class="fas fa-users mr-2"></i>Kapasitas: <?php echo isset($room['kapasitas']) ? (int)$room['kapasitas'] : 0; ?> orang
                        </p>
                        <p class="room-description"><?php echo htmlspecialchars($room_desc ?: 'Belum ada deskripsi'); ?></p>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>login_anggota.php" class="btn btn-primary btn-sm w-full">
                                <i class="fas fa-calendar-plus mr-2"></i>Pesan Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-8">
            <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="btn btn-outline">
                <i class="fas fa-th-large mr-2"></i>Lihat Semua Ruang
            </a>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12" data-aos="fade-up">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Mengapa Memilih Kami?</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">
                Perpustakaan Nusantara menyediakan layanan terbaik untuk mendukung kegiatan literasi Anda
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center" data-aos="fade-up" data-aos-delay="100">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-book-reader text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Koleksi Lengkap</h3>
                <p class="text-gray-600">
                    Ribuan judul buku dari berbagai kategori untuk mendukung kegiatan belajar dan penelitian
                </p>
            </div>
            
            <div class="text-center" data-aos="fade-up" data-aos-delay="200">
                <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-wifi text-green-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Fasilitas Modern</h3>
                <p class="text-gray-600">
                    WiFi gratis, ruang ber-AC, dan fasilitas pendukung lainnya untuk kenyamanan Anda
                </p>
            </div>
            
            <div class="text-center" data-aos="fade-up" data-aos-delay="300">
                <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-clock text-purple-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Akses 24/7</h3>
                <p class="text-gray-600">
                    Sistem online yang memungkinkan Anda mengakses layanan kapan saja dan di mana saja
                </p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-16 bg-blue-600 text-white">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-3xl font-bold mb-4" data-aos="fade-up">
            Siap Memulai Perjalanan Literasi Anda?
        </h2>
        <p class="text-xl mb-8 text-blue-100" data-aos="fade-up" data-aos-delay="100">
            Bergabunglah dengan ribuan anggota yang telah menikmati layanan perpustakaan kami
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center" data-aos="fade-up" data-aos-delay="200">
            <a href="<?php echo BASE_URL; ?>login_anggota.php" class="btn bg-white text-blue-600 hover:bg-gray-100 px-8 py-3">
                <i class="fas fa-sign-in-alt mr-2"></i>Login Member
            </a>
            <a href="<?php echo BASE_URL; ?>katalog.php" class="btn border-2 border-white text-white hover:bg-white hover:text-blue-600 px-8 py-3">
                <i class="fas fa-search mr-2"></i>Jelajahi Katalog
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
