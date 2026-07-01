<?php
require_once 'config.php';
$page_title = 'Daftar Anggota';
$hide_navbar = true;
$hide_footer = true;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = clean_input($_POST['nim'] ?? '');
    $nama = clean_input($_POST['nama'] ?? '');
    $prodi = clean_input($_POST['prodi'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $no_hp = clean_input($_POST['no_hp'] ?? '');
    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if ($nim === '') $errors[] = 'NIM wajib diisi';
    if ($nama === '') $errors[] = 'Nama wajib diisi';
    if ($username === '') $errors[] = 'Username wajib diisi';
    if ($password === '') $errors[] = 'Password wajib diisi';
    if ($password !== $password_confirm) $errors[] = 'Password tidak cocok';

    // uniqueness checks
    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id_anggota FROM anggota WHERE username = ? OR nim = ? OR email = ? LIMIT 1');
        $stmt->bind_param('sss', $username, $nim, $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $errors[] = 'Username / NIM / Email sudah terdaftar';
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $conn->prepare('INSERT INTO anggota (nim, nama, prodi, email, no_hp, username, password, status, tgl_daftar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE())');
        $status = 'aktif';
        $insert->bind_param('sssssss', $nim, $nama, $prodi, $email, $no_hp, $username, $hash, $status);
        if ($insert->execute()) {
            $_SESSION['flash_message'] = 'Pendaftaran berhasil. Silakan login.';
            $_SESSION['flash_type'] = 'success';
            redirect('login_anggota.php');
        } else {
            $errors[] = 'Gagal menyimpan data. Silakan coba lagi.';
        }
        $insert->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_title; ?> - Perpustakaan Nusantara Literasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <i class="fas fa-user-plus text-4xl text-blue-600 mb-3"></i>
                <h2>Daftar Anggota</h2>
                <p class="text-gray-600 text-sm mt-2">Buat akun untuk mengakses layanan</p>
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
                <div>
                    <label class="form-label">NIM</label>
                    <input type="text" name="nim" class="form-control" value="<?php echo isset($_POST['nim'])?htmlspecialchars($_POST['nim']):''; ?>" required>
                </div>
                <div>
                    <label class="form-label">Nama</label>
                    <input type="text" name="nama" class="form-control" value="<?php echo isset($_POST['nama'])?htmlspecialchars($_POST['nama']):''; ?>" required>
                </div>
                <div>
                    <label class="form-label">Program Studi</label>
                    <input type="text" name="prodi" class="form-control" value="<?php echo isset($_POST['prodi'])?htmlspecialchars($_POST['prodi']):''; ?>">
                </div>
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo isset($_POST['email'])?htmlspecialchars($_POST['email']):''; ?>">
                </div>
                <div>
                    <label class="form-label">No. HP</label>
                    <input type="text" name="no_hp" class="form-control" value="<?php echo isset($_POST['no_hp'])?htmlspecialchars($_POST['no_hp']):''; ?>">
                </div>
                <div>
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="<?php echo isset($_POST['username'])?htmlspecialchars($_POST['username']):''; ?>" required>
                </div>
                <div>
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="password_confirm" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-full">Daftar</button>
            </form>

            <div class="mt-4 text-center">
                <a href="login_anggota.php" class="text-sm text-gray-600 hover:text-gray-800">Kembali ke Login</a>
            </div>
        </div>
    </div>
</body>
</html>
