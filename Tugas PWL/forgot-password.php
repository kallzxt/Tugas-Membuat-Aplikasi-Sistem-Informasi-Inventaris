<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Inventaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; height: 100vh; display: flex; align-items: center; }
        .forgot-card { width: 100%; max-width: 400px; margin: auto; border: none; border-radius: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card forgot-card shadow-lg">
            <div class="card-body p-4 text-center">
                <div class="mb-4">
                    <i class="bi bi-question-circle text-warning" style="font-size: 4rem;"></i>
                </div>
                <h3>Lupa Password?</h3>
                <p class="text-muted">Masukkan email Anda untuk menerima instruksi pemulihan password.</p>
                
                <form action="" method="POST">
                    <div class="mb-3">
                        <input type="email" class="form-control form-control-lg" placeholder="Alamat Email" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-primary btn-lg" onclick="alert('Fitur pengiriman email sedang dalam pengembangan. Silakan hubungi administrator.')">Kirim Instruksi</button>
                    </div>
                </form>
                <div class="mt-4">
                    <a href="login.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Login</a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
