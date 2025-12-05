<?php
session_start();

// Define base URL
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', rtrim($base_url, '/'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    
    // Simple validation
    if (empty($username) || empty($password) || empty($role)) {
        $_SESSION['error'] = 'Semua field harus diisi!';
        header('Location: ' . BASE_URL . '?page=auth/login');
        exit;
    }
    
    // Database connection
    $conn = new mysqli("localhost", "root", "", "db_point_pelanggaran");
    
    if ($conn->connect_error) {
        $_SESSION['error'] = 'Koneksi database gagal!';
        header('Location: ' . BASE_URL . '?page=auth/login');
        exit;
    }
    
    // Query user
    $sql = "SELECT * FROM users WHERE username = ? AND role = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // For demo, accept 'admin123' as password for all users
        // In production, use: password_verify($password, $user['password'])
        if ($password === 'admin123' || password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect based on role
            switch ($role) {
                case 'admin':
                    header('Location: ' . BASE_URL . '?page=admin/dashboard');
                    break;
                case 'guru_bk':
                case 'wali_kelas':
                case 'operator':
                default:
                    header('Location: ' . BASE_URL . '?page=admin/dashboard');
            }
            exit;
        } else {
            $_SESSION['error'] = 'Password salah!';
        }
    } else {
        $_SESSION['error'] = 'Username atau role salah!';
    }
    
    $stmt->close();
    $conn->close();
    
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}
?>