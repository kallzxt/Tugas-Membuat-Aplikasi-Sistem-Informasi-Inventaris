<?php
include "koneksi.php";
include "auth_helper.php";

secure_session_start();
check_rate_limit();

$error = "";
$csrf_token = generate_csrf_token();

// Redirect jika sudah login atau auto-login via cookie
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
} elseif (isset($_COOKIE['remember_me'])) {
    handle_remember_me_login();
    if (isset($_SESSION["user_id"])) {
        header("Location: index.php");
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die("CSRF Token mismatch!");
    }

    $identifier = trim($_POST["identifier"]);
    $password = $_POST["password"];
    $remember = isset($_POST["remember"]); // Cek Remember Me

    if (empty($identifier) || empty($password)) {
        $error = "Semua field harus diisi!";
    } else {
        $stmt = $conn->prepare("SELECT id, username, email, password_hash, nama_lengkap FROM users WHERE (username = ? OR email = ?) AND deleted_at IS NULL");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user["password_hash"])) {
                session_regenerate_id(true);
                
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
                
                // Jika "Remember Me" dicentang, buat token persisten
                if ($remember) {
                    create_remember_me_token($user['id']);
                }
                
                log_audit("LOGIN", "User berhasil login: " . $user['username'] . ($remember ? " (Remember Me aktif)" : ""));
                
                header("Location: index.php");
                exit();
            } else {
                record_login_attempt();
                log_audit("LOGIN_FAILED", "Password salah untuk: " . $identifier);
                $error = "Kredensial tidak valid!";
            }
        } else {
            record_login_attempt();
            log_audit("LOGIN_FAILED", "User tidak ditemukan: " . $identifier);
            $error = "Kredensial tidak valid!";
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Aman - Inventaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); height: 100vh; display: flex; align-items: center; }
        .login-card { border-radius: 20px; border: none; overflow: hidden; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card login-card shadow-lg mx-auto" style="max-width: 420px;">
            <div class="card-header bg-dark text-white text-center py-4">
                <h4 class="mb-0"><i class="bi bi-shield-lock-fill me-2"></i>Sistem Inventaris</h4>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="mb-3">
                        <label class="form-label">Username / Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="identifier" class="form-control" placeholder="Masukkan username atau email" required autofocus>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>
                    </div>
                    <div class="mb-3 form-check d-flex justify-content-between">
                        <div>
                            <input type="checkbox" name="remember" class="form-check-input" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">Ingat Saya</label>
                        </div>
                        <a href="forgot-password.php" class="text-decoration-none small">Lupa Password?</a>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 py-2 mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>
            </div>
            <div class="card-footer text-center py-3 bg-light border-0">
                <p class="mb-0 small text-muted">Belum punya akun? <a href="register.php" class="text-dark fw-bold">Daftar Akun</a></p>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
