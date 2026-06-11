<?php
require_once 'config.php';

// Check if user is logged in as member
if (!is_anggota()) {
    redirect('login_anggota.php');
}

// Handle room booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_anggota = $_SESSION['anggota']['id_anggota'];
    $id_ruang = (int)$_POST['id_ruang'];
    $tanggal = clean_input($_POST['tanggal']);
    $jam_mulai = clean_input($_POST['jam_mulai']);
    $jam_selesai = clean_input($_POST['jam_selesai']);
    $keterangan = clean_input($_POST['keterangan']);
    
    $errors = [];
    
    // Validate required fields
    if (empty($id_ruang)) $errors[] = 'Ruang wajib dipilih';
    if (empty($tanggal)) $errors[] = 'Tanggal wajib diisi';
    if (empty($jam_mulai)) $errors[] = 'Jam mulai wajib diisi';
    if (empty($jam_selesai)) $errors[] = 'Jam selesai wajib diisi';
    
    // Validate date
    if (strtotime($tanggal) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Tanggal tidak boleh kurang dari hari ini';
    }
    
    // Validate time
    if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
        $errors[] = 'Jam selesai harus lebih dari jam mulai';
    }
    
    // Check if room exists
    $stmt = $conn->prepare("SELECT * FROM ruang_diskusi WHERE id_ruang = ?");
    $stmt->bind_param("i", $id_ruang);
    $stmt->execute();
    $ruang = $stmt->get_result()->fetch_assoc();
    
    if (!$ruang) {
        $errors[] = 'Ruang tidak ditemukan';
    }
    
    // Check for time conflicts
    if (empty($errors)) {
        $sql = "SELECT COUNT(*) as total FROM booking_ruang 
                WHERE id_ruang = ? AND tanggal = ? AND status IN ('Pending', 'Disetujui') 
                AND ((jam_mulai < ? AND jam_selesai > ?) OR (jam_mulai >= ? AND jam_mulai < ?))";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssss", $id_ruang, $tanggal, $jam_mulai, $jam_selesai, $jam_mulai, $jam_selesai);
        $stmt->execute();
        $conflicts = $stmt->get_result()->fetch_assoc()['total'];
        
        if ($conflicts > 0) {
            $errors[] = 'Waktu tersebut bentrok dengan booking lain';
        }
    }
    
    if (empty($errors)) {
        // Create booking record
        $sql = "INSERT INTO booking_ruang (id_anggota, id_ruang, tanggal, jam_mulai, jam_selesai, keterangan, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssss", $id_anggota, $id_ruang, $tanggal, $jam_mulai, $jam_selesai, $keterangan);
        
        if ($stmt->execute()) {
            log_activity('Booking Ruang', "Anggota {$_SESSION['anggota']['nama']} memesan ruang: {$ruang['nama_ruang']}");
            
            $_SESSION['flash_message'] = 'Booking ruang berhasil! Menunggu konfirmasi admin.';
            $_SESSION['flash_type'] = 'success';
            redirect('anggota/booking_saya.php');
        } else {
            $errors[] = 'Gagal memesan ruang';
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['flash_message'] = implode('<br>', $errors);
        $_SESSION['flash_type'] = 'error';
        redirect('ruang_diskusi.php');
    }
} else {
    redirect('ruang_diskusi.php');
}
?>