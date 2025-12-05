<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Database connection
$conn = getDBConnection();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                    <h4 class="mb-0"><i class="fas fa-envelope me-2 text-primary"></i>Surat & Dokumen</h4>
                    <small class="text-muted">Manajemen surat panggilan dan skorsing</small>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="mb-4">
                                <i class="fas fa-envelope-open-text fa-4x text-primary"></i>
                            </div>
                            <h4>Surat Panggilan Orang Tua</h4>
                            <p class="text-muted">Buat surat panggilan untuk orang tua siswa yang memiliki point tinggi</p>
                            <a href="<?php echo BASE_URL; ?>?page=surat/panggilan" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-2"></i>Buat Surat
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="mb-4">
                                <i class="fas fa-user-slash fa-4x text-warning"></i>
                            </div>
                            <h4>Surat Skorsing</h4>
                            <p class="text-muted">Buat surat skorsing untuk siswa dengan point ≥ 75</p>
                            <a href="<?php echo BASE_URL; ?>?page=surat/skorsing" class="btn btn-warning w-100">
                                <i class="fas fa-plus me-2"></i>Buat Surat
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="mb-4">
                                <i class="fas fa-file-contract fa-4x text-success"></i>
                            </div>
                            <h4>Riwayat Pelanggaran</h4>
                            <p class="text-muted">Cetak riwayat pelanggaran per siswa dalam format PDF</p>
                            <a href="<?php echo BASE_URL; ?>?page=surat/riwayat" class="btn btn-success w-100">
                                <i class="fas fa-print me-2"></i>Cetak Riwayat
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Daftar Siswa yang Perlu Surat -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Siswa yang Perlu Surat Panggilan</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Total Point</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT * FROM siswa 
                                        WHERE status = 'aktif' AND total_point >= 50
                                        ORDER BY total_point DESC";
                                
                                $result = $conn->query($sql);
                                
                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $status_class = $row['total_point'] >= 100 ? 'danger' : 
                                                       ($row['total_point'] >= 75 ? 'warning' : 'info');
                                        $status_text = $row['total_point'] >= 100 ? 'Keluarkan' : 
                                                      ($row['total_point'] >= 75 ? 'Skorsing' : 'Panggil OT');
                                        ?>
                                        <tr>
                                            <td><?php echo $row['nis']; ?></td>
                                            <td>
                                                <strong><?php echo $row['nama_lengkap']; ?></strong><br>
                                                <small class="text-muted"><?php echo $row['nama_ayah']; ?> - <?php echo $row['no_hp_ortu']; ?></small>
                                            </td>
                                            <td><?php echo $row['kelas']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $row['total_point']; ?> point
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <?php if ($row['total_point'] >= 50 && $row['total_point'] < 75): ?>
                                                        <a href="<?php echo BASE_URL; ?>?page=surat/panggilan&siswa_id=<?php echo $row['id']; ?>" 
                                                           class="btn btn-sm btn-primary">
                                                            <i class="fas fa-envelope me-1"></i>Panggil
                                                        </a>
                                                    <?php elseif ($row['total_point'] >= 75): ?>
                                                        <a href="<?php echo BASE_URL; ?>?page=surat/skorsing&siswa_id=<?php echo $row['id']; ?>" 
                                                           class="btn btn-sm btn-warning">
                                                            <i class="fas fa-user-slash me-1"></i>Skorsing
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="<?php echo BASE_URL; ?>?page=surat/riwayat&siswa_id=<?php echo $row['id']; ?>" 
                                                       class="btn btn-sm btn-success">
                                                        <i class="fas fa-print me-1"></i>Cetak
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                            <h5>Tidak ada siswa yang perlu surat panggilan</h5>
                                            <p class="text-muted">Semua siswa memiliki point di bawah 50</p>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                $conn->close();
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>