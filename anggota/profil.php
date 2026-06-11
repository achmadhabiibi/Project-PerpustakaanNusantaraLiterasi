<?php
require_once '../config.php';

function anggota_photo_column(mysqli $conn): ?string
{
    static $column = null;
    if ($column !== null) {
        return $column;
    }
    $candidates = ['foto', 'photo', 'profile_photo', 'avatar'];
    foreach ($candidates as $candidate) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $candidate)) {
            continue;
        }
        $safe = $conn->real_escape_string($candidate);
        $sql = "SHOW COLUMNS FROM anggota LIKE '$safe'";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            return $column = $candidate;
        }
    }
    return $column = null;
}

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

$page_title = 'Profil Saya';
$member_id = $_SESSION['anggota']['id_anggota'];
$photo_column = anggota_photo_column($conn);
if ($photo_column && empty($_SESSION['anggota']['foto']) && !empty($_SESSION['anggota'][$photo_column])) {
    $_SESSION['anggota']['foto'] = $_SESSION['anggota'][$photo_column];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = clean_input($_POST['nama']);
    $email = clean_input($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Validate required fields
    if (empty($nama)) {
        $errors[] = 'Nama wajib diisi';
    }
    
    if (empty($email)) {
        $errors[] = 'Email wajib diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid';
    }
    
    // Check if email is already used by another user
    if ($email !== $_SESSION['anggota']['email']) {
        $sql = "SELECT id_anggota FROM anggota WHERE email = ? AND id_anggota != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $email, $member_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email sudah digunakan oleh pengguna lain';
        }
    }
    
    // Validate password change if requested
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        if (empty($current_password)) {
            $errors[] = 'Password saat ini wajib diisi untuk mengubah password';
        }
        
        if (empty($new_password)) {
            $errors[] = 'Password baru wajib diisi';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter';
        }
        
        if (empty($confirm_password)) {
            $errors[] = 'Konfirmasi password wajib diisi';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }
        
        // Verify current password
        if (empty($errors) && !password_verify($current_password, $_SESSION['anggota']['password'])) {
            $errors[] = 'Password saat ini salah';
        }
    }
    
    // Handle file upload
    $current_session_photo = $_SESSION['anggota']['foto'] ?? null;
    $foto = $photo_column ? ($current_session_photo ?: 'default-avatar.png') : null;
    if ($photo_column && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($_FILES['foto']['type'], $allowed_types)) {
            $errors[] = 'Format foto harus JPEG, PNG, atau GIF';
        }
        
        if ($_FILES['foto']['size'] > $max_size) {
            $errors[] = 'Ukuran foto maksimal 2MB';
        }
        
        if (empty($errors)) {
            $upload_dir = '../assets/images/';
            $file_name = time() . '_' . basename($_FILES['foto']['name']);
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                // Delete old photo if not default
                if ($current_session_photo && $current_session_photo !== 'default-avatar.png' && file_exists($upload_dir . $current_session_photo)) {
                    unlink($upload_dir . $current_session_photo);
                }
                $foto = $file_name;
            } else {
                $errors[] = 'Gagal mengupload foto';
            }
        }
    }
    
    if (empty($errors)) {
        // Update profile
        $set_parts = ["nama = ?", "email = ?"];
        $types = 'ss';
        $values = [$nama, $email];
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $set_parts[] = "password = ?";
            $types .= 's';
            $values[] = $hashed_password;
        }
        if ($photo_column) {
            $set_parts[] = "{$photo_column} = ?";
            $types .= 's';
            $values[] = $foto;
        }
        $types .= 'i';
        $values[] = $member_id;
        $sql = "UPDATE anggota SET " . implode(', ', $set_parts) . " WHERE id_anggota = ?";
        $stmt = $conn->prepare($sql);
        $bind_values = $values;
        stmt_bind_params($stmt, $types, $bind_values);
        
        if ($stmt->execute()) {
            // Update session
            $_SESSION['anggota']['nama'] = $nama;
            $_SESSION['anggota']['email'] = $email;
            if (!empty($new_password)) {
                $_SESSION['anggota']['password'] = $hashed_password;
            }
            if ($photo_column) {
                $_SESSION['anggota']['foto'] = $foto;
                $_SESSION['anggota'][$photo_column] = $foto;
            }
            
            log_activity('Update Profil', "Anggota {$nama} memperbarui profil");
            
            $_SESSION['flash_message'] = 'Profil berhasil diperbarui!';
            $_SESSION['flash_type'] = 'success';
            
            redirect('anggota/profil.php');
        } else {
            $errors[] = 'Gagal memperbarui profil. Silakan coba lagi.';
        }
    }
}

// Get current member data
$member = $_SESSION['anggota'];
$member_photo = $member['foto'] ?? ($photo_column && isset($member[$photo_column]) ? $member[$photo_column] : null);

// Get member statistics
$total_peminjaman = 0;
$total_booking = 0;

$sql = "SELECT COUNT(*) as total FROM peminjaman_buku WHERE id_anggota = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_peminjaman = $stmt->get_result()->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as total FROM booking_ruang WHERE id_anggota = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$total_booking = $stmt->get_result()->fetch_assoc()['total'];
?>

<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="text-center" data-aos="fade-up">
            <h1 class="text-3xl font-bold mb-2">Profil Saya</h1>
            <p class="text-blue-100">Kelola informasi pribadi dan pengaturan akun Anda</p>
        </div>
    </div>
</section>

<!-- Profile Content -->
<section class="py-8 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Card -->
            <div class="lg:col-span-1" data-aos="fade-right">
                <div class="card text-center">
                    <div class="mb-6">
                        <img src="<?php echo get_avatar_url($member_photo, $member['nama']); ?>"
                             alt="Profile"
                             class="w-32 h-32 rounded-full mx-auto border-4 border-blue-500 object-cover">
                    </div>
                    
                    <h3 class="text-xl font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($member['nama']); ?></h3>
                    <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($member['email']); ?></p>
                    
                    <div class="space-y-3 text-left">
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-600">Member ID</span>
                            <span class="font-medium">#<?php echo str_pad($member['id_anggota'], 6, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-600">Total Peminjaman</span>
                            <span class="font-medium"><?php echo $total_peminjaman; ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-600">Total Booking</span>
                            <span class="font-medium"><?php echo $total_booking; ?></span>
                        </div>
                        
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-600">Bergabung</span>
                            <span class="font-medium"><?php echo format_date($member['created_at']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Edit Profile Form -->
            <div class="lg:col-span-2" data-aos="fade-left">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Edit Profil</h3>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger mb-4">
                            <ul class="list-disc list-inside text-sm">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <!-- Photo Upload -->
                        <div>
                            <label class="form-label">Foto Profil</label>
                            <div class="flex items-center space-x-4">
                                <img src="<?php echo get_avatar_url($member_photo, $member['nama']); ?>" 
                                     alt="Current Photo" 
                                     id="photoPreview"
                                     class="w-20 h-20 rounded-full object-cover border-2 border-gray-300">
                                <div>
                                    <input type="file" name="foto" id="foto" accept="image/*" 
                                           class="form-control" onchange="previewPhoto(this)">
                                    <p class="text-xs text-gray-500 mt-1">
                                        Format: JPEG, PNG, GIF. Maksimal: 2MB
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Personal Information -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" id="nama" name="nama" required
                                       value="<?php echo htmlspecialchars($member['nama']); ?>"
                                       class="form-control">
                            </div>
                            
                            <div>
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" required
                                       value="<?php echo htmlspecialchars($member['email']); ?>"
                                       class="form-control">
                            </div>
                        </div>
                        
                        <!-- Password Change -->
                        <div class="border-t pt-6">
                            <h4 class="text-lg font-medium text-gray-800 mb-4">Ubah Password</h4>
                            <p class="text-sm text-gray-600 mb-4">
                                Biarkan kosong jika tidak ingin mengubah password
                            </p>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="current_password" class="form-label">Password Saat Ini</label>
                                    <div class="relative">
                                        <input type="password" id="current_password" name="current_password"
                                               class="form-control pr-10">
                                        <button type="button" onclick="togglePassword('current_password', 'toggleCurrent')" 
                                                class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                            <i id="toggleCurrent" class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div>
                                    <label for="new_password" class="form-label">Password Baru</label>
                                    <div class="relative">
                                        <input type="password" id="new_password" name="new_password"
                                               class="form-control pr-10">
                                        <button type="button" onclick="togglePassword('new_password', 'toggleNew')" 
                                                class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                            <i id="toggleNew" class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div>
                                    <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                                    <div class="relative">
                                        <input type="password" id="confirm_password" name="confirm_password"
                                               class="form-control pr-10">
                                        <button type="button" onclick="togglePassword('confirm_password', 'toggleConfirm')" 
                                                class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                            <i id="toggleConfirm" class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Buttons -->
                        <div class="flex justify-end space-x-3">
                            <a href="<?php echo BASE_URL; ?>anggota/index.php" class="btn btn-outline">
                                <i class="fas fa-arrow-left mr-2"></i>Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-2"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Account Actions -->
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">Tindakan Akun</h3>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded">
                            <div>
                                <h4 class="font-medium text-gray-800">Aktivitas Terbaru</h4>
                                <p class="text-sm text-gray-600">Lihat riwayat aktivitas Anda</p>
                            </div>
                            <a href="#" class="btn btn-outline btn-sm">
                                <i class="fas fa-history mr-2"></i>Lihat Aktivitas
                            </a>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-red-50 rounded">
                            <div>
                                <h4 class="font-medium text-red-800">Hapus Akun</h4>
                                <p class="text-sm text-red-600">Hapus permanen akun dan semua data</p>
                            </div>
                            <button onclick="confirmDeleteAccount()" class="btn btn-danger btn-sm">
                                <i class="fas fa-trash mr-2"></i>Hapus Akun
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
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

function confirmDeleteAccount() {
    showAlert.confirm(
        'Hapus Akun',
        'Apakah Anda yakin ingin menghapus akun Anda? Tindakan ini tidak dapat dibatalkan dan semua data Anda akan dihapus permanen.',
        function() {
            // Implement account deletion
            showAlert.info('Fitur ini akan segera tersedia');
        },
        'Ya, Hapus',
        'Batal'
    );
}

// Password strength checker
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    updatePasswordStrength(strength);
});

function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    return strength;
}

function updatePasswordStrength(strength) {
    const strengthText = ['Sangat Lemah', 'Lemah', 'Sedang', 'Kuat', 'Sangat Kuat'];
    const strengthColor = ['text-red-600', 'text-orange-600', 'text-yellow-600', 'text-green-600', 'text-green-800'];
    
    // You can add a visual indicator here if needed
}

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword && newPassword !== confirmPassword) {
        e.preventDefault();
        showAlert.error('Error', 'Password baru dan konfirmasi password tidak cocok');
        return false;
    }
    
    if (newPassword && newPassword.length < 6) {
        e.preventDefault();
        showAlert.error('Error', 'Password baru minimal 6 karakter');
        return false;
    }
});
</script>
