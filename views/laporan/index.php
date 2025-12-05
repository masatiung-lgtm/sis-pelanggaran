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
    <title>Laporan - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <h4 class="mb-0"><i class="fas fa-chart-bar me-2 text-info"></i>Laporan & Statistik</h4>
                    <small class="text-muted">Analisis data pelanggaran siswa</small>
                </div>
                <div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-download me-2"></i>Export
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-file-excel me-2"></i>Excel</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-file-pdf me-2"></i>PDF</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-print me-2"></i>Print</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="laporan">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Periode Mulai</label>
                                    <input type="date" class="form-control" name="start_date" value="<?php echo date('Y-m-01'); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Periode Akhir</label>
                                    <input type="date" class="form-control" name="end_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Kelas</label>
                                    <select class="form-control" name="kelas">
                                        <option value="">Semua Kelas</option>
                                        <?php
                                        $kelas_result = $conn->query("SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL ORDER BY kelas");
                                        while ($kelas = $kelas_result->fetch_assoc()) {
                                            echo '<option value="' . $kelas['kelas'] . '">' . $kelas['kelas'] . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-filter me-2"></i>Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Charts -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Grafik Pelanggaran per Kelas</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartKelas" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Distribusi Kategori</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartKategori" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Top 10 Pelanggar -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Top 10 Siswa Pelanggar</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Total Point</th>
                                    <th>Jumlah Pelanggaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT s.*, COUNT(p.id) as jumlah_pelanggaran
                                        FROM siswa s
                                        LEFT JOIN pelanggaran_siswa p ON s.id = p.siswa_id
                                        WHERE s.status = 'aktif'
                                        GROUP BY s.id
                                        ORDER BY s.total_point DESC
                                        LIMIT 10";
                                
                                $result = $conn->query($sql);
                                $rank = 1;
                                
                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $status_class = '';
                                        $status_text = '';
                                        if ($row['total_point'] >= 100) {
                                            $status_class = 'danger';
                                            $status_text = 'Keluarkan';
                                        } elseif ($row['total_point'] >= 75) {
                                            $status_class = 'warning';
                                            $status_text = 'Skorsing';
                                        } elseif ($row['total_point'] >= 50) {
                                            $status_class = 'info';
                                            $status_text = 'Panggil OT';
                                        } elseif ($row['total_point'] >= 25) {
                                            $status_class = 'primary';
                                            $status_text = 'Perhatian';
                                        } else {
                                            $status_class = 'success';
                                            $status_text = 'Aman';
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php echo $rank <= 3 ? 'danger' : 'secondary'; ?>">
                                                    <?php echo $rank++; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $row['nis']; ?></td>
                                            <td>
                                                <strong><?php echo $row['nama_lengkap']; ?></strong><br>
                                                <small class="text-muted"><?php echo $row['nama_ayah']; ?></small>
                                            </td>
                                            <td><?php echo $row['kelas']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $row['total_point']; ?> point
                                                </span>
                                            </td>
                                            <td><?php echo $row['jumlah_pelanggaran']; ?> kali</td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                            <p>Belum ada data pelanggaran</p>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Monthly Statistics -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Statistik Bulanan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php
                        // Get monthly statistics
                        $sql = "SELECT 
                                MONTH(tanggal) as bulan,
                                COUNT(*) as total_pelanggaran,
                                SUM(point) as total_point
                                FROM pelanggaran_siswa 
                                WHERE YEAR(tanggal) = YEAR(CURDATE())
                                GROUP BY MONTH(tanggal)
                                ORDER BY bulan";
                        
                        $result = $conn->query($sql);
                        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        
                        while ($row = $result->fetch_assoc()) {
                            $month_name = $months[$row['bulan'] - 1] ?? 'Bln ' . $row['bulan'];
                            ?>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted"><?php echo $month_name; ?></h6>
                                        <h4 class="mb-2"><?php echo $row['total_pelanggaran']; ?></h4>
                                        <small class="text-muted">Pelanggaran</small>
                                        <div class="mt-2">
                                            <span class="badge bg-info"><?php echo $row['total_point']; ?> point</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart Data
        const kelasData = {
            labels: ['X IPA 1', 'X IPA 2', 'XI IPA 1', 'XII IPA 1', 'XII IPA 2'],
            datasets: [{
                label: 'Jumlah Pelanggaran',
                data: [12, 19, 8, 15, 7],
                backgroundColor: '#2c7a5a',
                borderColor: '#1a5d3e',
                borderWidth: 1
            }]
        };
        
        const kategoriData = {
            labels: ['Kedisiplinan', 'Akademik', 'Akhlak', 'Peraturan', 'Berat'],
            datasets: [{
                data: [30, 25, 20, 15, 10],
                backgroundColor: [
                    '#dc3545',
                    '#fd7e14',
                    '#ffc107',
                    '#20c997',
                    '#6f42c1'
                ]
            }]
        };
        
        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Kelas Chart
            const ctxKelas = document.getElementById('chartKelas').getContext('2d');
            new Chart(ctxKelas, {
                type: 'bar',
                data: kelasData,
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            
            // Kategori Chart
            const ctxKategori = document.getElementById('chartKategori').getContext('2d');
            new Chart(ctxKategori, {
                type: 'doughnut',
                data: kategoriData,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>