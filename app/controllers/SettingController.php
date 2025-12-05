<?php
require_once '../config/database.php';

class SettingController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Pengaturan Umum
    public function getPengaturan() {
        $query = "SELECT * FROM pengaturan WHERE id = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updatePengaturan($data) {
        $query = "UPDATE pengaturan SET 
                  nama_sekolah = :nama_sekolah,
                  alamat = :alamat,
                  telepon = :telepon,
                  email = :email,
                  kepala_sekolah = :kepala_sekolah,
                  nip_kepsek = :nip_kepsek,
                  updated_at = NOW()
                  WHERE id = 1";
        
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute([
            ':nama_sekolah' => $data['nama_sekolah'],
            ':alamat' => $data['alamat'],
            ':telepon' => $data['telepon'],
            ':email' => $data['email'],
            ':kepala_sekolah' => $data['kepala_sekolah'],
            ':nip_kepsek' => $data['nip_kepsek']
        ]);
    }

    // Log Aktivitas
    public function logAktivitas($user_id, $username, $aksi, $keterangan = '') {
        $query = "INSERT INTO log_aktivitas (user_id, username, aksi, keterangan, ip_address, user_agent) 
                  VALUES (:user_id, :username, :aksi, :keterangan, :ip_address, :user_agent)";
        
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute([
            ':user_id' => $user_id,
            ':username' => $username,
            ':aksi' => $aksi,
            ':keterangan' => $keterangan,
            ':ip_address' => $_SERVER['REMOTE_ADDR'],
            ':user_agent' => $_SERVER['HTTP_USER_AGENT']
        ]);
    }

    public function getLogAktivitas($limit = 100) {
        $query = "SELECT * FROM log_aktivitas ORDER BY created_at DESC LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Manajemen User
    public function getAllUsers() {
        $query = "SELECT id, username, nama_lengkap, role, created_at FROM users ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById($id) {
        $query = "SELECT id, username, nama_lengkap, role FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createUser($data) {
        $query = "INSERT INTO users (username, password, nama_lengkap, role) 
                  VALUES (:username, :password, :nama_lengkap, :role)";
        
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute([
            ':username' => $data['username'],
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':nama_lengkap' => $data['nama_lengkap'],
            ':role' => $data['role']
        ]);
    }

    public function updateUser($id, $data) {
        if (!empty($data['password'])) {
            $query = "UPDATE users SET 
                      username = :username,
                      password = :password,
                      nama_lengkap = :nama_lengkap,
                      role = :role
                      WHERE id = :id";
            
            $params = [
                ':username' => $data['username'],
                ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':nama_lengkap' => $data['nama_lengkap'],
                ':role' => $data['role'],
                ':id' => $id
            ];
        } else {
            $query = "UPDATE users SET 
                      username = :username,
                      nama_lengkap = :nama_lengkap,
                      role = :role
                      WHERE id = :id";
            
            $params = [
                ':username' => $data['username'],
                ':nama_lengkap' => $data['nama_lengkap'],
                ':role' => $data['role'],
                ':id' => $id
            ];
        }
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }

    public function deleteUser($id) {
        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }
}
?>