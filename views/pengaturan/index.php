<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Only admin can access
if ($_SESSION['role'] != 'admin') {
    header('Location: ' . BASE_URL . '?page=admin/dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .setting-card {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
        }
        .setting-card:hover {
            border-color: #2c7a5a;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .setting-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include ROOT_PATH . '/views/layouts/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <nav class="navbar navbar-custom">
            <div class="container-fluid">
                <div>
                    <h4 class="mb-0"><i class="fas fa-cog me-2 text-dark"></i>Pengaturan Sistem</h4>
                    <small class="text-muted">Konfigurasi dan preferensi sistem</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=admin/dashboard" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <a href="<?php echo BASE_URL; ?>?page=pengaturan/umum" class="text-decoration-none">
                        <div class="setting-card">
                            <div class="setting-icon text-primary">
                                <i class="fas fa-school"></i>
                            </div>
                            <h4>Pengaturan Umum</h4>
                            <p class="text-muted">Nama madrasah, alamat, kontak, dan informasi umum lainnya</p>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-4 mb-4">
                    <a href="<?php echo BASE_URL; ?>?page=pengaturan/whatsapp" class="text-decoration-none">
                        <div class="setting-card">
                            <div class="setting-icon text-success">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <h4>WhatsApp API</h4>
                            <p class="text-muted">Konfigurasi notifikasi WhatsApp otomatis ke orang tua</p>
                        </div>
                    </a>
                </div>
                
                <div class="col-md-4 mb-4">
                    <a href="<?php echo BASE_URL; ?>?page=pengaturan/pelanggaran" class="text-decoration-none">
                        <div class="setting-card">
                            <div class="setting-icon text-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h4>Pengaturan Pelanggaran</h4>
                            <p class="text-muted">Jenis pelanggaran, kategori, dan aturan point</p>
                        </div>
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="setting-card">
                        <div class="setting-icon text-info">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h4>Manajemen User</h4>
                        <p class="text-muted">Tambah, edit, dan hapus user dengan role berbeda</p>
                        <button class="btn btn-outline-info w-100" onclick="showComingSoon()">
                            Buka <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="setting-card">
                        <div class="setting-icon text-secondary">
                            <i class="fas fa-backup"></i>
                        </div>
                        <h4>Backup & Restore</h4>
                        <p class="text-muted">Cadangkan dan pulihkan data sistem</p>
                        <a href="<?php echo BASE_URL; ?>?page=admin/backup" class="btn btn-outline-secondary w-100">
                            Buka <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="setting-card">
                        <div class="setting-icon text-danger">
                            <i class="fas fa-history"></i>
                        </div>
                        <h4>Log Aktivitas</h4>
                        <p class="text-muted">Riwayat aktivitas user dalam sistem</p>
                        <button class="btn btn-outline-danger w-100" onclick="showComingSoon()">
                            Buka <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- System Info -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-info"></i>Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Versi Sistem</th>
                                    <td>1.0.0</td>
                                </tr>
                                <tr>
                                    <th>PHP Version</th>
                                    <td><?php echo phpversion(); ?></td>
                                </tr>
                                <tr>
                                    <th>Database</th>
                                    <td>MySQL</td>
                                </tr>
                                <tr>
                                    <th>Server</th>
                                    <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Total Siswa</th>
                                    <td>
                                        <?php
                                        $conn = getDBConnection();
                                        $result = $conn->query("SELECT COUNT(*) as total FROM siswa");
                                        echo $result->fetch_assoc()['total'];
                                        $conn->close();
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Total Pelanggaran</th>
                                    <td>
                                        <?php
                                        $conn = getDBConnection();
                                        $result = $conn->query("SELECT COUNT(*) as total FROM pelanggaran_siswa");
                                        echo $result->fetch_assoc()['total'];
                                        $conn->close();
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Total User</th>
                                    <td>
                                        <?php
                                        $conn = getDBConnection();
                                        $result = $conn->query("SELECT COUNT(*) as total FROM users");
                                        echo $result->fetch_assoc()['total'];
                                        $conn->close();
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Last Backup</th>
                                    <td>
                                        <?php
                                        $backup_file = ROOT_PATH . '/database/backups/backup_log.json';
                                        if (file_exists($backup_file)) {
                                            $logs = json_decode(file_get_contents($backup_file), true);
                                            if (!empty($logs)) {
                                                $last = end($logs);
                                                echo date('d/m/Y H:i', strtotime($last['date']));
                                            } else {
                                                echo 'Belum ada backup';
                                            }
                                        } else {
                                            echo 'Belum ada backup';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <h6><i class="fas fa-lightbulb me-2"></i>Tips:</h6>
                        <ul class="mb-0">
                            <li>Lakukan backup database secara rutin</li>
                            <li>Konfigurasi WhatsApp API untuk notifikasi otomatis</li>
                            <li>Update jenis pelanggaran sesuai kebutuhan madrasah</li>
                            <li>Review log aktivitas secara berkala</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showComingSoon() {
            alert('Fitur ini sedang dalam pengembangan');
        }
    </script>
</body>
</html>