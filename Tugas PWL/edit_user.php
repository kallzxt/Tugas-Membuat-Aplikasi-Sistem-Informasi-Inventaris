<?php
include "koneksi.php";
include "auth_helper.php";

check_auth();

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: users_admin.php");
    exit();
}

$error = "";
$success = "";
$csrf_token = generate_csrf_token();

// Ambil data user
$stmt = $conn->prepare("SELECT id, nama_lengkap, username, email FROM users WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    header("Location: users_admin.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("CSRF Token mismatch!");
    }

    $nama_lengkap = trim($_POST["nama_lengkap"]);
    $email = trim($_POST["email"]);
    $old_password = $_POST["old_password"];
    $new_password = $_POST["new_password"];

    // Update profil dasar
    if (empty($nama_lengkap) || empty($email)) {
        $error = "Nama dan Email wajib diisi!";
    } else {
        // Cek email duplikat kecuali milik user ini
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt_check->bind_param("si", $email, $id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $error = "Email sudah digunakan oleh user lain!";
        } else {
            // Update Data Profil
            $stmt_update = $conn->prepare("UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?");
            $stmt_update->bind_param("ssi", $nama_lengkap, $email, $id);
            $stmt_update->execute();
            $success = "Profil berhasil diperbarui!";
            log_audit("UPDATE_USER", "Admin mengupdate profil user ID: " . $id);

            // Ganti Password (jika diisi)
            if (!empty($new_password)) {
                if (empty($old_password)) {
                    $error = "Password lama wajib diisi untuk mengganti password!";
                } elseif (strlen($new_password) < 8) {
                    $error = "Password baru minimal 8 karakter!";
                } else {
                    // Verifikasi password lama
                    $stmt_pass = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
                    $stmt_pass->bind_param("i", $id);
                    $stmt_pass->execute();
                    $db_pass = $stmt_pass->get_result()->fetch_assoc()['password_hash'];

                    if (password_verify($old_password, $db_pass)) {
                        $new_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
                        $stmt_change = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                        $stmt_change->bind_param("si", $new_hash, $id);
                        $stmt_change->execute();
                        $success = "Profil dan Password berhasil diperbarui!";
                        log_audit("CHANGE_PASSWORD", "Admin mengganti password user ID: " . $id);
                    } else {
                        $error = "Password lama salah!";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit User - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container" style="max-width: 600px;">
        <div class="card shadow">
            <div class="card-header bg-warning py-3">
                <h4 class="mb-0">Edit User: <?= htmlspecialchars($user['username']) ?></h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?> <div class="alert alert-danger"><?= $error ?></div> <?php endif; ?>
                <?php if ($success): ?> <div class="alert alert-success"><?= $success ?></div> <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label">Password Lama (Isi jika ingin ganti password)</label>
                        <input type="password" name="old_password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru (Minimal 8 karakter)</label>
                        <input type="password" name="new_password" class="form-control">
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="users_admin.php" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
