<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Define base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', rtrim($base_url, '/'));

// Define root path
define('ROOT_PATH', __DIR__);

// Simple routing
$page = isset($_GET['page']) ? $_GET['page'] : 'auth/login';

// Page mapping untuk halaman yang belum ada
$page_mapping = [
    // Dashboard & Admin
    'admin/dashboard' => 'admin/dashboard',
    'admin/backup' => 'admin/backup',
    
    // Data Master
    'siswa' => 'siswa/index',
    'siswa/detail' => 'siswa/detail',
    'siswa/edit' => 'siswa/edit',
    'siswa/create' => 'siswa/create',
    
    // Pelanggaran
    'pelanggaran' => 'pelanggaran/index',
    'pelanggaran/create' => 'pelanggaran/create',
    'pelanggaran/detail' => 'pelanggaran/detail',
    'pelanggaran/edit' => 'pelanggaran/edit',
    
    // Laporan
    'laporan' => 'laporan/index',
    
    // Surat
    'surat' => 'surat/index',
    'surat/panggilan' => 'surat/panggilan',
    'surat/skorsing' => 'surat/skorsing',
    'surat/riwayat' => 'surat/riwayat',
    
    // Pengaturan
    'pengaturan' => 'pengaturan/index',
    'pengaturan/whatsapp' => 'pengaturan/whatsapp',
    'pengaturan/umum' => 'pengaturan/umum',
    'pengaturan/pelanggaran' => 'pengaturan/pelanggaran',
    
    // Auth
    'auth/login' => 'auth/login',
    'auth/reset-password' => 'auth/reset-password',
    'auth/logout' => 'auth/logout'
];

// Map page ke file yang benar
if (isset($page_mapping[$page])) {
    $page = $page_mapping[$page];
} else {
    // Default to 404 if page not found
    $page = 'error/404';
}

// Protect pages
$public_pages = ['auth/login', 'auth/reset-password', 'error/404'];

if (!in_array($page, $public_pages) && !isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Database connection function
function getDBConnection() {
    $host = "localhost";
    $username = "root";
    $password = "";
    $database = "db_point_pelanggaran";
    
    $conn = new mysqli($host, $username, $password, $database);
    
    if ($conn->connect_error) {
        die("Koneksi database gagal: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    return $conn;
}

// Include page
$page_file = ROOT_PATH . '/views/' . $page . '.php';

if (file_exists($page_file)) {
    include $page_file;
} else {
    // Simple 404 page
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>404 Halaman Tidak Ditemukan</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <i class="fas fa-exclamation-triangle fa-5x text-warning mb-4"></i>
                    <h1 class="text-danger">404</h1>
                    <h3>Halaman Tidak Ditemukan</h3>
                    <p>Halaman <strong>' . htmlspecialchars($page) . '</strong> tidak tersedia atau sedang dalam pengembangan.</p>
                    <div class="mt-4">
                        <a href="' . BASE_URL . '?page=admin/dashboard" class="btn btn-primary me-2">
                            <i class="fas fa-home me-2"></i>Kembali ke Dashboard
                        </a>
                        <a href="' . BASE_URL . '" class="btn btn-success">
                            <i class="fas fa-redo me-2"></i>Refresh
                        </a>
                    </div>
                    <div class="mt-4">
                        <p class="text-muted">Halaman yang tersedia:</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="' . BASE_URL . '?page=siswa" class="btn btn-sm btn-outline-primary">Data Siswa</a>
                            <a href="' . BASE_URL . '?page=pelanggaran" class="btn btn-sm btn-outline-warning">Pelanggaran</a>
                            <a href="' . BASE_URL . '?page=laporan" class="btn btn-sm btn-outline-info">Laporan</a>
                            <a href="' . BASE_URL . '?page=surat" class="btn btn-sm btn-outline-success">Surat</a>
                            <a href="' . BASE_URL . '?page=pengaturan" class="btn btn-sm btn-outline-dark">Pengaturan</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>';
}