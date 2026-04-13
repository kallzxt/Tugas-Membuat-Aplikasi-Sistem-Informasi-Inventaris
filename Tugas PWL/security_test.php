<?php
// security_test.php - Unit Test Sederhana untuk Validasi Keamanan
require_once 'config.php';

echo "<h2>🛡️ Menjalankan Ujian Keselamatan & Validasi...</h2>";

$tests = [
    // 1. Ujian Regex Nama Barang
    [
        'name' => 'Validasi Nama Barang (Huruf Sah)',
        'input' => 'Laptop Asus',
        'expected' => 1,
        'func' => 'validate_nama_barang'
    ],
    [
        'name' => 'Validasi Nama Barang (Mengandung Angka - Harus Gagal)',
        'input' => 'Laptop 123',
        'expected' => 0,
        'func' => 'validate_nama_barang'
    ],
    [
        'name' => 'Validasi Nama Barang (Simbol Tidak Sah - Harus Gagal)',
        'input' => 'Laptop@Asus!',
        'expected' => 0,
        'func' => 'validate_nama_barang'
    ],
    // 2. Ujian Output Encoding (XSS)
    [
        'name' => 'Output Encoding (XSS Prevention)',
        'input' => "<script>alert('xss')</script>",
        'expected' => "&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;",
        'func' => 'e'
    ]
];

$passed = 0;
foreach ($tests as $t) {
    $result = $t['func']($t['input']);
    $status = ($result === $t['expected']) ? "<span style='color:green;'>LULUS</span>" : "<span style='color:red;'>GAGAL</span>";
    if ($result === $t['expected']) $passed++;
    
    echo "<li>{$t['name']}: $status</li>";
}

echo "<hr>";
echo "<b>Keputusan: $passed / " . count($tests) . " ujian berjaya.</b>";
echo "<br><br><a href='index.php'>Kembali ke Aplikasi</a>";
?>
