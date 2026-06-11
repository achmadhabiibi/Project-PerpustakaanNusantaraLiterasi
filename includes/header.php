<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Perpustakaan Nusantara Literasi</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.ico">
    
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
        }
    </style>
</head>
<body>
    <?php if (!isset($hide_navbar) || !$hide_navbar): ?>
        <?php if (is_admin()): ?>
            <!-- Admin Sidebar -->
            <aside id="sidebar" class="sidebar">
                <div class="sidebar-header">
                    <h3>Admin Panel</h3>
                    <button id="sidebarToggle" class="text-white hover:bg-blue-700 p-2 rounded">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
                
                <nav class="sidebar-menu">
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/index.php" class="sidebar-link">
                            <i class="fas fa-tachometer-alt sidebar-icon"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/kelola_anggota.php" class="sidebar-link">
                            <i class="fas fa-users sidebar-icon"></i>
                            <span class="sidebar-text">Kelola Anggota</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/kelola_buku.php" class="sidebar-link">
                            <i class="fas fa-book sidebar-icon"></i>
                            <span class="sidebar-text">Kelola Buku</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/peminjaman.php" class="sidebar-link">
                            <i class="fas fa-exchange-alt sidebar-icon"></i>
                            <span class="sidebar-text">Peminjaman</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/kelola_ruang.php" class="sidebar-link">
                            <i class="fas fa-door-open sidebar-icon"></i>
                            <span class="sidebar-text">Kelola Ruang</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>admin/booking_list.php" class="sidebar-link">
                            <i class="fas fa-calendar-check sidebar-icon"></i>
                            <span class="sidebar-text">Booking Ruang</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="#" class="sidebar-link submenu-toggle">
                            <i class="fas fa-file-alt sidebar-icon"></i>
                            <span class="sidebar-text">Laporan</span>
                            <i class="fas fa-chevron-right submenu-icon" style="margin-left: auto; transition: transform 0.3s;"></i>
                        </a>
                        <div class="sidebar-submenu">
                            <a href="<?php echo BASE_URL; ?>admin/laporan_peminjaman.php" class="sidebar-link">
                                <i class="fas fa-book-reader sidebar-icon"></i>
                                <span class="sidebar-text">Laporan Peminjaman</span>
                            </a>
                            <a href="<?php echo BASE_URL; ?>admin/laporan_booking.php" class="sidebar-link">
                                <i class="fas fa-calendar sidebar-icon"></i>
                                <span class="sidebar-text">Laporan Booking</span>
                            </a>
                        </div>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>logout.php" class="sidebar-link">
                            <i class="fas fa-sign-out-alt sidebar-icon"></i>
                            <span class="sidebar-text">Logout</span>
                        </a>
                    </div>
                </nav>
            </aside>
            
            <!-- Admin Navbar -->
            <nav class="navbar navbar-with-sidebar">
                <div class="container-fluid px-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <button id="mobileSidebarToggle" class="text-gray-600 hover:text-gray-900 mr-4 lg:hidden">
                                <i class="fas fa-bars text-xl"></i>
                            </button>
                            <h1 class="text-xl font-semibold text-gray-800">
                                <?php echo isset($page_title) ? $page_title : 'Admin Panel'; ?>
                            </h1>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                <img src="<?php echo get_avatar_url($_SESSION['admin']['foto'] ?? null, $_SESSION['admin']['nama'] ?? 'Admin'); ?>" 
                                     alt="Admin" class="w-10 h-10 rounded-full border-2 border-blue-500">
                                <span class="absolute -top-1 -right-1 bg-green-500 w-3 h-3 rounded-full border-2 border-white"></span>
                            </div>
                            <div class="hidden md:block">
                                <p class="text-sm font-medium text-gray-800">
                                    <?php echo isset($_SESSION['admin']['nama']) ? htmlspecialchars($_SESSION['admin']['nama']) : 'Admin'; ?>
                                </p>
                                <p class="text-xs text-gray-500">Administrator</p>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
        <?php elseif (is_anggota()): ?>
            <!-- Member Sidebar -->
            <aside id="sidebar" class="sidebar">
                <div class="sidebar-header">
                    <h3>Member Panel</h3>
                    <button id="sidebarToggle" class="text-white hover:bg-blue-700 p-2 rounded">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
                
                <nav class="sidebar-menu">
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>anggota/index.php" class="sidebar-link">
                            <i class="fas fa-tachometer-alt sidebar-icon"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>katalog.php" class="sidebar-link">
                            <i class="fas fa-book sidebar-icon"></i>
                            <span class="sidebar-text">Katalog Buku</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>anggota/peminjaman_saya.php" class="sidebar-link">
                            <i class="fas fa-book-open sidebar-icon"></i>
                            <span class="sidebar-text">Peminjaman Saya</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="sidebar-link">
                            <i class="fas fa-door-open sidebar-icon"></i>
                            <span class="sidebar-text">Booking Ruang</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>anggota/booking_saya.php" class="sidebar-link">
                            <i class="fas fa-calendar-check sidebar-icon"></i>
                            <span class="sidebar-text">Booking Saya</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>anggota/profil.php" class="sidebar-link">
                            <i class="fas fa-user sidebar-icon"></i>
                            <span class="sidebar-text">Profil Saya</span>
                        </a>
                    </div>
                    
                    <div class="sidebar-item">
                        <a href="<?php echo BASE_URL; ?>logout.php" class="sidebar-link">
                            <i class="fas fa-sign-out-alt sidebar-icon"></i>
                            <span class="sidebar-text">Logout</span>
                        </a>
                    </div>
                </nav>
            </aside>
            
            <!-- Member Navbar -->
            <nav class="navbar navbar-with-sidebar">
                <div class="container-fluid px-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <button id="mobileSidebarToggle" class="text-gray-600 hover:text-gray-900 mr-4 lg:hidden">
                                <i class="fas fa-bars text-xl"></i>
                            </button>
                            <h1 class="text-xl font-semibold text-gray-800">
                                <?php echo isset($page_title) ? $page_title : 'Member Panel'; ?>
                            </h1>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                <img src="<?php echo get_avatar_url($_SESSION['anggota']['foto'] ?? null, $_SESSION['anggota']['nama'] ?? 'Member'); ?>" 
                                     alt="Member" class="w-10 h-10 rounded-full border-2 border-blue-500">
                                <span class="absolute -top-1 -right-1 bg-green-500 w-3 h-3 rounded-full border-2 border-white"></span>
                            </div>
                            <div class="hidden md:block">
                                <p class="text-sm font-medium text-gray-800">
                                    <?php echo isset($_SESSION['anggota']['nama']) ? htmlspecialchars($_SESSION['anggota']['nama']) : 'Member'; ?>
                                </p>
                                <p class="text-xs text-gray-500">Member</p>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
        <?php else: ?>
            <!-- Public Navbar -->
            <nav class="navbar">
                <div class="container-fluid px-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <a href="<?php echo BASE_URL; ?>index.php" class="navbar-brand flex items-center">
                                <i class="fas fa-book-open mr-2"></i>
                                Perpustakaan Nusantara
                            </a>
                        </div>
                        
                        <div class="hidden md:flex items-center space-x-6">
                            <a href="<?php echo BASE_URL; ?>index.php" class="nav-link">Beranda</a>
                            <a href="<?php echo BASE_URL; ?>katalog.php" class="nav-link">Katalog</a>
                            <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="nav-link">Ruang Diskusi</a>
                            <div class="flex items-center space-x-2">
                                <a href="<?php echo BASE_URL; ?>login_anggota.php" class="btn btn-primary btn-sm">Login Member</a>
                                <a href="<?php echo BASE_URL; ?>login_admin.php" class="btn btn-outline btn-sm">Admin</a>
                            </div>
                        </div>
                        
                        <!-- Mobile menu button -->
                        <button class="md:hidden text-gray-600 hover:text-gray-900" onclick="toggleMobileMenu()">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                    </div>
                    
                    <!-- Mobile menu -->
                    <div id="mobileMenu" class="hidden md:hidden mt-4 pb-4">
                        <a href="<?php echo BASE_URL; ?>index.php" class="block nav-link mb-2">Beranda</a>
                        <a href="<?php echo BASE_URL; ?>katalog.php" class="block nav-link mb-2">Katalog</a>
                        <a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="block nav-link mb-2">Ruang Diskusi</a>
                        <div class="flex flex-col space-y-2 mt-4">
                            <a href="<?php echo BASE_URL; ?>login_anggota.php" class="btn btn-primary btn-sm">Login Member</a>
                            <a href="<?php echo BASE_URL; ?>login_admin.php" class="btn btn-outline btn-sm">Admin</a>
                        </div>
                    </div>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if (is_admin() || is_anggota()): ?>
        <!-- Main Content Area -->
        <main id="mainContent" class="main-content">
    <?php endif; ?>
    
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="fixed top-4 right-4 z-50" id="flashMessage">
            <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> shadow-lg">
                <?php 
                echo $_SESSION['flash_message'];
                unset($_SESSION['flash_message']);
                unset($_SESSION['flash_type']);
                ?>
            </div>
        </div>
    <?php endif; ?>
    
    <script>
        // Mobile menu toggle
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }
        
        // Auto-hide flash messages
        setTimeout(() => {
            const flashMessage = document.getElementById('flashMessage');
            if (flashMessage) {
                flashMessage.style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>
