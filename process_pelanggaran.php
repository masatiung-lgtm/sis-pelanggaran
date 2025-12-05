<?php
// process_pelanggaran.php
session_start();

// Define base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', rtrim($base_url, '/'));

// Database connection
$conn = new mysqli("localhost", "root", "", "db_point_pelanggaran");

if ($conn->connect_error) {
    $_SESSION['error'] = 'Koneksi database gagal!';
    header('Location: ' . BASE_URL . '?page=pelanggaran');
    exit;
}

$action = $_GET['action'] ?? '';

if ($action == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Get point value before deleting
    $sql = "SELECT siswa_id, point FROM pelanggaran_siswa WHERE id = $id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $siswa_id = $row['siswa_id'];
        $point = $row['point'];
        
        // Delete pelanggaran
        $delete_sql = "DELETE FROM pelanggaran_siswa WHERE id = $id";
        
        if ($conn->query($delete_sql)) {
            // Update siswa total point
            $update_sql = "UPDATE siswa SET total_point = total_point - $point WHERE id = $siswa_id";
            $conn->query($update_sql);
            
            $_SESSION['success'] = 'Pelanggaran berhasil dihapus!';
        } else {
            $_SESSION['error'] = 'Gagal menghapus pelanggaran: ' . $conn->error;
        }
    } else {
        $_SESSION['error'] = 'Data pelanggaran tidak ditemukan!';
    }
    
    header('Location: ' . BASE_URL . '?page=pelanggaran');
    exit;
}

$conn->close();
?>