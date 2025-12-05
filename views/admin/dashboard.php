<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .sidebar {
            background: linear-gradient(180deg, #2c7a5a 0%, #1a5d3e 100%);
            color: white;
            min-height: 100vh;
            padding: 0;
            position: fixed;
            width: 250px;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-menu {
            padding: 20px 0;
        }
        .sidebar-menu a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: block;
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: #d4a76a;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .navbar-custom {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-radius: 10px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid #2c7a5a;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            color: #2c7a5a;
            margin-bottom: 10px;
        }
        .user-badge {
            background: #e8f5e9;
            color: #2c7a5a;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5>Sistem Point Pelanggaran</h5>
            <small class="text-white-50">Madrasah Aliyah</small>
        </div>
        
        <div class="sidebar-user text-center py-3">
            <div class="mb-2">
                <i class="fas fa-user-circle fa-3x"></i>
            </div>
            <h6 class="mb-1"><?php echo $_SESSION['nama_lengkap']; ?></h6>
            <span class="badge bg-light text-success"><?php echo $_SESSION['role']; ?></span>
        </div>
        
        <div class="sidebar-menu">
            <a href="<?php echo BASE_URL; ?>?page=admin/dashboard" class="active">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a href="<?php echo BASE_URL; ?>?page=siswa">
                <i class="fas fa-users me-2"></i> Data Siswa
            </a>
            <a href="<?php echo BASE_URL; ?>?page=pelanggaran">
                <i class="fas fa-exclamation-triangle me-2"></i> Pelanggaran
            </a>
            <a href="<?php echo BASE_URL; ?>?page=laporan">
                <i class="fas fa-chart-bar me-2"></i> Laporan
            </a>
            <a href="<?php echo BASE_URL; ?>?page=surat">
                <i class="fas fa-envelope me-2"></i> Surat
            </a>
            <a href="<?php echo BASE_URL; ?>/logout.php" class="mt-5">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <nav class="navbar navbar-custom">
            <div class="container-fluid">
                <div>
                    <h4 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-success"></i>Dashboard Admin</h4>
                    <small class="text-muted">Selamat datang di sistem point pelanggaran</small>
                </div>
                <div>
                    <span class="me-3"><?php echo date('d F Y'); ?></span>
                    <button class="btn btn-sm btn-success">
                        <i class="fas fa-bell"></i>
                    </button>
                </div>
            </div>
        </nav>
        
        <!-- Stats Cards -->
        <div class="row">
            <div class="col-md-3 mb-4">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="mb-2">0</h3>
                    <h6 class="text-muted">Total Siswa</h6>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h3 class="mb-2">0</h3>
                    <h6 class="text-muted">Pelanggaran Hari Ini</h6>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="mb-2">0</h3>
                    <h6 class="text-muted">Total Point</h6>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3 class="mb-2">0</h3>
                    <h6 class="text-muted">Surat Panggilan</h6>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>?page=siswa" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-user-plus fa-2x mb-2"></i><br>
                                    Tambah Siswa
                                </a>
                            </div>
                            <div class="col-md-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>?page=pelanggaran" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-edit fa-2x mb-2"></i><br>
                                    Input Pelanggaran
                                </a>
                            </div>
                            <div class="col-md-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>?page=laporan" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-print fa-2x mb-2"></i><br>
                                    Cetak Laporan
                                </a>
                            </div>
                            <div class="col-md-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>?page=pengaturan/whatsapp" class="btn btn-outline-success w-100 py-3">
                                    <i class="fab fa-whatsapp fa-2x mb-2"></i><br>
                                    Kirim WhatsApp
                                </a>
                            </div>
                            <div class="col-md-2 mb-3">
                                <a href="#" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-file-export fa-2x mb-2"></i><br>
                                    Export Excel
                                </a>
                            </div>
                            <div class="col-md-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>?page=pengaturan" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-cog fa-2x mb-2"></i><br>
                                    Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Petunjuk Penggunaan</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li><strong>Setup Database:</strong> Pastikan sudah membuat database 'db_point_pelanggaran' di phpMyAdmin</li>
                            <li><strong>Login:</strong> Gunakan username: <code>admin</code> password: <code>admin123</code></li>
                            <li><strong>Tambah Data:</strong> Mulai dengan menambah data siswa terlebih dahulu</li>
                            <li><strong>Input Pelanggaran:</strong> Setelah ada data siswa, bisa input pelanggaran</li>
                            <li><strong>Monitoring:</strong> Pantau point pelanggaran di dashboard</li>
                            <li><strong>Notifikasi:</strong> Sistem akan otomatis kirim WhatsApp ke orang tua</li>
                        </ol>
                        
                        <div class="alert alert-info mt-3">
                            <strong>Info:</strong> Sistem masih dalam tahap pengembangan. Fitur akan ditambahkan secara bertahap.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple greeting based on time
        const hour = new Date().getHours();
        let greeting = "Selamat Datang";
        
        if (hour < 12) greeting = "Selamat Pagi";
        else if (hour < 15) greeting = "Selamat Siang";
        else if (hour < 18) greeting = "Selamat Sore";
        else greeting = "Selamat Malam";
        
        document.querySelector('h4').innerHTML = `<i class="fas fa-tachometer-alt me-2 text-success"></i>${greeting}, ${"<?php echo $_SESSION['nama_lengkap']; ?>"}!`;
    </script>
</body>
</html>