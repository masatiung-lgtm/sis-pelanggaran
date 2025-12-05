<?php
// File: views/layouts/sidebar.php
?>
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
        <a href="<?php echo BASE_URL; ?>?page=admin/dashboard" class="<?php echo ($_GET['page'] ?? '') == 'admin/dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
        </a>
        <a href="<?php echo BASE_URL; ?>?page=siswa" class="<?php echo ($_GET['page'] ?? '') == 'siswa' ? 'active' : ''; ?>">
            <i class="fas fa-users me-2"></i> Data Siswa
        </a>
        <a href="<?php echo BASE_URL; ?>?page=pelanggaran" class="<?php echo ($_GET['page'] ?? '') == 'pelanggaran' ? 'active' : ''; ?>">
            <i class="fas fa-exclamation-triangle me-2"></i> Pelanggaran
        </a>
        <a href="<?php echo BASE_URL; ?>?page=laporan" class="<?php echo ($_GET['page'] ?? '') == 'laporan' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar me-2"></i> Laporan
        </a>
        <a href="<?php echo BASE_URL; ?>?page=surat" class="<?php echo ($_GET['page'] ?? '') == 'surat' ? 'active' : ''; ?>">
            <i class="fas fa-envelope me-2"></i> Surat
        </a>
        <a href="<?php echo BASE_URL; ?>?page=pengaturan" class="<?php echo ($_GET['page'] ?? '') == 'pengaturan' ? 'active' : ''; ?>">
            <i class="fas fa-cog me-2"></i> Pengaturan
        </a>
        <a href="<?php echo BASE_URL; ?>/logout.php" class="mt-5">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
</div>

<style>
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
.sidebar-user {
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
    padding: 15px 20px;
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
</style>