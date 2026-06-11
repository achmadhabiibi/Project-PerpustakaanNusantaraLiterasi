<?php
require_once __DIR__ . '/../includes/header.php';

// Proses booking
$booking_err = $booking_success = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_booking'])) {
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] != 'anggota') {
        $booking_err = 'Anda harus <a href="../login_anggota.php">login sebagai anggota</a> untuk melakukan booking.';
    } else {
        $id_ruang = (int)$_POST['id_ruang'];
        $id_anggota = $_SESSION['id'];
        $tanggal = $_POST['tanggal'];
        $jam_mulai = $_POST['jam_mulai'];
        $jam_selesai = $_POST['jam_selesai'];
        $keterangan = trim($_POST['keterangan']);

        // Validasi sederhana
        if (empty($tanggal) || empty($jam_mulai) || empty($jam_selesai)) {
            $booking_err = 'Tanggal dan jam harus diisi.';
        } elseif ($jam_selesai <= $jam_mulai) {
            $booking_err = 'Jam selesai harus setelah jam mulai.';
        } else {
            // Cek ketersediaan (opsional, karena sudah ada link kalender)
            // Di sini bisa ditambahkan query untuk cek bentrok jadwal di database jika diperlukan

            $sql = "INSERT INTO booking_ruang (id_ruang, id_anggota, tanggal, jam_mulai, jam_selesai, keterangan, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'Pending', NOW())";
            if ($stmt = $mysqli->prepare($sql)) {
                $stmt->bind_param("iissss", $id_ruang, $id_anggota, $tanggal, $jam_mulai, $jam_selesai, $keterangan);
                if ($stmt->execute()) {
                    $booking_success = 'Booking berhasil diajukan dan sedang menunggu persetujuan. Anda bisa melihat statusnya di <a href="../anggota/booking_saya.php">halaman booking saya</a>.';
                } else {
                    $booking_err = 'Gagal mengajukan booking. Silakan coba lagi.';
                }
                $stmt->close();
            }
        }
    }
}


$sql = "SELECT * FROM ruang_diskusi WHERE status = 'aktif' ORDER BY nama_ruang ASC";
$result = $mysqli->query($sql);
?>

<h1>Ruang Diskusi</h1>
<p>Lihat dan booking ruang diskusi yang tersedia.</p>

<?php if(!empty($booking_err)): ?>
    <div class="alert alert-danger"><?php echo $booking_err; ?></div>
<?php endif; ?>
<?php if(!empty($booking_success)): ?>
    <div class="alert alert-success"><?php echo $booking_success; ?></div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-2 g-4">
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
    ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($row['nama_ruang']); ?></h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Kapasitas:</strong> <?php echo htmlspecialchars($row['kapasitas']); ?> orang</p>
                        <p><strong>Fasilitas:</strong></p>
                        <ul>
                            <?php 
                            $fasilitas = explode("\n", htmlspecialchars($row['fasilitas']));
                            foreach($fasilitas as $f) {
                                if(!empty(trim($f))) echo '<li>' . trim($f) . '</li>';
                            }
                            ?>
                        </ul>
                        <a href="<?php echo htmlspecialchars($row['calendar_url']); ?>" class="btn btn-outline-secondary btn-sm mb-3" target="_blank">
                            <i class="fas fa-calendar-alt"></i> Cek Jadwal di Google Calendar
                        </a>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#booking-form-<?php echo $row['id_ruang']; ?>">
                            <i class="fas fa-plus-circle"></i> Ajukan Booking
                        </button>
                        <div class="collapse mt-3" id="booking-form-<?php echo $row['id_ruang']; ?>">
                            <form action="daftar.php" method="POST">
                                <input type="hidden" name="id_ruang" value="<?php echo $row['id_ruang']; ?>">
                                <div class="mb-3">
                                    <label for="tanggal-<?php echo $row['id_ruang']; ?>" class="form-label">Tanggal</label>
                                    <input type="date" name="tanggal" id="tanggal-<?php echo $row['id_ruang']; ?>" class="form-control" required>
                                </div>
                                <div class="row">
                                    <div class="col">
                                        <label for="jam_mulai-<?php echo $row['id_ruang']; ?>" class="form-label">Jam Mulai</label>
                                        <input type="time" name="jam_mulai" id="jam_mulai-<?php echo $row['id_ruang']; ?>" class="form-control" required>
                                    </div>
                                    <div class="col">
                                        <label for="jam_selesai-<?php echo $row['id_ruang']; ?>" class="form-label">Jam Selesai</label>
                                        <input type="time" name="jam_selesai" id="jam_selesai-<?php echo $row['id_ruang']; ?>" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3 mt-3">
                                    <label for="keterangan-<?php echo $row['id_ruang']; ?>" class="form-label">Keterangan</label>
                                    <textarea name="keterangan" id="keterangan-<?php echo $row['id_ruang']; ?>" class="form-control" rows="2" placeholder="Contoh: Diskusi kelompok mata kuliah PW" required></textarea>
                                </div>
                                <button type="submit" name="submit_booking" class="btn btn-success">Kirim Permintaan</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
    <?php
        }
    } else {
        echo '<div class="col-12"><div class="alert alert-info">Belum ada ruang diskusi yang terdaftar.</div></div>';
    }
    ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
