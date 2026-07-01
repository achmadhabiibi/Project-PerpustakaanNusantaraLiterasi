<?php
while (ob_get_level()) ob_end_clean();
ob_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpustakaan_nusantara');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

if (!function_exists('is_admin')) {
    function is_admin() {
        return isset($_SESSION['admin']);
    }
}

function is_anggota() {
    return isset($_SESSION['anggota']);
}

// Base URL
define('BASE_URL', 'http://localhost/Project-PerpustakaanNusantaraLiterasi/');
define('BOOK_DESC_FILE', __DIR__ . '/data/book_descriptions.json');

// Helper functions
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function format_date($date) {
    return date('d M Y', strtotime($date));
}

function format_datetime($datetime) {
    return date('d M Y H:i', strtotime($datetime));
}

function is_admin() {
    return isset($_SESSION['admin']);
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function db_column_exists(mysqli $conn, string $table, string $column): bool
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
        $escaped_table = $conn->real_escape_string($table);
        $escaped_column = $conn->real_escape_string($column);
        $sql = "SHOW COLUMNS FROM `{$escaped_table}` LIKE '{$escaped_column}'";
        $result = $conn->query($sql);
        return $cache[$key] = $result && $result->num_rows > 0;
    } catch (mysqli_sql_exception $e) {
        error_log("Column check failed for {$table}.{$column}: " . $e->getMessage());
        return $cache[$key] = false;
    }
}

function buku_column_optional(mysqli $conn, string $primary, array $alternatives = []): ?string
{
    $candidates = array_unique(array_merge([$primary], $alternatives));
    foreach ($candidates as $candidate) {
        if (db_column_exists($conn, 'buku', $candidate)) {
            return $candidate;
        }
    }
    return null;
}

function buku_column_or_default(mysqli $conn, string $primary, array $alternatives = []): string
{
    return buku_column_optional($conn, $primary, $alternatives) ?? $primary;
}

function stmt_bind_params(mysqli_stmt $stmt, string $types, array &$values): void
{
    if ($types === '' || empty($values)) {
        return;
    }

    $refs = [];
    $refs[] = &$types;
    foreach ($values as $key => &$value) {
        $refs[] = &$value;
    }

    call_user_func_array([$stmt, 'bind_param'], $refs);
}

function get_avatar_url($photo = null, $name = 'User')
{
    $base_path = __DIR__ . '/assets/images/';
    if (!empty($photo)) {
        $safe_photo = basename($photo);
        if (file_exists($base_path . $safe_photo)) {
            return BASE_URL . 'assets/images/' . $safe_photo;
        }
    }

    $initial = 'U';
    $name = trim((string)$name);
    if ($name !== '') {
        if (function_exists('mb_substr')) {
            $initial = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'));
        } else {
            $initial = strtoupper(substr($name, 0, 1));
        }
    }
    $initial = htmlspecialchars($initial, ENT_QUOTES, 'UTF-8');
        $svg = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
             . '<rect width="128" height="128" rx="64" fill="#2563eb"/>'
         . '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle"'
         . ' font-family="Poppins, Arial, sans-serif" font-size="64" fill="#ffffff">'
         . $initial
         . '</text></svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function get_book_cover_url(array $book = null, string $default = 'default-book.png'): string
{
    $uploads_dir = __DIR__ . '/uploads/cover_buku/';
    $assets_dir = __DIR__ . '/assets/images/';
    $default_path = file_exists($uploads_dir . $default)
        ? BASE_URL . 'uploads/cover_buku/' . $default
        : BASE_URL . 'assets/images/' . $default;

    if (empty($book)) {
        return $default_path;
    }

    $candidate_fields = ['cover', 'cover_file', 'cover_path', 'foto', 'gambar'];
    foreach ($candidate_fields as $field) {
        if (empty($book[$field])) {
            continue;
        }
        $value = trim((string)$book[$field]);
        if ($value === '') {
            continue;
        }
        if (preg_match('#^https?://#i', $value) || strpos($value, 'data:') === 0) {
            return $value;
        }
        $filename = basename($value);
        if ($filename === '') {
            continue;
        }
        if (file_exists($uploads_dir . $filename)) {
            return BASE_URL . 'uploads/cover_buku/' . $filename;
        }
        if (file_exists($assets_dir . $filename)) {
            return BASE_URL . 'assets/images/' . $filename;
        }
    }

    return $default_path;
}

function slugify_string(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    if (function_exists('iconv')) {
        $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
        if ($slug !== false) {
            $text = $slug;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text;
}

if (!function_exists('get_room_image_url')) {
    function get_room_image_url(array $room = null, string $default = 'default-room.png'): string
    {
        $directories = [
            __DIR__ . '/assets/images/' => BASE_URL . 'assets/images/',
            __DIR__ . '/assets/images/room/' => BASE_URL . 'assets/images/room/',
            __DIR__ . '/assets/images/rooms/' => BASE_URL . 'assets/images/rooms/',
            __DIR__ . '/assets/images/gambar_ruangan/' => BASE_URL . 'assets/images/gambar_ruangan/',
        ];
        $default_url = BASE_URL . 'assets/images/' . $default;

        foreach ($directories as $dir => $url) {
            if (file_exists($dir . $default) && !is_dir($dir . $default)) {
                $default_url = $url . $default;
                break;
            }
        }

        if (empty($room)) {
            return $default_url;
        }

        $name_candidates = [];
        if (!empty($room['foto'])) {
            $name_candidates[] = $room['foto'];
        }
        if (!empty($room['nama_ruang'])) {
            $raw_name = (string)$room['nama_ruang'];
            $name_candidates[] = $raw_name;
            $name_candidates[] = preg_replace('/\s+/', '_', strtolower($raw_name));
            $slug = slugify_string($raw_name);
            if ($slug !== '') {
                $name_candidates[] = $slug;
            }
        }

        $file_candidates = [];
        foreach ($name_candidates as $candidate) {
            $candidate = trim((string)$candidate);
            if ($candidate === '') {
                continue;
            }
            $base = basename($candidate);
            $file_candidates[] = $base;
            if (!pathinfo($base, PATHINFO_EXTENSION)) {
                foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $ext) {
                    $file_candidates[] = $base . '.' . $ext;
                }
            }
        }

        $file_candidates = array_unique($file_candidates);
        foreach ($file_candidates as $file) {
            foreach ($directories as $dir => $url) {
                $full_path = $dir . $file;
                if (file_exists($full_path) && !is_dir($full_path)) {
                    return $url . $file;
                }
            }
        }

        return $default_url;
    }
}

function normalize_book_fields(
    array $book,
    ?string $penulis_column,
    ?string $stok_column = null,
    ?string $kategori_column = null
): array {
    if ($penulis_column && isset($book[$penulis_column])) {
        $book['penulis'] = $book[$penulis_column];
    } elseif (!isset($book['penulis'])) {
        $book['penulis'] = '';
    }

    if ($stok_column && isset($book[$stok_column])) {
        $book['stok'] = (int)$book[$stok_column];
    } elseif (isset($book['stok'])) {
        $book['stok'] = (int)$book['stok'];
    } else {
        $book['stok'] = 0;
    }

    if ($kategori_column && isset($book[$kategori_column])) {
        $book['kategori'] = $book[$kategori_column];
    } elseif (!isset($book['kategori'])) {
        $book['kategori'] = 'Umum';
    }

    return $book;
}

function load_book_description_store(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $fallback = [
        'by_id' => [],
        'by_slug' => [
            'python-crash-course-2nd-edition' => [
                'deskripsi' => 'Panduan praktis untuk mempelajari Python dari dasar sampai membuat proyek aplikasi nyata.'
            ],
            'pemrograman-web' => [
                'deskripsi' => 'Bahasan lengkap mengenai dasar-dasar pengembangan website modern dan praktik terbaiknya.'
            ],
            'database-design' => [
                'deskripsi' => 'Membahas cara merancang basis data yang efisien, aman, dan siap skala untuk aplikasi bisnis.'
            ],
            'matematika-dasar' => [
                'deskripsi' => 'Referensi konsep matematika fundamental disertai contoh soal untuk pelajar dan pengajar.'
            ],
            'novel-laskar-pelangi' => [
                'deskripsi' => 'Kisah persahabatan anak-anak Belitong yang penuh inspirasi tentang mimpi dan pendidikan.'
            ],
            'clean-code' => [
                'deskripsi' => 'Teknik menulis kode yang rapi, mudah dirawat, dan siap digunakan di tim profesional.'
            ],
            'struktur-data-dan-algoritma' => [
                'deskripsi' => 'Penjelasan struktur data dan algoritma penting dilengkapi ilustrasi implementasi.'
            ]
        ]
    ];

    if (!file_exists(BOOK_DESC_FILE)) {
        return $cache = $fallback;
    }

    $json = file_get_contents(BOOK_DESC_FILE);
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return $cache = $fallback;
    }

    $data['by_id'] = isset($data['by_id']) && is_array($data['by_id']) ? $data['by_id'] : [];
    $data['by_slug'] = isset($data['by_slug']) && is_array($data['by_slug']) ? $data['by_slug'] : [];

    // Merge fallback entries for missing popular slugs
    foreach ($fallback['by_slug'] as $slug => $info) {
        if (!isset($data['by_slug'][$slug])) {
            $data['by_slug'][$slug] = $info;
        }
    }

    return $cache = $data;
}

function get_book_description(array $book = null): string
{
    $store = load_book_description_store();
    if (!empty($book['id_buku'])) {
        $id = (string)$book['id_buku'];
        if (isset($store['by_id'][$id]['deskripsi'])) {
            return $store['by_id'][$id]['deskripsi'];
        }
    }

    $judul = isset($book['judul']) ? trim((string)$book['judul']) : '';
    $slug = $judul !== '' ? slugify_string($judul) : '';
    if ($slug && isset($store['by_slug'][$slug]['deskripsi'])) {
        return $store['by_slug'][$slug]['deskripsi'];
    }

    $title_lower = strtolower($judul);
    if ($title_lower !== '') {
        if (strpos($title_lower, 'python') !== false) {
            return 'Panduan proyek Python dengan contoh script dan tips debugging untuk pemula.';
        }
        if (strpos($title_lower, 'database') !== false) {
            return 'Referensi desain basis data, mencakup normalisasi, relasi, dan optimasi query.';
        }
        if (strpos($title_lower, 'web') !== false) {
            return 'Buku ini membahas teknologi web modern termasuk HTML5, CSS, dan integrasi backend.';
        }
        if (strpos($title_lower, 'matematika') !== false) {
            return 'Kumpulan materi matematika lengkap dengan contoh soal dan pembahasan langkah demi langkah.';
        }
        if (strpos($title_lower, 'novel') !== false || strpos($title_lower, 'cerita') !== false) {
            return 'Novel fiksi yang menawarkan alur emosional dan pesan moral yang kuat.';
        }
    }

    $title_display = $judul !== '' ? $judul : 'Buku ini';
    return $title_display . ' belum memiliki deskripsi detail. Silakan hubungi petugas perpustakaan untuk informasi lebih lanjut.';
}

// Activity logging
function log_activity($tipe, $detail) {
    global $conn;
    try {
        $stmt = $conn->prepare("INSERT INTO aktivitas (tipe, detail) VALUES (?, ?)");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param("ss", $tipe, $detail);
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log("Log activity failed: " . $e->getMessage());
    }
}