<?php
// config.php - Konfigurasi Database PDO (Security Hardened)
$host = 'localhost';
$db   = 'inventory_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    // Aktifkan error reporting Exception untuk penanganan error yang robust
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // Set default fetch mode ke associative array
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Matikan emulasi prepares agar query benar-benar diproses di DB server (Mencegah SQLi)
    PDO::ATTR_EMULATE_PREPARES   => false,
    // Gunakan persistent connection jika diperlukan, tapi untuk sekarang standar
    PDO::ATTR_PERSISTENT         => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Log error secara internal (dalam produksi)
    // Jangan tampilkan detail database ke user publik
    error_log("Database Connection Error: " . $e->getMessage());
    die("Koneksi Database Gagal. Silakan hubungi administrator.");
}

/**
 * Helper function untuk Output Encoding (XSS Prevention)
 * Digunakan setiap kali menampilkan data dari database/user input ke HTML
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Validasi Nama Barang (Hanya huruf dan spasi)
 * Berdasarkan pola: /^[a-zA-Z\s]+$/
 */
function validate_nama_barang($nama) {
    return preg_match('/^[a-zA-Z\s]+$/', $nama);
}
?>
