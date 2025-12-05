<?php
namespace App\Models;

class SiswaModel {
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    public function getAll($where = null, $limit = null) {
        $sql = "SELECT s.*, k.nama_kelas, k.tingkat 
                FROM siswa s 
                LEFT JOIN kelas k ON s.kelas_id = k.id";
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        $sql .= " ORDER BY s.nama_lengkap ASC";
        
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getById($id) {
        $sql = "SELECT s.*, k.nama_kelas, k.tingkat, k.wali_kelas_id 
                FROM siswa s 
                LEFT JOIN kelas k ON s.kelas_id = k.id 
                WHERE s.id = '$id'";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    public function create($data) {
        return $this->db->insert('siswa', $data);
    }
    
    public function update($id, $data) {
        return $this->db->update('siswa', $data, "id = '$id'");
    }
    
    public function delete($id) {
        return $this->db->delete('siswa', "id = '$id'");
    }
    
    public function getByKelas($kelasId) {
        $sql = "SELECT * FROM siswa 
                WHERE kelas_id = '$kelasId' 
                AND status = 'aktif' 
                ORDER BY nama_lengkap ASC";
        
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    
    public function updateTotalPoint($siswaId) {
        $sql = "UPDATE siswa s 
                SET total_point = (
                    SELECT COALESCE(SUM(point), 0) 
                    FROM pelanggaran_siswa 
                    WHERE siswa_id = '$siswaId' 
                    AND status = 'tercatat'
                ) 
                WHERE id = '$siswaId'";
        
        return $this->db->query($sql);
    }
    
    public function getTopPelanggar($limit = 10) {
        $sql = "SELECT s.nis, s.nama_lengkap, s.total_point, k.nama_kelas 
                FROM siswa s 
                LEFT JOIN kelas k ON s.kelas_id = k.id 
                WHERE s.status = 'aktif' 
                ORDER BY s.total_point DESC 
                LIMIT $limit";
        
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    
    public function importFromExcel($filePath) {
        // Implementasi import Excel menggunakan PHPExcel atau PhpSpreadsheet
        require_once APP_ROOT . '/app/libraries/ExcelHandler.php';
        
        $excel = new ExcelHandler();
        $data = $excel->read($filePath);
        
        $imported = 0;
        foreach ($data as $row) {
            $siswaData = [
                'nis' => $row['NIS'],
                'nama_lengkap' => $row['Nama'],
                'kelas_id' => $this->getKelasIdByName($row['Kelas']),
                'jenis_kelamin' => $row['Jenis Kelamin'],
                'nama_ayah' => $row['Nama Ayah'],
                'nama_ibu' => $row['Nama Ibu'],
                'no_hp_ortu' => $row['No HP Orang Tua']
            ];
            
            if ($this->create($siswaData)) {
                $imported++;
            }
        }
        
        return $imported;
    }
    
    private function getKelasIdByName($namaKelas) {
        $sql = "SELECT id FROM kelas WHERE nama_kelas = '$namaKelas' LIMIT 1";
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        
        return $row['id'] ?? null;
    }
}