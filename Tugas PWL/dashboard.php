<?php
require_once 'koneksi.php';
require_once 'auth_helper.php';
check_auth();

$username = $_SESSION["username"];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Aplikasi Saya</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link text-white">
                            <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-danger btn-sm mt-1" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 80px; height: 80px;">
                                <i class="bi bi-person-circle fs-1"></i>
                            </div>
                        </div>
                        <h2 class="fw-bold">Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h2>
                        <p class="lead text-muted">Anda berhasil masuk sebagai <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></p>
                        <hr class="my-4 mx-auto" style="max-width: 200px;">
                        <p>Anda sekarang memiliki akses penuh ke sistem inventaris.</p>
                        <div class="mt-4">
                            <a href="index.php" class="btn btn-primary px-4 shadow-sm">
                                <i class="bi bi-box-seam me-2"></i> Lihat Inventaris
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
