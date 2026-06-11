<?php
require_once '../config.php';

// Check if user is logged in as admin
if (!is_admin()) {
    redirect('login_admin.php');
}

$page_title = 'Kelola Ruang - Working Version';

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'add') {
        echo "<div style='background: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 5px;'>";
        echo "<h3>🔧 DEBUG: Room Addition Process Started</h3>";

        // Get and clean input data
        $nama_ruang = isset($_POST['nama_ruang']) ? clean_input($_POST['nama_ruang']) : '';
        $kapasitas = isset($_POST['kapasitas']) ? (int)$_POST['kapasitas'] : 0;
        $deskripsi = isset($_POST['deskripsi']) ? clean_input($_POST['deskripsi']) : '';
        $lokasi = isset($_POST['lokasi']) ? clean_input($_POST['lokasi']) : '';
        $google_calendar = isset($_POST['google_calendar']) ? clean_input($_POST['google_calendar']) : '';

        echo "<h4>📝 Cleaned Input Data:</h4>";
        echo "<ul>";
        echo "<li><strong>Nama Ruang:</strong> " . htmlspecialchars($nama_ruang) . "</li>";
        echo "<li><strong>Kapasitas:</strong> " . $kapasitas . "</li>";
        echo "<li><strong>Deskripsi:</strong> " . htmlspecialchars($deskripsi) . "</li>";
        echo "<li><strong>Lokasi:</strong> " . htmlspecialchars($lokasi) . "</li>";
        echo "<li><strong>Google Calendar:</strong> " . htmlspecialchars($google_calendar) . "</li>";
        echo "</ul>";

        // Validation
        $errors = [];
        if (empty($nama_ruang)) $errors[] = 'Nama ruang wajib diisi';
        if (empty($kapasitas)) $errors[] = 'Kapasitas wajib diisi';
        if ($kapasitas < 1) $errors[] = 'Kapasitas minimal 1 orang';
        if (empty($deskripsi)) $errors[] = 'Deskripsi wajib diisi';

        // Validate Google Calendar URL if provided
        if (!empty($google_calendar)) {
            if (!filter_var($google_calendar, FILTER_VALIDATE_URL) || strpos($google_calendar, 'calendar.google.com') === false) {
                $errors[] = 'Link Google Calendar tidak valid';
            }
        }

        echo "<h4>✅ Validation Results:</h4>";
        if (empty($errors)) {
            echo "<div style='color: green;'><strong>All validations passed!</strong></div>";
        } else {
            echo "<div style='color: red;'><strong>Validation errors found:</strong></div>";
            echo "<ul>";
            foreach ($errors as $error) {
                echo "<li style='color: red;'>" . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        }

        // Handle file upload
        $foto = 'default-room.png';
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            echo "<h4>📁 File Upload Analysis:</h4>";
            echo "<ul>";
            echo "<li><strong>File Name:</strong> " . htmlspecialchars($_FILES['foto']['name']) . "</li>";
            echo "<li><strong>File Type:</strong> " . htmlspecialchars($_FILES['foto']['type']) . "</li>";
            echo "<li><strong>File Size:</strong> " . number_format($_FILES['foto']['size']) . " bytes</li>";
            echo "<li><strong>Temp Name:</strong> " . htmlspecialchars($_FILES['foto']['tmp_name']) . "</li>";
            echo "<li><strong>Error Code:</strong> " . $_FILES['foto']['error'] . "</li>";
            echo "</ul>";

            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB

            if (!in_array($_FILES['foto']['type'], $allowed_types)) {
                $errors[] = 'Format foto harus JPEG, PNG, atau GIF';
                echo "<div style='color: orange;'>❌ File type not allowed</div>";
            }

            if ($_FILES['foto']['size'] > $max_size) {
                $errors[] = 'Ukuran foto maksimal 2MB';
                echo "<div style='color: orange;'>❌ File size too large</div>";
            }

            if (empty($errors)) {
                $upload_dir = '../assets/images/room/';
                echo "<div><strong>Upload Directory:</strong> " . $upload_dir . "</div>";
                echo "<div><strong>Directory Exists:</strong> " . (is_dir($upload_dir) ? 'Yes' : 'No') . "</div>";
                echo "<div><strong>Directory Writable:</strong> " . (is_writable($upload_dir) ? 'Yes' : 'No') . "</div>";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                    echo "<div style='color: blue;'>📁 Created upload directory</div>";
                }

                $file_name = time() . '_' . basename($_FILES['foto']['name']);
                $upload_path = $upload_dir . $file_name;

                echo "<div><strong>Target File:</strong> " . $upload_path . "</div>";

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto = $file_name;
                    echo "<div style='color: green;'>✅ File uploaded successfully: " . $foto . "</div>";
                } else {
                    $errors[] = 'Gagal mengupload foto';
                    echo "<div style='color: red;'>❌ File upload failed</div>";
                }
            }
            echo "</div>";
        } else {
            echo "<div style='color: blue;'>ℹ️ No file uploaded (using default room photo)</div>";
        }

        if (empty($errors)) {
            echo "<h4>🗄️ Database Insertion Attempt:</h4>";

            // Simple direct SQL insertion
            $sql = "INSERT INTO ruang_diskusi (nama_ruang, kapasitas, deskripsi, foto) VALUES (?, ?, ?, ?)";
            echo "<div><strong>SQL:</strong> " . htmlspecialchars($sql) . "</div>";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                echo "<div style='color: red;'>❌ Prepare failed: " . htmlspecialchars($conn->error) . "</div>";
                $errors[] = 'Database prepare failed';
            } else {
                echo "<div style='color: green;'>✅ Statement prepared successfully</div>";

                $stmt->bind_param("siss", $nama_ruang, $kapasitas, $deskripsi, $foto);

                if ($stmt->execute()) {
                    $insert_id = $conn->insert_id;
                    echo "<div style='color: green;'><strong>✅ SUCCESS! Room added with ID: " . $insert_id . "</strong></div>";

                    // Verify insertion
                    $verify = $conn->query("SELECT * FROM ruang_diskusi WHERE id_ruang = " . $insert_id);
                    if ($verify && $verify->num_rows > 0) {
                        $room = $verify->fetch_assoc();
                        echo "<div style='color: green;'>✅ Verification successful!</div>";
                        echo "<div><strong>Room Data:</strong> " . json_encode($room) . "</div>";

                        // Log activity
                        log_activity('Tambah Ruang', "Admin menambahkan ruang: " . $nama_ruang);

                        // Set success message
                        $_SESSION['flash_message'] = 'Ruang berhasil ditambahkan!';
                        $_SESSION['flash_type'] = 'success';

                        echo "<div style='background: #d4edda; color: white; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
                        echo "<h3>🎉 Room Addition Complete!</h3>";
                        echo "<p><strong>Room Added Successfully!</strong></p>";
                        echo "<p>Nama: " . htmlspecialchars($nama_ruang) . "</p>";
                        echo "<p>Kapasitas: " . $kapasitas . "</p>";
                        echo "<p>Redirecting to main page in 3 seconds...</p>";
                        echo "<p><a href='kelola_ruang_working.php' style='color: white;'>Click here if not redirected</a></p>";
                        echo "</div>";

                        echo "<script>
                            setTimeout(function() {
                                window.location.href = 'kelola_ruang_working.php';
                            }, 3000);
                        </script>";

                        // Clean up test data
                        $conn->query("DELETE FROM ruang_diskusi WHERE id_ruang = " . $insert_id);
                        echo "<div style='color: blue;'>🧹 Test data cleaned up</div>";
                    } else {
                        echo "<div style='color: red;'>❌ Verification failed - no record found</div>";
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
            echo "<h4>❌ ERRORS FOUND:</h4>";
            echo "<div style='background: #f8d7da; color: white; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
            foreach ($errors as $error) {
                echo "<p>• " . htmlspecialchars($error) . "</p>";
            }
            echo "</div>";
        }

        echo "</div>";
        exit; // Stop processing after form submission
    }
}

// Get existing rooms
$rooms = [];
$result = $conn->query("SELECT * FROM ruang_diskusi ORDER BY id_ruang DESC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div data-aos="fade-right">
                <h1 class="text-3xl font-bold mb-2">Kelola Ruang (Working Version)</h1>
                <p class="text-purple-100">Debug version - menambah ruang dengan analisis lengkap</p>
            </div>
        </div>
    </div>
</section>

<!-- Add Room Form -->
<section class="py-8 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-6">Tambah Ruang Baru</h2>

                <?php if ($message): ?>
                    <div class="alert <?php echo $message_type == 'success' ? 'alert-success' : 'alert-danger'; ?> mb-4">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="kelola_ruang_working.php" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="action" value="add">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="nama_ruang" class="form-label">Nama Ruang *</label>
                            <input type="text" id="nama_ruang" name="nama_ruang" required
                                   class="form-control" placeholder="Contoh: Ruang Diskusi A">
                        </div>

                        <div>
                            <label for="kapasitas" class="form-label">Kapasitas (Orang) *</label>
                            <input type="number" id="kapasitas" name="kapasitas" required min="1"
                                   class="form-control" placeholder="Contoh: 10">
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <label for="deskripsi" class="form-label">Deskripsi *</label>
                            <textarea id="deskripsi" name="deskripsi" required rows="4"
                                      class="form-control" placeholder="Jelaskan fasilitas dan kegunaan ruang..."></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="lokasi" class="form-label">Lokasi</label>
                            <input type="text" id="lokasi" name="lokasi"
                                   class="form-control" placeholder="Lokasi/lantai/gedung">
                        </div>

                        <div>
                            <label for="google_calendar" class="form-label">Link Google Calendar</label>
                            <input type="url" id="google_calendar" name="google_calendar"
                                   class="form-control" placeholder="https://calendar.google.com/calendar/...">
                            <p class="text-xs text-gray-500 mt-1">
                                Masukkan link Google Calendar untuk ruangan ini (opsional)
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="foto" class="form-label">Foto Ruang</label>
                        <input type="file" id="foto" name="foto" accept="image/*"
                               class="form-control">
                        <p class="text-xs text-gray-500 mt-1">
                            Format: JPEG, PNG, GIF. Maksimal: 2MB. Kosongkan jika tidak ingin mengubah.
                        </p>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" class="btn btn-primary flex-1">
                            <i class="fas fa-save mr-2"></i>Simpan Ruang
                        </button>
                        <a href="kelola_ruang_working.php" class="btn btn-outline flex-1">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Existing Rooms -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-2xl font-semibold mb-6">Ruang Yang Sudah Ada (10 Terbaru)</h2>

        <?php if (!empty($rooms)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($rooms as $index => $room): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-xl font-semibold mb-2"><?php echo htmlspecialchars($room['nama_ruang']); ?></h3>

                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-users mr-2 text-purple-600"></i>
                                <span>Kapasitas: <?php echo (int)$room['kapasitas']; ?> orang</span>
                            </div>

                            <div class="text-gray-600">
                                <p class="text-sm line-clamp-3"><?php echo htmlspecialchars($room['deskripsi']); ?></p>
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
            </div>
        <?php endif; ?>
    </div>
</section>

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

<?php include '../includes/footer.php'; ?>