<?php
include "koneksi.php";
include "auth_helper.php";

secure_session_start();
$csrf_token = generate_csrf_token();

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Protection
    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("CSRF Token mismatch!");
    }

    $nama_lengkap = trim($_POST["nama_lengkap"]);
    $email = trim($_POST["email"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Validasi
    if (empty($nama_lengkap) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
        $error = "Semua field harus diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif (strlen($username) < 4) {
        $error = "Username minimal 4 karakter!";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        // Cek username atau email sudah ada (termasuk yang tidak dihapus)
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND deleted_at IS NULL");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = "Username atau Email sudah terdaftar!";
        } else {
            // Hash Password dengan Bcrypt (Cost 12)
            $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $conn->prepare("INSERT INTO users (nama_lengkap, username, email, password_hash) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nama_lengkap, $username, $email, $hashed_password);

            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Silakan <a href='login.php' class='alert-link'>Login di sini</a>";
                log_audit("REGISTER", "User baru terdaftar: " . $username);
            } else {
                $error = "Gagal mendaftar!";
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun Aman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container" style="max-width: 500px;">
        <div class="card shadow">
            <div class="card-header bg-primary text-white text-center">
                <h3>Registrasi Akun</h3>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?> <div class="alert alert-danger"><?= $error ?></div> <?php endif; ?>
                <?php if ($success): ?> <div class="alert alert-success"><?= $success ?></div> <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required placeholder="Min 8 Karakter">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Konfirmasi</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Daftar Sekarang</button>
                </form>
            </div>
            <div class="card-footer text-center py-3">
                <p class="mb-0">Sudah punya akun? <a href="login.php">Login</a></p>
            </div>
        </div>
    </div>
</body>
</html>
