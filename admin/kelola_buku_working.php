<?php
require_once '../config.php';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Kelola Buku - Working Version';

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'add') {
        echo "<div style='background: #f8f9fa; padding: 20px; margin: 20px 0; border: 1px solid #dee2e6; border-radius: 5px;'>";
        echo "<h3>🔧 DEBUG: Book Addition Process Started</h3>";

        // Get and clean input data
        $judul = isset($_POST['judul']) ? clean_input($_POST['judul']) : '';
        $penulis = isset($_POST['penulis']) ? clean_input($_POST['penulis']) : '';
        $penerbit = isset($_POST['penerbit']) ? clean_input($_POST['penerbit']) : '';
        $tahun = isset($_POST['tahun']) ? (int)$_POST['tahun'] : 0;
        $kategori = isset($_POST['kategori']) ? clean_input($_POST['kategori']) : '';
        $isbn = isset($_POST['isbn']) ? clean_input($_POST['isbn']) : '';
        $stok = isset($_POST['stok']) ? (int)$_POST['stok'] : 0;

        echo "<h4>📝 Input Data Received:</h4>";
        echo "<ul>";
        echo "<li><strong>Judul:</strong> " . htmlspecialchars($judul) . "</li>";
        echo "<li><strong>Penulis:</strong> " . htmlspecialchars($penulis) . "</li>";
        echo "<li><strong>Penerbit:</strong> " . htmlspecialchars($penerbit) . "</li>";
        echo "<li><strong>Tahun:</strong> " . $tahun . "</li>";
        echo "<li><strong>Kategori:</strong> " . htmlspecialchars($kategori) . "</li>";
        echo "<li><strong>ISBN:</strong> " . htmlspecialchars($isbn) . "</li>";
        echo "<li><strong>Stok:</strong> " . $stok . "</li>";
        echo "</ul>";

        // Validation
        $errors = [];
        if (empty($judul)) $errors[] = 'Judul wajib diisi';
        if (empty($penulis)) $errors[] = 'Penulis wajib diisi';
        if (empty($kategori)) $errors[] = 'Kategori wajib diisi';
        if ($tahun < 0 || $tahun > 9999) $errors[] = 'Tahun tidak valid';
        if ($stok < 0) $errors[] = 'Stok tidak boleh negatif';
        if (!empty($isbn) && !preg_match('/^[\d-]{10,17}$/', $isbn)) {
            $errors[] = 'Format ISBN tidak valid';
        }

        echo "<h4>✅ Validation Results:</h4>";
        if (empty($errors)) {
            echo "<div style='color: green;'><strong>All validations passed!</strong></div>";
        } else {
            echo "<div style='color: red;'><strong>Validation errors:</strong></div>";
            echo "<ul>";
            foreach ($errors as $error) {
                echo "<li style='color: red;'>" . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        }

        // Handle file upload
        $cover = 'default-book.png';
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
            echo "<h4>📁 File Upload Debug:</h4>";
            echo "<ul>";
            echo "<li><strong>Name:</strong> " . htmlspecialchars($_FILES['cover']['name']) . "</li>";
            echo "<li><strong>Type:</strong> " . htmlspecialchars($_FILES['cover']['type']) . "</li>";
            echo "<li><strong>Size:</strong> " . number_format($_FILES['cover']['size']) . " bytes</li>";
            echo "<li><strong>Temp Name:</strong> " . htmlspecialchars($_FILES['cover']['tmp_name']) . "</li>";
            echo "<li><strong>Error Code:</strong> " . $_FILES['cover']['error'] . "</li>";
            echo "</ul>";

            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB

            if (!in_array($_FILES['cover']['type'], $allowed_types)) {
                $errors[] = 'Format cover harus JPEG, PNG, atau GIF';
                echo "<div style='color: orange;'>❌ File type not allowed</div>";
            }

            if ($_FILES['cover']['size'] > $max_size) {
                $errors[] = 'Ukuran cover maksimal 2MB';
                echo "<div style='color: orange;'>❌ File size too large</div>";
            }

            if (empty($errors)) {
                $upload_dir = '../uploads/cover_buku/';
                echo "<div><strong>Upload Directory:</strong> " . $upload_dir . "</div>";
                echo "<div><strong>Directory Exists:</strong> " . (is_dir($upload_dir) ? 'Yes' : 'No') . "</div>";
                echo "<div><strong>Directory Writable:</strong> " . (is_writable($upload_dir) ? 'Yes' : 'No') . "</div>";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                    echo "<div style='color: blue;'>📁 Created upload directory</div>";
                }

                $file_name = time() . '_' . basename($_FILES['cover']['name']);
                $upload_path = $upload_dir . $file_name;

                echo "<div><strong>Target File:</strong> " . $upload_path . "</div>";

                if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_path)) {
                    $cover = $file_name;
                    echo "<div style='color: green;'>✅ File uploaded successfully!</div>";
                } else {
                    $errors[] = 'Gagal mengupload cover';
                    echo "<div style='color: red;'>❌ File upload failed</div>";
                }
            }
        } else {
            echo "<div style='color: blue;'>ℹ️ No file uploaded (using default cover)</div>";
        }

        // Database insertion
        if (empty($errors)) {
            echo "<h4>🗄️ Database Insertion Attempt:</h4>";

            // Check table structure first
            echo "<div><strong>Checking table structure...</strong></div>";
            $table_check = $conn->query("DESCRIBE buku");
            if ($table_check) {
                echo "<div style='color: green;'>✅ Table 'buku' exists</div>";
                $columns = [];
                while ($row = $table_check->fetch_assoc()) {
                    $columns[] = $row['Field'];
                    echo "<div style='color: blue;'>Column: {$row['Field']} ({$row['Type']})</div>";
                }
            } else {
                echo "<div style='color: red;'>❌ Cannot check table structure</div>";
                $errors[] = 'Database error';
            }

            // Simple direct SQL insertion
            $sql = "INSERT INTO buku (judul, penulis, kategori, stok, cover) VALUES (?, ?, ?, ?, ?)";
            echo "<div><strong>SQL:</strong> " . htmlspecialchars($sql) . "</div>";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                echo "<div style='color: red;'>❌ Prepare failed: " . htmlspecialchars($conn->error) . "</div>";
                $errors[] = 'Database prepare failed';
            } else {
                echo "<div style='color: green;'>✅ Statement prepared successfully</div>";

                $stmt->bind_param("sssis", $judul, $penulis, $kategori, $stok, $cover);

                if ($stmt->execute()) {
                    $insert_id = $conn->insert_id;
                    echo "<div style='color: green;'><strong>✅ SUCCESS! Book added with ID: $insert_id</strong></div>";

                    // Verify insertion
                    $verify = $conn->query("SELECT * FROM buku WHERE id_buku = $insert_id");
                    if ($verify && $verify->num_rows > 0) {
                        $book = $verify->fetch_assoc();
                        echo "<div style='color: green;'>✅ Verification successful!</div>";
                        echo "<div><strong>Book Data:</strong> " . json_encode($book) . "</div>";

                        // Log activity
                        log_activity('Tambah Buku', "Admin menambahkan buku: $judul");

                        // Set success message
                        $_SESSION['flash_message'] = 'Buku berhasil ditambahkan!';
                        $_SESSION['flash_type'] = 'success';

                        echo "<div style='background: #d4edda; color: white; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
                        echo "<h3>🎉 Book Addition Complete!</h3>";
                        echo "<p>Redirecting to main page in 3 seconds...</p>";
                        echo "<p><a href='kelola_buku_working.php' style='color: white;'>Click here if not redirected</a></p>";
                        echo "</div>";

                        echo "<script>
                            setTimeout(function() {
                                window.location.href = 'kelola_buku_working.php';
                            }, 3000);
                        </script>";

                    } else {
                        echo "<div style='color: red;'>❌ Verification failed - record not found</div>";
                        $errors[] = 'Verification failed';
                    }
                } else {
                    echo "<div style='color: red;'>❌ Execute failed: " . htmlspecialchars($stmt->error) . "</div>";
                    echo "<div style='color: red;'>❌ SQL State: " . htmlspecialchars($stmt->sqlstate) . "</div>";
                    $errors[] = 'Database execute failed';
                }
                $stmt->close();
            }
        }

        if (!empty($errors)) {
            echo "<h4 style='color: red;'>❌ ERRORS FOUND:</h4>";
            foreach ($errors as $error) {
                echo "<div style='color: red; background: #ffebee; padding: 10px; margin: 5px 0; border-radius: 3px;'>" . htmlspecialchars($error) . "</div>";
            }
        }

        echo "</div>";
        exit; // Stop processing after form submission
    }
}

// Get existing books
$books = [];
$result = $conn->query("SELECT * FROM buku ORDER BY id_buku DESC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Buku (Working Version)</h1>
                <p class="text-blue-100">Debug version - menambah buku dengan analisis lengkap</p>
            </div>
        </div>
    </div>
</section>

<!-- Add Book Form -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-6">Tambah Buku Baru</h2>

                <?php if ($message): ?>
                    <div class="alert <?php echo $message_type == 'success' ? 'alert-success' : 'alert-danger'; ?> mb-4">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="kelola_buku_working.php" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="action" value="add">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="judul" class="form-label">Judul Buku *</label>
                            <input type="text" id="judul" name="judul" required
                                   class="form-control" placeholder="Masukkan judul buku">
                        </div>

                        <div>
                            <label for="penulis" class="form-label">Penulis *</label>
                            <input type="text" id="penulis" name="penulis" required
                                   class="form-control" placeholder="Masukkan nama penulis">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="penerbit" class="form-label">Penerbit</label>
                            <input type="text" id="penerbit" name="penerbit"
                                   class="form-control" placeholder="Contoh: Gramedia, Erlangga">
                        </div>

                        <div>
                            <label for="tahun" class="form-label">Tahun Terbit</label>
                            <input type="number" id="tahun" name="tahun"
                                   class="form-control" placeholder="Contoh: 2023" min="1900" max="9999">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="kategori" class="form-label">Kategori *</label>
                            <input type="text" id="kategori" name="kategori" required
                                   class="form-control" placeholder="Contoh: Teknologi, Fiksi, Pendidikan">
                        </div>

                        <div>
                            <label for="isbn" class="form-label">ISBN</label>
                            <input type="text" id="isbn" name="isbn"
                                   class="form-control" placeholder="Contoh: 978-602-291-123-4">
                            <p class="text-xs text-gray-500 mt-1">ISBN opsional, format: 10 atau 13 digit</p>
                        </div>
                    </div>

                    <div>
                        <label for="stok" class="form-label">Stok *</label>
                        <input type="number" id="stok" name="stok" required min="0"
                               class="form-control" placeholder="Jumlah eksemplar">
                    </div>

                    <div>
                        <label for="cover" class="form-label">Cover Buku</label>
                        <input type="file" id="cover" name="cover" accept="image/*"
                               class="form-control">
                        <p class="text-xs text-gray-500 mt-1">
                            Format: JPEG, PNG, GIF. Maksimal: 2MB. Kosongkan jika tidak ingin mengubah.
                        </p>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-2"></i>Simpan Buku
                        </button>
                        <a href="kelola_buku_working.php" class="btn btn-outline">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Existing Books -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-2xl font-semibold mb-6">Buku Sudah Ada (10 Terbaru)</h2>

        <?php if (!empty($books)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($books as $book): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="mb-4">
                            <?php
                            $cover_path = '../uploads/cover_buku/' . $book['cover'];
                            if (file_exists($cover_path)) {
                                echo "<img src='" . BASE_URL . "uploads/cover_buku/" . $book['cover'] . "' alt='" . htmlspecialchars($book['judul']) . "' class='w-full h-48 object-cover rounded'>";
                            } else {
                                echo "<img src='" . BASE_URL . "assets/images/default-book.png' alt='" . htmlspecialchars($book['judul']) . "' class='w-full h-48 object-cover rounded'>";
                            }
                            ?>
                        </div>

                        <h3 class="text-lg font-semibold mb-2"><?php echo htmlspecialchars($book['judul']); ?></h3>
                        <p class="text-gray-600 mb-1">oleh <?php echo htmlspecialchars($book['penulis']); ?></p>
                        <p class="text-sm text-gray-500 mb-2">Kategori: <?php echo htmlspecialchars($book['kategori']); ?></p>
                        <p class="text-sm text-blue-600 font-semibold">Stok: <?php echo (int)$book['stok']; ?></p>

                        <div class="text-xs text-gray-400 mt-2">
                            Ditambahkan pada: <?php echo date('d M Y H:i', strtotime($book['created_at'] ?? 'now')); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-book text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Buku</h3>
                <p class="text-gray-500">Belum ada buku dalam koleksi.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<style>
.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>