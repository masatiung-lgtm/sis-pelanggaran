<?php
// app/libraries/ExcelExporter.php

class ExcelExporter {
    private $db;
    
    public function __construct() {
        $this->db = new mysqli("localhost", "root", "", "db_point_pelanggaran");
    }
    
    public function exportSiswa() {
        $sql = "SELECT 
                nis,
                nama_lengkap,
                CASE jenis_kelamin 
                    WHEN 'L' THEN 'Laki-laki' 
                    WHEN 'P' THEN 'Perempuan' 
                END as jenis_kelamin,
                kelas,
                nama_ayah,
                nama_ibu,
                no_hp_ortu,
                total_point,
                status,
                DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as tanggal_daftar
                FROM siswa 
                ORDER BY kelas, nama_lengkap";
        
        $result = $this->db->query($sql);
        
        $filename = "data_siswa_" . date('Y-m-d_H-i-s') . ".csv";
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Create exports directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fputs($fp, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
        
        // Headers
        $headers = [
            'NIS', 'Nama Lengkap', 'Jenis Kelamin', 'Kelas', 
            'Nama Ayah', 'Nama Ibu', 'No HP Orang Tua', 
            'Total Point', 'Status', 'Tanggal Daftar'
        ];
        fputcsv($fp, $headers, ';');
        
        // Data
        while ($row = $result->fetch_assoc()) {
            fputcsv($fp, $row, ';');
        }
        
        fclose($fp);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath)
        ];
    }
    
    public function exportPelanggaran($startDate = null, $endDate = null) {
        $sql = "SELECT 
                ps.tanggal,
                s.nis,
                s.nama_lengkap,
                s.kelas,
                jp.nama_pelanggaran,
                jp.kategori,
                ps.point,
                ps.catatan,
                DATE_FORMAT(ps.created_at, '%d/%m/%Y %H:%i') as waktu_input
                FROM pelanggaran_siswa ps
                JOIN siswa s ON ps.siswa_id = s.id
                JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
                WHERE 1=1";
        
        if ($startDate) {
            $sql .= " AND ps.tanggal >= '" . $this->db->real_escape_string($startDate) . "'";
        }
        if ($endDate) {
            $sql .= " AND ps.tanggal <= '" . $this->db->real_escape_string($endDate) . "'";
        }
        
        $sql .= " ORDER BY ps.tanggal DESC, ps.id DESC";
        
        $result = $this->db->query($sql);
        
        $filename = "data_pelanggaran_" . date('Y-m-d_H-i-s') . ".csv";
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Create exports directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fputs($fp, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
        
        // Headers
        $headers = [
            'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 
            'Jenis Pelanggaran', 'Kategori', 'Point', 
            'Catatan', 'Waktu Input'
        ];
        fputcsv($fp, $headers, ';');
        
        // Data
        while ($row = $result->fetch_assoc()) {
            fputcsv($fp, $row, ';');
        }
        
        fclose($fp);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath)
        ];
    }
    
    public function exportLaporanBulanan($month = null, $year = null) {
        if (!$month) $month = date('m');
        if (!$year) $year = date('Y');
        
        $sql = "SELECT 
                s.kelas,
                COUNT(ps.id) as jumlah_pelanggaran,
                SUM(ps.point) as total_point,
                GROUP_CONCAT(DISTINCT jp.kategori SEPARATOR ', ') as kategori_pelanggaran
                FROM siswa s
                LEFT JOIN pelanggaran_siswa ps ON s.id = ps.siswa_id 
                    AND MONTH(ps.tanggal) = $month 
                    AND YEAR(ps.tanggal) = $year
                LEFT JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
                WHERE s.status = 'aktif'
                GROUP BY s.kelas
                ORDER BY s.kelas";
        
        $result = $this->db->query($sql);
        
        $filename = "laporan_bulanan_{$month}_{$year}_" . date('Y-m-d_H-i-s') . ".csv";
        $filepath = __DIR__ . '/../../exports/' . $filename;
        
        // Create exports directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fputs($fp, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
        
        // Headers
        $headers = [
            'Kelas', 'Jumlah Pelanggaran', 'Total Point', 'Kategori Pelanggaran'
        ];
        fputcsv($fp, $headers, ';');
        
        // Data
        while ($row = $result->fetch_assoc()) {
            fputcsv($fp, $row, ';');
        }
        
        fclose($fp);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath)
        ];
    }
    
    public function importSiswaFromCSV($filepath) {
        if (!file_exists($filepath)) {
            return ['success' => false, 'error' => 'File not found'];
        }
        
        $fp = fopen($filepath, 'r');
        
        // Skip BOM if exists
        $bom = fread($fp, 3);
        if ($bom != chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            rewind($fp);
        }
        
        // Read headers
        $headers = fgetcsv($fp, 0, ';');
        
        $imported = 0;
        $failed = 0;
        $errors = [];
        
        while ($row = fgetcsv($fp, 0, ';')) {
            if (count($row) < 3) continue;
            
            $data = array_combine($headers, $row);
            
            // Validate required fields
            if (empty($data['NIS']) || empty($data['Nama Lengkap'])) {
                $failed++;
                $errors[] = "Baris " . ($imported + $failed + 1) . ": NIS dan Nama wajib diisi";
                continue;
            }
            
            // Prepare data for insert
            $nis = $this->db->real_escape_string($data['NIS']);
            $nama = $this->db->real_escape_string($data['Nama Lengkap']);
            $jenis_kelamin = isset($data['Jenis Kelamin']) ? 
                ($data['Jenis Kelamin'] == 'Perempuan' ? 'P' : 'L') : 'L';
            $kelas = isset($data['Kelas']) ? $this->db->real_escape_string($data['Kelas']) : '';
            $nama_ayah = isset($data['Nama Ayah']) ? $this->db->real_escape_string($data['Nama Ayah']) : '';
            $nama_ibu = isset($data['Nama Ibu']) ? $this->db->real_escape_string($data['Nama Ibu']) : '';
            $no_hp = isset($data['No HP Orang Tua']) ? $this->db->real_escape_string($data['No HP Orang Tua']) : '';
            
            // Check if NIS already exists
            $check = $this->db->query("SELECT id FROM siswa WHERE nis = '$nis'");
            if ($check->num_rows > 0) {
                // Update existing
                $sql = "UPDATE siswa SET 
                        nama_lengkap = '$nama',
                        jenis_kelamin = '$jenis_kelamin',
                        kelas = '$kelas',
                        nama_ayah = '$nama_ayah',
                        nama_ibu = '$nama_ibu',
                        no_hp_ortu = '$no_hp'
                        WHERE nis = '$nis'";
            } else {
                // Insert new
                $sql = "INSERT INTO siswa (nis, nama_lengkap, jenis_kelamin, kelas, 
                        nama_ayah, nama_ibu, no_hp_ortu, status) 
                        VALUES ('$nis', '$nama', '$jenis_kelamin', '$kelas',
                        '$nama_ayah', '$nama_ibu', '$no_hp', 'aktif')";
            }
            
            if ($this->db->query($sql)) {
                $imported++;
            } else {
                $failed++;
                $errors[] = "Baris " . ($imported + $failed + 1) . ": " . $this->db->error;
            }
        }
        
        fclose($fp);
        
        return [
            'success' => true,
            'imported' => $imported,
            'failed' => $failed,
            'errors' => $errors
        ];
    }
}