<?php
require_once 'config.php';
$page_title = 'Lupa Password';
$hide_navbar = true;
$hide_footer = true;

$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');
    if ($email === '') {
        $errors[] = 'Email wajib diisi';
    } else {
        $stmt = $conn->prepare('SELECT id_anggota, nama FROM anggota WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $row = $res->fetch_assoc();
            // Generate temporary password
            $temp = bin2hex(random_bytes(4)); // 8 chars
            $hash = password_hash($temp, PASSWORD_DEFAULT);
            $update = $conn->prepare('UPDATE anggota SET password = ? WHERE id_anggota = ?');
            $update->bind_param('si', $hash, $row['id_anggota']);
            if ($update->execute()) {
                $message = "Password sementara dibuat: <strong>" . htmlspecialchars($temp) . "</strong>. Silakan login lalu ubah password Anda di profil.";
            } else {
                $errors[] = 'Gagal mengatur password sementara. Silakan hubungi admin.';
            }
            $update->close();
        } else {
            $errors[] = 'Email tidak ditemukan';
        }
        $stmt->close();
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
                <i class="fas fa-key text-4xl text-blue-600 mb-3"></i>
                <h2>Lupa Password</h2>
                <p class="text-gray-600 text-sm mt-2">Masukkan email Anda untuk menerima password sementara</p>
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

            <?php if ($message): ?>
                <div class="alert alert-success mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="form-label">Email terdaftar</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-full">Buat Password Sementara</button>
            </form>

            <div class="mt-4 text-center">
                <a href="login_anggota.php" class="text-sm text-gray-600 hover:text-gray-800">Kembali ke Login</a>
            </div>
        </div>
    </div>
</body>
</html>
