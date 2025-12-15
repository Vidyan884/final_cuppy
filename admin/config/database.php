<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cuppy_db');

// Path ke folder assets gambar Flutter
define('ASSETS_PATH', realpath(__DIR__ . '/../../demo/assets/img/'));
define('ASSETS_URL', '../demo/assets/img/');

// Disable mysqli exception untuk handle error manual
mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Helper function untuk mendapatkan URL gambar produk
function getProductImageUrl($image) {
    if (empty($image)) {
        return 'assets/img/placeholder.png';
    }
    
    // Cek apakah file ada di folder Flutter assets
    $flutterPath = ASSETS_PATH . '/' . $image;
    if (file_exists($flutterPath)) {
        return ASSETS_URL . $image;
    }
    
    // Cek di folder uploads admin
    $uploadPath = __DIR__ . '/../uploads/' . $image;
    if (file_exists($uploadPath)) {
        return 'uploads/' . $image;
    }
    
    return 'assets/img/placeholder.png';
}

// Helper untuk format rupiah
function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Helper untuk mendapatkan nama kategori
function getCategoryName($slug) {
    $categories = [
        'coffee' => 'Coffee',
        'non_coffee' => 'Non-Coffee',
        'food' => 'Food',
    ];
    return $categories[$slug] ?? ucfirst($slug);
}
