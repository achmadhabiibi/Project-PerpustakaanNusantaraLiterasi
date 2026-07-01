document.addEventListener('DOMContentLoaded', function() {
    // Initialize SweetAlert2
    if (typeof Swal === 'undefined') {
        console.warn('SweetAlert2 is not loaded');
        return;
    }

    // Global alert functions
    window.showAlert = {
        success: function(title, message = '') {
            Swal.fire({
                icon: 'success',
                title: title,
                text: message,
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false,
                position: 'top-end',
                toast: true
            });
        },
                        confirmButtonColor: '#2563eb'
        error: function(title, message = '') {
            Swal.fire({
                icon: 'error',
                title: title,
                text: message,
                confirmButtonColor: '#16a34a'
            });
        },

        warning: function(title, message = '') {
            Swal.fire({
                icon: 'warning',
                title: title,
                text: message,
                confirmButtonColor: '#f59e0b'
            });
        },
                        confirmButtonColor: '#2563eb'
        info: function(title, message = '') {
            Swal.fire({
                icon: 'info',
                title: title,
                text: message,
                confirmButtonColor: '#16a34a'
            });
        },

                        confirmButtonColor: '#2563eb',
            Swal.fire({
                title: title,
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#64748b',
                confirmButtonText: confirmText,
                cancelButtonText: cancelText
            }).then((result) => {
                if (result.isConfirmed && callback) {
                    callback();
                }
            });
        },

        // Custom alert for form validation
        validation: function(errors) {
            let errorMessage = '<ul style="text-align: left;">';
            errors.forEach(error => {
                errorMessage += `<li>${error}</li>`;
                        confirmButtonColor: '#2563eb'
            errorMessage += '</ul>';

            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                html: errorMessage,
                confirmButtonColor: '#16a34a'
            });
        },

        // Loading alert
        loading: function(title = 'Loading...', message = '') {
            Swal.fire({
                title: title,
                text: message,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        },

        // Close loading
        close: function() {
            Swal.close();
        },

        // Toast notification
        toast: function(message, type = 'info', duration = 3000) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: duration,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });

            Toast.fire({
                icon: type,
                title: message
            });
        }
    };

    // Auto-show alerts from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const alertType = urlParams.get('alert');
    const alertMessage = urlParams.get('message');

    if (alertType && alertMessage) {
        const decodedMessage = decodeURIComponent(alertMessage);
        
        switch(alertType) {
            case 'success':
                showAlert.success('Success', decodedMessage);
                break;
            case 'error':
                showAlert.error('Error', decodedMessage);
                break;
            case 'warning':
                showAlert.warning('Warning', decodedMessage);
                break;
            case 'info':
                showAlert.info('Info', decodedMessage);
                break;
        }

        // Clean URL
        const url = new URL(window.location);
        url.searchParams.delete('alert');
        url.searchParams.delete('message');
        window.history.replaceState({}, document.title, url);
    }

    // Form validation with SweetAlert
    const forms = document.querySelectorAll('form[data-validate="true"]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const errors = [];
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    const label = field.previousElementSibling?.textContent || field.name;
                    errors.push(`${label} is required`);
                }
            });

            // Email validation
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value && !isValidEmail(field.value)) {
                    errors.push('Please enter a valid email address');
                }
            });

            // Password confirmation
            const password = form.querySelector('input[name="password"]');
            const passwordConfirm = form.querySelector('input[name="password_confirm"]');
            if (password && passwordConfirm && password.value !== passwordConfirm.value) {
                errors.push('Passwords do not match');
            }

            if (errors.length > 0) {
                showAlert.validation(errors);
                return;
            }

            // If validation passes, submit form
            form.submit();
        });
    });

    // Delete confirmation
    const deleteButtons = document.querySelectorAll('[data-confirm-delete]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const message = this.getAttribute('data-confirm-delete') || 'Are you sure you want to delete this item?';
            const form = this.closest('form');
            
            showAlert.confirm(
                'Confirm Delete',
                message,
                () => {
                    if (form) {
                        form.submit();
                    } else {
                        window.location.href = this.href;
                    }
                },
                'Delete',
                'Cancel'
            );
        });
    });

    // Booking approval/rejection
    const approveButtons = document.querySelectorAll('[data-action="approve"]');
    approveButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-id');
            
            showAlert.confirm(
                'Approve Booking',
                'Are you sure you want to approve this booking?',
                () => {
                    updateBookingStatus(bookingId, 'Disetujui');
                },
                'Approve',
                'Cancel'
            );
        });
    });

    const rejectButtons = document.querySelectorAll('[data-action="reject"]');
    rejectButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-id');
            
            Swal.fire({
                title: 'Reject Booking',
                input: 'textarea',
                inputLabel: 'Reason for rejection',
                inputPlaceholder: 'Enter reason...',
                inputAttributes: {
                    'aria-label': 'Enter reason for rejection'
                },
                showCancelButton: true,
                confirmButtonText: 'Reject',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                preConfirm: (reason) => {
                    if (!reason) {
                        Swal.showValidationMessage('Please enter a reason for rejection');
                        return false;
                    }
                    return reason;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    updateBookingStatus(bookingId, 'Ditolak', result.value);
                }
            });
        });
    });

    // Helper functions
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function updateBookingStatus(bookingId, status, reason = '') {
        showAlert.loading('Updating', 'Please wait...');
        
        fetch('api/update_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `id=${bookingId}&status=${status}&reason=${encodeURIComponent(reason)}`
        })
        .then(response => response.json())
        .then(data => {
            showAlert.close();
            
            if (data.success) {
                showAlert.success('Success', data.message);
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showAlert.error('Error', data.message);
            }
        })
        .catch(error => {
            showAlert.close();
            showAlert.error('Error', 'Something went wrong. Please try again.');
        });
    }

    // Auto-hide success messages
    const successAlerts = document.querySelectorAll('.alert-success');
    successAlerts.forEach(alert => {
        setTimeout(() => {
            alert.style.display = 'none';
        }, 5000);
    });

    // Copy to clipboard with notification
    const copyButtons = document.querySelectorAll('[data-copy]');
    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const textToCopy = this.getAttribute('data-copy');
            
            navigator.clipboard.writeText(textToCopy).then(() => {
                showAlert.toast('Copied to clipboard!', 'success', 2000);
            }).catch(() => {
                showAlert.error('Error', 'Failed to copy to clipboard');
            });
        });
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const previewId = this.getAttribute('data-preview');
            const preview = document.getElementById(previewId);
            
            if (file && preview) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    });
});