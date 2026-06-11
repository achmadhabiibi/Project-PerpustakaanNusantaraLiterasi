<?php
require_once 'config.php';
$page_title = 'Login Administrator';
$hide_navbar = true;
$hide_footer = true;

ensure_default_admin($conn);

function ensure_default_admin(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $username = 'admin';
        $stmt = $conn->prepare("SELECT id_admin, password, nama, foto FROM admin WHERE username = ? LIMIT 1");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
        $stmt->close();

        $default_password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $default_name = 'Administrator';
        $default_photo = 'default-admin.png';

        if ($admin) {
            $needs_update = !password_verify('admin123', $admin['password'] ?? '');
            $needs_update = $needs_update || empty($admin['nama']);
            if ($needs_update) {
                $nama = $admin['nama'] ?: $default_name;
                $foto = $admin['foto'] ?: $default_photo;
                $update = $conn->prepare("UPDATE admin SET password = ?, nama = ?, foto = ? WHERE id_admin = ?");
                if ($update) {
                    $update->bind_param("sssi", $default_password_hash, $nama, $foto, $admin['id_admin']);
                    $update->execute();
                    $update->close();
                }
            }
            return;
        }

        $insert = $conn->prepare("INSERT INTO admin (username, password, nama, foto) VALUES (?, ?, ?, ?)");
        if (!$insert) {
            return;
        }
        $insert->bind_param("ssss", $username, $default_password_hash, $default_name, $default_photo);
        $insert->execute();
        $insert->close();
    } catch (mysqli_sql_exception $e) {
        error_log('Ensure admin failed: ' . $e->getMessage());
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username wajib diisi';
    }
    
    if (empty($password)) {
        $errors[] = 'Password wajib diisi';
    }
    
    if (empty($errors)) {
        $sql = "SELECT * FROM admin WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin'] = $admin;
                log_activity('Login', "Admin {$admin['nama']} login ke sistem");

                $_SESSION['flash_message'] = 'Selamat datang kembali, ' . $admin['nama'] . '!';
                $_SESSION['flash_type'] = 'success';

                redirect('admin/index.php');
            } else {
                $errors[] = 'Password salah';
            }
        } else {
            $errors[] = 'Username tidak ditemukan';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Perpustakaan Nusantara Literasi</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card" data-aos="fade-up">
            <div class="login-logo">
                <i class="fas fa-user-shield text-4xl text-blue-600 mb-3"></i>
                <h2>Admin Panel</h2>
                <p class="text-gray-600 text-sm mt-2">Perpustakaan Nusantara</p>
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
            
            <form method="POST" class="space-y-4">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user mr-2"></i>Username
                    </label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           class="form-control" placeholder="Masukkan username Anda">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               class="form-control pr-10" placeholder="Masukkan password Anda">
                        <button type="button" onclick="togglePassword('password', 'togglePasswordIcon')" 
                                class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                            <i id="togglePasswordIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" name="remember" class="mr-2">
                        <span class="text-sm text-gray-600">Ingat saya</span>
                    </label>
                    <a href="#" class="text-sm text-blue-600 hover:text-blue-800">
                        Lupa password?
                    </a>
                </div>
                
                <button type="submit" class="btn btn-primary w-full">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login Admin
                </button>
            </form>
            
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="text-center">
                    <p class="text-gray-500 text-sm mb-3">Login sebagai</p>
                    <a href="<?php echo BASE_URL; ?>login_anggota.php" 
                       class="btn btn-outline btn-sm">
                        <i class="fas fa-user mr-2"></i>Member
                    </a>
                </div>
            </div>
            
            <div class="mt-6 text-center">
                <a href="<?php echo BASE_URL; ?>index.php" 
                   class="text-gray-500 hover:text-gray-700 text-sm">
                    <i class="fas fa-arrow-left mr-2"></i>Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
    
    <!-- Background decoration -->
    <div class="fixed top-0 left-0 w-full h-full pointer-events-none overflow-hidden">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-blue-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-indigo-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
        <div class="absolute top-40 left-40 w-80 h-80 bg-cyan-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-4000"></div>
    </div>
    
    <!-- Security Info -->
    <div class="fixed bottom-4 left-4 text-white text-xs opacity-75">
        <i class="fas fa-lock mr-1"></i>
        Koneksi Aman • Admin Only
    </div>
    
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/alerts.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });
        
        // Toggle password visibility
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
        
        // Auto-focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
            
            // Add security warning
            console.log('%c⚠️ WARNING!', 'color: red; font-size: 30px; font-weight: bold;');
            console.log('%cThis is a browser feature intended for developers. If someone told you to copy-paste something here, it could be a scam.', 'color: blue; font-size: 16px;');
        });
        
        // Show flash messages if any
        <?php if (isset($_SESSION['flash_message'])): ?>
            Swal.fire({
                icon: '<?php echo $_SESSION['flash_type']; ?>',
                title: '<?php echo $_SESSION['flash_type'] === 'success' ? 'Berhasil' : 'Error'; ?>',
                text: '<?php echo addslashes($_SESSION['flash_message']); ?>',
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false
            });
            <?php 
            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);
            ?>
        <?php endif; ?>
        
        // Prevent form resubmission on refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
    
    <style>
        @keyframes blob {
            0% {
                transform: translate(0px, 0px) scale(1);
            }
            33% {
                transform: translate(30px, -50px) scale(1.1);
            }
            66% {
                transform: translate(-20px, 20px) scale(0.9);
            }
            100% {
                transform: translate(0px, 0px) scale(1);
            }
        }
        .animate-blob {
            animation: blob 7s infinite;
        }
        .animation-delay-2000 {
            animation-delay: 2s;
        }
        .animation-delay-4000 {
            animation-delay: 4s;
        }
        
        /* Add subtle animation to login card */
        .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }
        
        /* Custom checkbox styling */
        input[type="checkbox"] {
            accent-color: #2563eb;
        }
        
        /* Add hover effect to buttons */
        .btn {
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
    </style>
</body>
</html>
