<?php
namespace App\Controllers;

use App\Models\Database;
use App\Models\UserModel;

class AuthController {
    private $db;
    private $userModel;
    
    public function __construct() {
        $this->db = new Database();
        $this->userModel = new UserModel($this->db);
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $this->db->escape($_POST['username']);
            $password = $_POST['password'];
            $role = $this->db->escape($_POST['role']);
            
            $user = $this->userModel->authenticate($username, $password, $role);
            
            if ($user) {
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['foto'] = $user['foto'];
                
                // Update last login
                $this->userModel->updateLastLogin($user['id']);
                
                // Log aktivitas
                $this->logAktivitas($user['id'], 'Login ke sistem');
                
                // Redirect berdasarkan role
                $redirect = $this->getRedirectUrl($role);
                header("Location: " . BASE_URL . $redirect);
                exit;
            } else {
                session_start();
                $_SESSION['error'] = 'Username, password, atau role salah!';
                header("Location: " . BASE_URL . "/?page=auth/login");
                exit;
            }
        }
        
        // Tampilkan halaman login
        require_once APP_ROOT . '/views/auth/login.php';
    }
    
    public function logout() {
        session_start();
        
        if (isset($_SESSION['user_id'])) {
            $this->logAktivitas($_SESSION['user_id'], 'Logout dari sistem');
        }
        
        session_destroy();
        header("Location: " . BASE_URL . "/?page=auth/login");
        exit;
    }
    
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $this->db->escape($_POST['email']);
            $user = $this->userModel->getUserByEmail($email);
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Simpan token ke database
                $this->userModel->saveResetToken($user['id'], $token, $expires);
                
                // Kirim email reset password
                $this->sendResetEmail($email, $token);
                
                $_SESSION['success'] = 'Instruksi reset password telah dikirim ke email Anda.';
            } else {
                $_SESSION['error'] = 'Email tidak ditemukan.';
            }
            
            header("Location: " . BASE_URL . "/?page=auth/reset-password");
            exit;
        }
        
        require_once APP_ROOT . '/views/auth/reset-password.php';
    }
    
    private function getRedirectUrl($role) {
        switch ($role) {
            case 'admin':
                return '/?page=admin/dashboard';
            case 'guru_bk':
                return '/?page=pelanggaran/index';
            case 'wali_kelas':
                return '/?page=siswa/index';
            case 'operator':
                return '/?page=admin/dashboard';
            default:
                return '/?page=admin/dashboard';
        }
    }
    
    private function logAktivitas($userId, $aktivitas) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $data = [
            'user_id' => $userId,
            'aktivitas' => $aktivitas,
            'ip_address' => $ip,
            'user_agent' => $userAgent
        ];
        
        $this->db->insert('log_aktivitas', $data);
    }
    
    private function sendResetEmail($email, $token) {
        // Implementasi pengiriman email
        // Bisa menggunakan PHPMailer atau fungsi mail()
        $resetLink = BASE_URL . "/?page=auth/reset-confirm&token=" . $token;
        
        $subject = "Reset Password - Sistem Point Pelanggaran";
        $message = "Klik link berikut untuk reset password: " . $resetLink;
        $headers = "From: noreply@madrasah.sch.id";
        
        // mail($email, $subject, $message, $headers);
    }
}