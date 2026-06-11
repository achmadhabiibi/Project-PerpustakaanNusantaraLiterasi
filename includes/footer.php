    <?php if (is_admin() || is_anggota()): ?>
        </main>
    <?php endif; ?>

    <!-- Footer -->
    <?php if (!isset($hide_footer) || !$hide_footer): ?>
        <?php
        $footer_classes = 'bg-gray-800 text-white mt-auto';
        if (is_admin() || is_anggota()) {
            $footer_classes .= ' footer-with-sidebar';
        }
        ?>
        <footer class="<?php echo $footer_classes; ?>">
            <div class="container-fluid px-4 py-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <!-- About Section -->
                    <div class="col-span-1 md:col-span-2">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-book-open text-2xl mr-2 text-blue-400"></i>
                            <h3 class="text-xl font-semibold">Perpustakaan Nusantara</h3>
                        </div>
                        <p class="text-gray-300 mb-4">
                            Sistem perpustakaan modern yang menyediakan layanan peminjaman buku dan ruang diskusi 
                            untuk mendukung kegiatan literasi dan pendidikan masyarakat Indonesia.
                        </p>
                        <div class="flex space-x-4">
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">
                                <i class="fab fa-facebook text-xl"></i>
                            </a>
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">
                                <i class="fab fa-twitter text-xl"></i>
                            </a>
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">
                                <i class="fab fa-instagram text-xl"></i>
                            </a>
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">
                                <i class="fab fa-youtube text-xl"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Link Cepat</h4>
                        <ul class="space-y-2">
                            <li><a href="<?php echo BASE_URL; ?>index.php" class="text-gray-300 hover:text-white transition-colors">Beranda</a></li>
                            <li><a href="<?php echo BASE_URL; ?>katalog.php" class="text-gray-300 hover:text-white transition-colors">Katalog Buku</a></li>
                            <li><a href="<?php echo BASE_URL; ?>ruang_diskusi.php" class="text-gray-300 hover:text-white transition-colors">Ruang Diskusi</a></li>
                            <?php if (is_anggota()): ?>
                                <li><a href="<?php echo BASE_URL; ?>anggota/profil.php" class="text-gray-300 hover:text-white transition-colors">Profil</a></li>
                            <?php endif; ?>
                            <?php if (is_admin()): ?>
                                <li><a href="<?php echo BASE_URL; ?>admin/index.php" class="text-gray-300 hover:text-white transition-colors">Admin Panel</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <!-- Contact Info -->
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Kontak</h4>
                        <ul class="space-y-2 text-gray-300">
                            <li class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2 text-blue-400"></i>
                                Jl. Literasi Indonesia No. 123
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-phone mr-2 text-blue-400"></i>
                                (021) 1234-5678
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-envelope mr-2 text-blue-400"></i>
                                info@perpustakaan-nusantara.id
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-clock mr-2 text-blue-400"></i>
                                Senin - Jumat: 08:00 - 20:00
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Bottom Bar -->
                <div class="border-t border-gray-700 mt-8 pt-6">
                    <div class="flex flex-col md:flex-row justify-between items-center">
                        <p class="text-gray-300 text-sm mb-2 md:mb-0">
                            &copy; <?php echo date('Y'); ?> Perpustakaan Nusantara Literasi. All rights reserved.
                        </p>
                        <div class="flex space-x-6 text-sm">
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">Kebijakan Privasi</a>
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">Syarat & Ketentuan</a>
                            <a href="#" class="text-gray-300 hover:text-white transition-colors">Bantuan</a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    <?php endif; ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/sidebar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/animations.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/alerts.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            });
        }, 5000);

        // Print functionality
        function printContent() {
            window.print();
        }

        // Export to CSV functionality
        function exportToCSV(tableId, filename) {
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            rows.forEach(row => {
                const cols = row.querySelectorAll('td, th');
                const rowData = Array.from(cols).map(col => {
                    return '"' + col.textContent.trim() + '"';
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            a.click();
            window.URL.revokeObjectURL(url);
        }

        // Search functionality for tables
        function searchTable(tableId, searchInput) {
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tbody tr');
            const searchTerm = searchInput.toLowerCase();
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        // Initialize search listeners
        document.addEventListener('DOMContentLoaded', function() {
            const searchInputs = document.querySelectorAll('[data-search-table]');
            searchInputs.forEach(input => {
                input.addEventListener('keyup', function() {
                    const tableId = this.getAttribute('data-search-table');
                    searchTable(tableId, this.value);
                });
            });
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

        // Confirm delete with SweetAlert
        function confirmDelete(url, message = 'Apakah Anda yakin ingin menghapus data ini?') {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }

        // Loading state for forms
        function setFormLoading(form, loading = true) {
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            if (loading) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }

        // Form validation
        function validateForm(form) {
            const errors = [];
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    const label = field.previousElementSibling?.textContent || field.name;
                    errors.push(`${label} wajib diisi`);
                }
            });
            
            // Email validation
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value && !isValidEmail(field.value)) {
                    errors.push('Masukkan email yang valid');
                }
            });
            
            // Password confirmation
            const password = form.querySelector('input[name="password"]');
            const passwordConfirm = form.querySelector('input[name="password_confirm"]');
            if (password && passwordConfirm && password.value !== passwordConfirm.value) {
                errors.push('Password tidak cocok');
            }
            
            return errors;
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Show success message
        function showSuccess(message, redirectUrl = null) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: message,
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false
            }).then(() => {
                if (redirectUrl) {
                    window.location.href = redirectUrl;
                }
            });
        }

        // Show error message
        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                confirmButtonColor: '#2563eb'
            });
        }

        // Format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR'
            }).format(amount);
        }

        // Format date
        function formatDate(dateString) {
            const options = { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            return new Date(dateString).toLocaleDateString('id-ID', options);
        }

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipElements = document.querySelectorAll('[data-tooltip]');
            tooltipElements.forEach(element => {
                element.addEventListener('mouseenter', function() {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'absolute bg-gray-800 text-white text-xs rounded px-2 py-1 z-50';
                    tooltip.textContent = this.getAttribute('data-tooltip');
                    tooltip.style.top = (this.offsetTop - 30) + 'px';
                    tooltip.style.left = this.offsetLeft + 'px';
                    document.body.appendChild(tooltip);
                    
                    this.addEventListener('mouseleave', function() {
                        tooltip.remove();
                    }, { once: true });
                });
            });
        });
    </script>
</body>
</html>
