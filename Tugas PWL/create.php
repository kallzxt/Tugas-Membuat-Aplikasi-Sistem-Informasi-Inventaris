<?php
// create.php - Tambah Barang (Enhanced Security & Validation)
session_start();
require_once 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Sanitasi Input (Trim)
    $kode_barang = trim($_POST['kode_barang']);
    $nama_barang = trim($_POST['nama_barang']);
    $satuan = $_POST['satuan'];
    $harga_beli = filter_input(INPUT_POST, 'harga_beli', FILTER_VALIDATE_FLOAT);
    $harga_jual = filter_input(INPUT_POST, 'harga_jual', FILTER_VALIDATE_FLOAT);
    $jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $keterangan = trim($_POST['keterangan']);

    // 2. Validasi Server-Side (Comprehensive)
    if (empty($kode_barang) || empty($nama_barang) || empty($satuan) || $harga_beli === false || $harga_jual === false || $jumlah === false || empty($tanggal_masuk)) {
        $error = "Semua field wajib diisi dengan format yang benar.";
    } elseif (strlen($nama_barang) < 3 || strlen($nama_barang) > 100) {
        $error = "Nama barang harus antara 3 sampai 100 karakter.";
    } elseif (!validate_nama_barang($nama_barang)) {
        $error = "Nama barang hanya boleh berisi huruf dan spasi.";
    } elseif ($harga_beli <= 0 || $harga_jual <= 0 || $jumlah < 0) {
        $error = "Harga harus angka positif (lebih dari nol), dan stok tidak boleh negatif.";
    }

    if (!$error) {
        // Cek duplikasi kode barang menggunakan Prepared Statement
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kode_barang = :kode");
        $stmt_check->execute([':kode' => $kode_barang]);
        if ($stmt_check->fetchColumn() > 0) {
            $error = "Kode Barang '$kode_barang' sudah digunakan.";
        }
    }

    if (!$error) {
        // Penanganan Foto dengan Validasi Tipe Mime (Mencegah upload script berbahaya)
        $new_foto_name = "";
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $foto_tmp = $_FILES['foto']['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $finfo->file($foto_tmp);
            
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
            $foto_size = $_FILES['foto']['size'];

            if (in_array($mime_type, $allowed_mimes)) {
                if ($foto_size <= 2097152) { // 2MB
                    $extension = ($mime_type === 'image/png') ? 'png' : 'jpg';
                    $new_foto_name = uniqid('IMG-', true) . '.' . $extension;
                    move_uploaded_file($foto_tmp, 'uploads/' . $new_foto_name);
                } else {
                    $error = "Ukuran foto maksimal 2MB.";
                }
            } else {
                $error = "Format foto tidak valid. Gunakan JPG atau PNG.";
            }
        }

        if (!$error) {
            try {
                // 3. Simpan dengan Parameterized Query (Binding Tipe Data)
                $sql = "INSERT INTO barang (kode_barang, nama_barang, satuan, harga_beli, harga_jual, jumlah, tanggal_masuk, keterangan, foto) 
                        VALUES (:kode, :nama, :satuan, :hb, :hj, :jml, :tgl, :ket, :foto)";
                $stmt = $pdo->prepare($sql);
                
                $stmt->bindValue(':kode', $kode_barang, PDO::PARAM_STR);
                $stmt->bindValue(':nama', $nama_barang, PDO::PARAM_STR);
                $stmt->bindValue(':satuan', $satuan, PDO::PARAM_STR);
                $stmt->bindValue(':hb', $harga_beli); // Float dibind secara default
                $stmt->bindValue(':hj', $harga_jual);
                $stmt->bindValue(':jml', $jumlah, PDO::PARAM_INT);
                $stmt->bindValue(':tgl', $tanggal_masuk, PDO::PARAM_STR);
                $stmt->bindValue(':ket', $keterangan, PDO::PARAM_STR);
                $stmt->bindValue(':foto', $new_foto_name, PDO::PARAM_STR);
                
                $stmt->execute();
                
                $_SESSION['status'] = "Data barang berhasil disimpan!";
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $error = "Gagal menyimpan data: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Barang - Keamanan Maksimal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .error-feedback { color: #dc3545; font-size: 0.875em; margin-top: 0.25rem; display: none; }
        .is-invalid + .error-feedback { display: block; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow border-0 mx-auto" style="max-width: 800px;">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0 fw-bold">Tambah Inventaris Baru</h5>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm mb-4 border-0 border-start border-4 border-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form action="create.php" method="POST" enctype="multipart/form-data" id="formBarang">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Kode Barang</label>
                            <input type="text" name="kode_barang" class="form-control" placeholder="Contoh: LAP-001" required value="<?= isset($_POST['kode_barang']) ? e($_POST['kode_barang']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nama Barang</label>
                            <input type="text" name="nama_barang" id="nama_barang" class="form-control" placeholder="Hanya huruf..." required value="<?= isset($_POST['nama_barang']) ? e($_POST['nama_barang']) : '' ?>">
                            <div class="error-feedback" id="namaError">Hanya diperbolehkan huruf dan spasi.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Satuan</label>
                            <select name="satuan" class="form-select" required>
                                <option value="Pcs">Pcs</option>
                                <option value="Unit">Unit</option>
                                <option value="Box">Box</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Jumlah Stok</label>
                            <input type="number" name="jumlah" class="form-control" min="0" required value="<?= isset($_POST['jumlah']) ? e($_POST['jumlah']) : '0' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Tanggal Masuk</label>
                            <input type="date" name="tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Harga Beli (Rp)</label>
                            <input type="number" step="0.01" name="harga_beli" class="form-control" required value="<?= isset($_POST['harga_beli']) ? e($_POST['harga_beli']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Harga Jual (Rp)</label>
                            <input type="number" step="0.01" name="harga_jual" class="form-control" required value="<?= isset($_POST['harga_jual']) ? e($_POST['harga_jual']) : '' ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"><?= isset($_POST['keterangan']) ? e($_POST['keterangan']) : '' ?></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Foto Barang (Maks. 2MB)</label>
                            <input type="file" name="foto" class="form-control" accept="image/jpeg, image/png">
                        </div>

                        <div class="col-12 mt-4 pt-2 border-top d-flex justify-content-between">
                            <a href="index.php" class="btn btn-light border px-4">Batal</a>
                            <button type="submit" class="btn btn-primary px-5 fw-bold shadow-sm">Simpan Data</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Real-time Feedback & Client-side Validation
        const namaInput = document.getElementById('nama_barang');
        const namaError = document.getElementById('namaError');
        const regexNama = /^[a-zA-Z\s]+$/;

        namaInput.addEventListener('input', function() {
            if (this.value === '') {
                this.classList.remove('is-invalid');
                namaError.style.display = 'none';
            } else if (!regexNama.test(this.value)) {
                this.classList.add('is-invalid');
                namaError.style.display = 'block';
            } else {
                this.classList.remove('is-invalid');
                namaError.style.display = 'none';
            }
        });

        document.getElementById('formBarang').addEventListener('submit', function(e) {
            if (!regexNama.test(namaInput.value)) {
                e.preventDefault();
                namaInput.focus();
            }
        });
    </script>
</body>
</html>
