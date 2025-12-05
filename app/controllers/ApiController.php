<?php
namespace App\Controllers;

class ApiController {
    private $db;
    
    public function __construct() {
        $this->db = new \App\Models\Database();
    }
    
    public function authenticate($request) {
        $username = $request['username'] ?? '';
        $password = $request['password'] ?? '';
        
        $sql = "SELECT id, username, nama_lengkap, role, foto FROM users 
                WHERE username = ? AND password = ? AND is_active = 1";
        
        $stmt = $this->db->conn->prepare($sql);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bind_param("ss", $username, $hashedPassword);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $token = $this->generateToken($user['id']);
            
            return [
                'success' => true,
                'token' => $token,
                'user' => $user
            ];
        }
        
        return ['success' => false, 'error' => 'Invalid credentials'];
    }
    
    public function getSiswa($params) {
        $token = $this->validateToken($params['token'] ?? '');
        
        if (!$token) {
            return ['success' => false, 'error' => 'Invalid token'];
        }
        
        $sql = "SELECT * FROM siswa WHERE status = 'aktif'";
        $result = $this->db->conn->query($sql);
        
        $siswa = [];
        while ($row = $result->fetch_assoc()) {
            $siswa[] = $row;
        }
        
        return ['success' => true, 'data' => $siswa];
    }
    
    public function addPelanggaran($data) {
        $token = $this->validateToken($data['token'] ?? '');
        
        if (!$token) {
            return ['success' => false, 'error' => 'Invalid token'];
        }
        
        // Save to database
        $sql = "INSERT INTO pelanggaran_siswa (siswa_id, jenis_pelanggaran_id, tanggal, point, catatan, bukti_foto, created_at) 
                VALUES (?, ?, NOW(), ?, ?, ?, NOW())";
        
        $stmt = $this->db->conn->prepare($sql);
        $stmt->bind_param("iiiss", 
            $data['siswa_id'],
            $data['jenis_pelanggaran_id'],
            $data['point'],
            $data['catatan'],
            $data['bukti_foto']
        );
        
        if ($stmt->execute()) {
            // Update total point
            $updateSql = "UPDATE siswa SET total_point = total_point + ? WHERE id = ?";
            $updateStmt = $this->db->conn->prepare($updateSql);
            $updateStmt->bind_param("ii", $data['point'], $data['siswa_id']);
            $updateStmt->execute();
            
            return ['success' => true, 'id' => $stmt->insert_id];
        }
        
        return ['success' => false, 'error' => $stmt->error];
    }
    
    public function syncOfflineData($data) {
        $token = $this->validateToken($data['token'] ?? '');
        
        if (!$token) {
            return ['success' => false, 'error' => 'Invalid token'];
        }
        
        $results = [];
        
        foreach ($data['pelanggaran'] as $pelanggaran) {
            $result = $this->addPelanggaran(array_merge($pelanggaran, ['token' => $data['token']]));
            $results[] = $result;
        }
        
        return ['success' => true, 'results' => $results];
    }
    
    private function generateToken($user_id) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        $sql = "INSERT INTO api_tokens (user_id, token, expires_at) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)";
        
        $stmt = $this->db->conn->prepare($sql);
        $stmt->bind_param("iss", $user_id, $token, $expires);
        $stmt->execute();
        
        return $token;
    }
    
    private function validateToken($token) {
        $sql = "SELECT user_id FROM api_tokens WHERE token = ? AND expires_at > NOW()";
        $stmt = $this->db->conn->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['user_id'];
        }
        
        return false;
    }
}