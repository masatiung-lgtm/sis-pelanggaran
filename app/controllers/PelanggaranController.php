<?php
namespace App\Controllers;

use App\Models\Database;
use App\Models\PelanggaranModel;
use App\Models\SiswaModel;
use App\Libraries\WhatsAppAPI;

class PelanggaranController {
    private $db;
    private $pelanggaranModel;
    private $siswaModel;
    private $whatsappAPI;
    
    public function __construct() {
        $this->db = new Database();
        $this->pelanggaranModel = new PelanggaranModel($this->db);
        $this->siswaModel = new SiswaModel($this->db);
        $this->whatsappAPI = new WhatsAppAPI();
    }
    
    public function index() {
        $pelanggaran = $this->pelanggaranModel->getAllWithDetails();
        $jenisPelanggaran = $this->pelanggaranModel->getJenisPelanggaran();
        $siswa = $this->siswaModel->getAll("status = 'aktif'");
        
        require_once APP_ROOT . '/views/pelanggaran/index.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'siswa_id' => $this->db->escape($_POST['siswa_id']),
                'jenis_pelanggaran_id' => $this->db->escape($_POST['jenis_pelanggaran_id']),
                'guru_id' => $_SESSION['user_id'],
                'tanggal' => date('Y-m-d'),
                'jam' => date('H:i:s'),
                'point' => $this->db->escape($_POST['point']),
                'catatan' => $this->db->escape($_POST['catatan']),
                'status' => 'tercatat'
            ];
            
            // Upload bukti foto
            if (isset($_FILES['bukti_foto']) && $_FILES['bukti_foto']['error'] == 0) {
                $uploadResult = $this->uploadBuktiFoto($_FILES['bukti_foto']);
                if ($uploadResult['success']) {
                    $data['bukti_foto'] = $uploadResult['filename'];
                }
            }
            
            // Simpan pelanggaran
            if ($this->pelanggaranModel->create($data)) {
                // Update total point siswa
                $this->siswaModel->updateTotalPoint($data['siswa_id']);
                
                // Kirim notifikasi WhatsApp
                $this->sendWhatsAppNotification($data['siswa_id'], $data);
                
                // Cek trigger point
                $this->checkPointTriggers($data['siswa_id']);
                
                $_SESSION['success'] = 'Pelanggaran berhasil dicatat!';
                
                // Log aktivitas
                $this->logAktivitas($_SESSION['user_id'], 
                    "Mencatat pelanggaran untuk siswa ID: {$data['siswa_id']}");
            } else {
                $_SESSION['error'] = 'Gagal mencatat pelanggaran!';
            }
            
            header("Location: " . BASE_URL . "/?page=pelanggaran/index");
            exit;
        }
        
        require_once APP_ROOT . '/views/pelanggaran/create.php';
    }
    
    public function history() {
        $siswaId = $_GET['siswa_id'] ?? null;
        
        if ($siswaId) {
            $pelanggaran = $this->pelanggaranModel->getBySiswa($siswaId);
            $siswa = $this->siswaModel->getById($siswaId);
        } else {
            $pelanggaran = [];
            $siswa = null;
        }
        
        require_once APP_ROOT . '/views/pelanggaran/history.php';
    }
    
    private function uploadBuktiFoto($file) {
        $uploadDir = APP_ROOT . '/public/uploads/bukti/';
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'message' => 'Jenis file tidak diizinkan'];
        }
        
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => 'Ukuran file terlalu besar'];
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'bukti_' . time() . '_' . uniqid() . '.' . $extension;
        $targetPath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => true, 'filename' => $filename];
        }
        
        return ['success' => false, 'message' => 'Gagal mengupload file'];
    }
    
    private function sendWhatsAppNotification($siswaId, $pelanggaranData) {
        $siswa = $this->siswaModel->getById($siswaId);
        $jenisPelanggaran = $this->pelanggaranModel->getJenisPelanggaranById(
            $pelanggaranData['jenis_pelanggaran_id']
        );
        
        if ($siswa && $siswa['no_hp_ortu']) {
            $message = "Assalamu'alaikum Wr. Wb.\n\n";
            $message .= "Kami informasikan bahwa Ananda *{$siswa['nama_lengkap']}* kelas *{$siswa['nama_kelas']}*\n";
            $message .= "telah melakukan pelanggaran:\n";
            $message .= "*{$jenisPelanggaran['nama_pelanggaran']}*\n";
            $message .= "Point: *{$pelanggaranData['point']}*\n";
            $message .= "Total point saat ini: *{$siswa['total_point']}*\n\n";
            $message .= "Dimohon kepada orang tua untuk memberikan pembinaan.\n";
            $message .= "Terima kasih.";
            
            $response = $this->whatsappAPI->sendMessage($siswa['no_hp_ortu'], $message);
            
            // Update status notifikasi
            if ($response['success']) {
                $this->pelanggaranModel->updateNotifikasiStatus($pelanggaranData['id'], true);
            }
        }
    }
    
    private function checkPointTriggers($siswaId) {
        $siswa = $this->siswaModel->getById($siswaId);
        $totalPoint = $siswa['total_point'];
        
        // Ambil setting point dari database
        $settings = $this->db->select('settings');
        $pointSettings = [];
        
        foreach ($settings as $setting) {
            $pointSettings[$setting['nama_setting']] = $setting['nilai_setting'];
        }
        
        $pointPanggilan = $pointSettings['point_panggilan_ortu'] ?? 50;
        $pointSkorsing = $pointSettings['point_skorsing'] ?? 75;
        $pointDikeluarkan = $pointSettings['point_dikeluarkan'] ?? 100;
        
        // Cek trigger dan buat surat otomatis
        if ($totalPoint >= $pointPanggilan && $totalPoint < $pointSkorsing) {
            $this->createSuratPanggilan($siswaId, $totalPoint);
        } elseif ($totalPoint >= $pointSkorsing && $totalPoint < $pointDikeluarkan) {
            $this->createSuratSkorsing($siswaId, $totalPoint);
        } elseif ($totalPoint >= $pointDikeluarkan) {
            $this->createSuratPemberhentian($siswaId, $totalPoint);
        }
    }
    
    private function createSuratPanggilan($siswaId, $totalPoint) {
        // Implementasi pembuatan surat panggilan otomatis
        // ... (akan dilanjutkan di bagian SuratController)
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
}