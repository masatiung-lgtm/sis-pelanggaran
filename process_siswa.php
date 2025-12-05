<?php
session_start();

// Define base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', rtrim($base_url, '/'));

// Database connection
$conn = new mysqli("localhost", "root", "", "db_point_pelanggaran");

if ($conn->connect_error) {
    $_SESSION['error'] = 'Koneksi database gagal!';
    header('Location: ' . BASE_URL . '?page=siswa');
    exit;
}

$action = $_GET['action'] ?? '';

if ($action == 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new student
    $nis = $conn->real_escape_string($_POST['nis']);
    $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
    $jenis_kelamin = $conn->real_escape_string($_POST['jenis_kelamin']);
    $kelas = $conn->real_escape_string($_POST['kelas']);
    $nama_ayah = $conn->real_escape_string($_POST['nama_ayah']);
    $nama_ibu = $conn->real_escape_string($_POST['nama_ibu']);
    $no_hp_ortu = $conn->real_escape_string($_POST['no_hp_ortu']);
    $status = $conn->real_escape_string($_POST['status'] ?? 'aktif');
    
    // Handle file upload
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'siswa_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = __DIR__ . '/uploads/siswa/' . $new_filename;
            
            // Create directory if not exists
            if (!is_dir(__DIR__ . '/uploads/siswa')) {
                mkdir(__DIR__ . '/uploads/siswa', 0755, true);
            }
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                $foto = $new_filename;
            }
        }
    }
    
    // Check if NIS already exists
    $check_sql = "SELECT id FROM siswa WHERE nis = '$nis'";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error'] = 'NIS sudah terdaftar!';
    } else {
        $sql = "INSERT INTO siswa (nis, nama_lengkap, jenis_kelamin, kelas, nama_ayah, nama_ibu, no_hp_ortu, foto, status) 
                VALUES ('$nis', '$nama_lengkap', '$jenis_kelamin', '$kelas', '$nama_ayah', '$nama_ibu', '$no_hp_ortu', '$foto', '$status')";
        
        if ($conn->query($sql) === TRUE) {
            $_SESSION['success'] = 'Data siswa berhasil ditambahkan!';
        } else {
            $_SESSION['error'] = 'Gagal menambah data siswa: ' . $conn->error;
        }
    }
    
    header('Location: ' . BASE_URL . '?page=siswa');
    exit;
    
} elseif ($action == 'delete' && isset($_GET['id'])) {
    // Delete student
    $id = intval($_GET['id']);
    
    $sql = "DELETE FROM siswa WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $_SESSION['success'] = 'Data siswa berhasil dihapus!';
    } else {
        $_SESSION['error'] = 'Gagal menghapus data siswa: ' . $conn->error;
    }
    
    header('Location: ' . BASE_URL . '?page=siswa');
    exit;
}

$conn->close();
?>