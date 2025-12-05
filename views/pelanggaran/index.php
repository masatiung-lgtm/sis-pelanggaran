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
    <title>Data Pelanggaran - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .category-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-kedisiplinan { background: #dc3545; color: white; }
        .badge-akademik { background: #fd7e14; color: white; }
        .badge-akhlak { background: #ffc107; color: white; }
        .badge-peraturan { background: #20c997; color: white; }
        .badge-berat { background: #6f42c1; color: white; }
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
                    <h4 class="mb-0"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Data Pelanggaran</h4>
                    <small class="text-muted">Pencatatan pelanggaran siswa</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=pelanggaran/create" class="btn btn-warning">
                        <i class="fas fa-plus me-2"></i>Tambah Pelanggaran
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <div class="row">
                <div class="col-12">
                    <!-- Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted">Pelanggaran Hari Ini</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $today = date('Y-m-d');
                                                $result = $conn->query("SELECT COUNT(*) as total FROM pelanggaran_siswa WHERE tanggal = '$today'");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-warning">
                                            <i class="fas fa-calendar-day fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted">Total Pelanggaran</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COUNT(*) as total FROM pelanggaran_siswa");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-danger">
                                            <i class="fas fa-exclamation-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted">Total Point</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COALESCE(SUM(point), 0) as total FROM pelanggaran_siswa");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-success">
                                            <i class="fas fa-chart-line fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted">Rata-rata Point</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COALESCE(AVG(point), 0) as avg FROM pelanggaran_siswa");
                                                echo number_format($result->fetch_assoc()['avg'], 1);
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-info">
                                            <i class="fas fa-calculator fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" action="">
                                <input type="hidden" name="page" value="pelanggaran">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Periode Tanggal</label>
                                            <input type="date" class="form-control" name="tanggal" value="<?php echo date('Y-m-d'); ?>">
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
                                        <div class="mb-3">
                                            <label class="form-label">Kategori</label>
                                            <select class="form-control" name="kategori">
                                                <option value="">Semua Kategori</option>
                                                <?php
                                                $kategori_result = $conn->query("SELECT DISTINCT kategori FROM jenis_pelanggaran WHERE kategori IS NOT NULL");
                                                while ($kategori = $kategori_result->fetch_assoc()) {
                                                    echo '<option value="' . $kategori['kategori'] . '">' . $kategori['kategori'] . '</option>';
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
                    
                    <!-- Table -->
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Daftar Pelanggaran</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="pelanggaranTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Tanggal</th>
                                            <th>Siswa</th>
                                            <th>Kelas</th>
                                            <th>Jenis Pelanggaran</th>
                                            <th>Kategori</th>
                                            <th>Point</th>
                                            <th>Catatan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Build query with filters
                                        $sql = "SELECT p.*, s.nama_lengkap, s.kelas, jp.nama_pelanggaran, jp.kategori 
                                                FROM pelanggaran_siswa p
                                                JOIN siswa s ON p.siswa_id = s.id
                                                JOIN jenis_pelanggaran jp ON p.jenis_pelanggaran_id = jp.id
                                                WHERE 1=1";
                                        
                                        // Apply filters
                                        if (isset($_GET['tanggal']) && !empty($_GET['tanggal'])) {
                                            $sql .= " AND p.tanggal = '" . $conn->real_escape_string($_GET['tanggal']) . "'";
                                        }
                                        if (isset($_GET['kelas']) && !empty($_GET['kelas'])) {
                                            $sql .= " AND s.kelas = '" . $conn->real_escape_string($_GET['kelas']) . "'";
                                        }
                                        if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
                                            $sql .= " AND jp.kategori = '" . $conn->real_escape_string($_GET['kategori']) . "'";
                                        }
                                        
                                        $sql .= " ORDER BY p.tanggal DESC, p.id DESC";
                                        
                                        $result = $conn->query($sql);
                                        $no = 1;
                                        
                                        if ($result->num_rows > 0) {
                                            while ($row = $result->fetch_assoc()) {
                                                // Determine category badge class
                                                $category_class = 'badge-' . strtolower(str_replace(' ', '', $row['kategori'] ?? 'lainnya'));
                                                ?>
                                                <tr>
                                                    <td><?php echo $no++; ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                                    <td>
                                                        <strong><?php echo $row['nama_lengkap']; ?></strong><br>
                                                        <small class="text-muted"><?php echo $row['kelas']; ?></small>
                                                    </td>
                                                    <td><?php echo $row['kelas']; ?></td>
                                                    <td><?php echo $row['nama_pelanggaran']; ?></td>
                                                    <td>
                                                        <span class="category-badge <?php echo $category_class; ?>">
                                                            <?php echo $row['kategori']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-warning"><?php echo $row['point']; ?> point</span>
                                                    </td>
                                                    <td><?php echo $row['catatan'] ?: '-'; ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-info" title="Detail"
                                                                onclick="viewDetail(<?php echo $row['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" title="Hapus"
                                                                onclick="deletePelanggaran(<?php echo $row['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php
                                            }
                                        } else {
                                            ?>
                                            <tr>
                                                <td colspan="9" class="text-center py-4">
                                                    <i class="fas fa-exclamation-circle fa-3x text-muted mb-3"></i>
                                                    <h5>Belum ada data pelanggaran</h5>
                                                    <p>Silahkan tambah data pelanggaran terlebih dahulu</p>
                                                    <a href="<?php echo BASE_URL; ?>?page=pelanggaran/create" class="btn btn-warning">
                                                        <i class="fas fa-plus me-2"></i>Tambah Pelanggaran
                                                    </a>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#pelanggaranTable').DataTable({
                "pageLength": 10,
                "language": {
                    "search": "Cari:",
                    "lengthMenu": "Tampilkan _MENU_ data per halaman",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "paginate": {
                        "previous": "Sebelumnya",
                        "next": "Selanjutnya"
                    }
                }
            });
        });
        
        function viewDetail(id) {
            alert('Detail pelanggaran ID: ' + id + ' akan segera tersedia');
        }
        
        function deletePelanggaran(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data pelanggaran ini?')) {
                window.location.href = '<?php echo BASE_URL; ?>/process_pelanggaran.php?action=delete&id=' + id;
            }
        }
    </script>
</body>
</html>