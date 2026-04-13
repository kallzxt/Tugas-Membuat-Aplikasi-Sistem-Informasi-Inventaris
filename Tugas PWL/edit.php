<?php
// edit.php - Edit Barang (Enhanced Security & Validation)
session_start();
require_once 'config.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];
$error = "";

try {
    $stmt = $pdo->prepare("SELECT * FROM barang WHERE id_barang = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Ralat Database: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode_barang = trim($_POST['kode_barang']);
    $nama_barang = trim($_POST['nama_barang']);
    $satuan = $_POST['satuan'];
    $harga_beli = filter_input(INPUT_POST, 'harga_beli', FILTER_VALIDATE_FLOAT);
    $harga_jual = filter_input(INPUT_POST, 'harga_jual', FILTER_VALIDATE_FLOAT);
    $jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $keterangan = trim($_POST['keterangan']);

    // Validasi Server-Side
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
        // Cek duplikasi kode (kecuali milik sendiri)
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kode_barang = :kode AND id_barang != :id");
        $stmt_check->execute([':kode' => $kode_barang, ':id' => $id]);
        if ($stmt_check->fetchColumn() > 0) {
            $error = "Kode Barang '$kode_barang' sudah digunakan.";
        }
    }

    if (!$error) {
        $new_foto_name = $row['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $foto_tmp = $_FILES['foto']['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $finfo->file($foto_tmp);
            
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($mime_type, $allowed_mimes) && $_FILES['foto']['size'] <= 2097152) {
                $extension = ($mime_type === 'image/png') ? 'png' : 'jpg';
                $new_foto_name = uniqid('IMG-', true) . '.' . $extension;
                if (move_uploaded_file($foto_tmp, 'uploads/' . $new_foto_name)) {
                    if ($row['foto'] && file_exists('uploads/' . $row['foto'])) {
                        unlink('uploads/' . $row['foto']);
                    }
                }
            } else {
                $error = "Foto tidak valid atau ukuran > 2MB.";
            }
        }

        if (!$error) {
            try {
                $sql = "UPDATE barang SET kode_barang = :kode, nama_barang = :nama, satuan = :satuan, 
                        harga_beli = :hb, harga_jual = :hj, jumlah = :jml, tanggal_masuk = :tgl, 
                        keterangan = :ket, foto = :foto WHERE id_barang = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':kode' => $kode_barang, ':nama' => $nama_barang, ':satuan' => $satuan,
                    ':hb' => $harga_beli, ':hj' => $harga_jual, ':jml' => $jumlah,
                    ':tgl' => $tanggal_masuk, ':ket' => $keterangan, ':foto' => $new_foto_name, ':id' => $id
                ]);
                
                $_SESSION['status'] = "Data barang berhasil diperbarui!";
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $error = "Gagal memperbarui data: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang - Keamanan Maksimal</title>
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
            <div class="card-header bg-warning py-3">
                <h5 class="mb-0 fw-bold">Edit Data Barang</h5>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm mb-4 border-0 border-start border-4 border-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form action="edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data" id="formBarang">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Kode Barang</label>
                            <input type="text" name="kode_barang" class="form-control" required value="<?= e($row['kode_barang']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nama Barang</label>
                            <input type="text" name="nama_barang" id="nama_barang" class="form-control" required value="<?= e($row['nama_barang']) ?>">
                            <div class="error-feedback" id="namaError">Hanya diperbolehkan huruf dan spasi.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Satuan</label>
                            <select name="satuan" class="form-select" required>
                                <option value="Pcs" <?= $row['satuan'] == 'Pcs' ? 'selected' : '' ?>>Pcs</option>
                                <option value="Unit" <?= $row['satuan'] == 'Unit' ? 'selected' : '' ?>>Unit</option>
                                <option value="Box" <?= $row['satuan'] == 'Box' ? 'selected' : '' ?>>Box</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Jumlah Stok</label>
                            <input type="number" name="jumlah" class="form-control" min="0" required value="<?= e($row['jumlah']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Tanggal Masuk</label>
                            <input type="date" name="tanggal_masuk" class="form-control" value="<?= e($row['tanggal_masuk']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Harga Beli (Rp)</label>
                            <input type="number" step="0.01" name="harga_beli" class="form-control" required value="<?= e($row['harga_beli']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Harga Jual (Rp)</label>
                            <input type="number" step="0.01" name="harga_jual" class="form-control" required value="<?= e($row['harga_jual']) ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"><?= e($row['keterangan']) ?></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Ganti Foto Barang (Biarkan kosong jika tidak ganti)</label>
                            <div class="mb-2">
                                <?php if ($row['foto'] && file_exists('uploads/' . $row['foto'])): ?>
                                    <img src="uploads/<?= $row['foto'] ?>" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto" class="form-control" accept="image/jpeg, image/png">
                        </div>

                        <div class="col-12 mt-4 pt-2 border-top d-flex justify-content-between">
                            <a href="index.php" class="btn btn-light border px-4">Batal</a>
                            <button type="submit" class="btn btn-primary px-5 fw-bold shadow-sm">Update Data</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const namaInput = document.getElementById('nama_barang');
        const namaError = document.getElementById('namaError');
        const regexNama = /^[a-zA-Z\s]+$/;

        namaInput.addEventListener('input', function() {
            if (!regexNama.test(this.value) && this.value !== '') {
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
