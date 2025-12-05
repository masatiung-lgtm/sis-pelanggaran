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
    <title>Data Siswa - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .page-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .btn-action {
            padding: 5px 10px;
            margin: 0 2px;
        }
        .student-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .badge-point {
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
                    <h4 class="mb-0"><i class="fas fa-users me-2 text-success"></i>Data Siswa</h4>
                    <small class="text-muted">Manajemen data siswa</small>
                </div>
                <div>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                        <i class="fas fa-plus me-2"></i>Tambah Siswa
                    </button>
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
                                            <h6 class="text-muted">Total Siswa</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COUNT(*) as total FROM siswa");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-success">
                                            <i class="fas fa-users fa-2x"></i>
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
                                            <h6 class="text-muted">Siswa Aktif</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COUNT(*) as total FROM siswa WHERE status = 'aktif'");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-info">
                                            <i class="fas fa-user-check fa-2x"></i>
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
                                                $result = $conn->query("SELECT COALESCE(SUM(total_point), 0) as total FROM siswa");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-warning">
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
                                            <h6 class="text-muted">Siswa Bermasalah</h6>
                                            <h3 class="mb-0">
                                                <?php 
                                                $result = $conn->query("SELECT COUNT(*) as total FROM siswa WHERE total_point >= 50");
                                                echo $result->fetch_assoc()['total'];
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="text-danger">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Table -->
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Daftar Siswa</h5>
                            <div class="mt-2">
                                <div class="input-group" style="max-width: 300px;">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" id="searchInput" class="form-control" placeholder="Cari siswa...">
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="studentsTable">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Foto</th>
                                            <th>NIS</th>
                                            <th>Nama Lengkap</th>
                                            <th>Kelas</th>
                                            <th>Jenis Kelamin</th>
                                            <th>Total Point</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM siswa ORDER BY nama_lengkap ASC";
                                        $result = $conn->query($sql);
                                        $no = 1;
                                        
                                        if ($result->num_rows > 0) {
                                            while ($row = $result->fetch_assoc()) {
                                                $point_class = '';
                                                if ($row['total_point'] >= 100) {
                                                    $point_class = 'danger';
                                                } elseif ($row['total_point'] >= 75) {
                                                    $point_class = 'warning';
                                                } elseif ($row['total_point'] >= 50) {
                                                    $point_class = 'info';
                                                } elseif ($row['total_point'] >= 25) {
                                                    $point_class = 'primary';
                                                } else {
                                                    $point_class = 'success';
                                                }
                                                ?>
                                                <tr>
                                                    <td><?php echo $no++; ?></td>
                                                    <td>
                                                        <?php if ($row['foto']): ?>
                                                            <img src="<?php echo BASE_URL; ?>/uploads/siswa/<?php echo $row['foto']; ?>" 
                                                                 class="student-photo" alt="Foto">
                                                        <?php else: ?>
                                                            <div class="student-photo bg-secondary d-flex align-items-center justify-content-center text-white">
                                                                <?php echo strtoupper(substr($row['nama_lengkap'], 0, 1)); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $row['nis']; ?></td>
                                                    <td>
                                                        <strong><?php echo $row['nama_lengkap']; ?></strong><br>
                                                        <small class="text-muted">Orang Tua: <?php echo $row['nama_ayah']; ?></small>
                                                    </td>
                                                    <td><?php echo $row['kelas']; ?></td>
                                                    <td><?php echo $row['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $point_class; ?> badge-point">
                                                            <?php echo $row['total_point']; ?> point
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $row['status'] == 'aktif' ? 'success' : 'secondary'; ?>">
                                                            <?php echo ucfirst($row['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-info btn-action" title="Detail" 
                                                                    onclick="viewStudent(<?php echo $row['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-warning btn-action" title="Edit"
                                                                    onclick="editStudent(<?php echo $row['id']; ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-success btn-action" title="Input Pelanggaran"
                                                                    onclick="inputPelanggaran(<?php echo $row['id']; ?>)">
                                                                <i class="fas fa-plus-circle"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger btn-action" title="Hapus"
                                                                    onclick="deleteStudent(<?php echo $row['id']; ?>, '<?php echo $row['nama_lengkap']; ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php
                                            }
                                        } else {
                                            ?>
                                            <tr>
                                                <td colspan="9" class="text-center py-4">
                                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                                    <h5>Belum ada data siswa</h5>
                                                    <p>Silahkan tambah data siswa terlebih dahulu</p>
                                                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                                        <i class="fas fa-plus me-2"></i>Tambah Siswa
                                                    </button>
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
    
    <!-- Modal Tambah Siswa -->
    <div class="modal fade" id="addStudentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?php echo BASE_URL; ?>/process_siswa.php?action=add" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">NIS <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nis" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nama_lengkap" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                    <select class="form-control" name="jenis_kelamin" required>
                                        <option value="">Pilih</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kelas <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="kelas" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Ayah</label>
                                    <input type="text" class="form-control" name="nama_ayah">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Ibu</label>
                                    <input type="text" class="form-control" name="nama_ibu">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nomor HP Orang Tua</label>
                                    <input type="text" class="form-control" name="no_hp_ortu" placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Foto Siswa</label>
                                    <input type="file" class="form-control" name="foto" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" name="status">
                                        <option value="aktif" selected>Aktif</option>
                                        <option value="alumni">Alumni</option>
                                        <option value="mutasi">Mutasi</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Import Excel -->
    <div class="modal fade" id="importModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Siswa dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?php echo BASE_URL; ?>/process_siswa.php?action=import" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Format Excel harus memiliki kolom: NIS, Nama, Kelas, Jenis Kelamin
                        </div>
                        <div class="mb-3">
                            <label class="form-label">File Excel (.xlsx, .xls)</label>
                            <input type="file" class="form-control" name="excel_file" accept=".xlsx,.xls" required>
                        </div>
                        <div class="mb-3">
                            <a href="<?php echo BASE_URL; ?>/template_siswa.xlsx" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-download me-2"></i>Download Template
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Import Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#studentsTable').DataTable({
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
        
        // Search functionality
        $('#searchInput').on('keyup', function() {
            $('#studentsTable').DataTable().search(this.value).draw();
        });
        
        // Function to view student details
        function viewStudent(id) {
            window.location.href = '<?php echo BASE_URL; ?>?page=siswa/detail&id=' + id;
        }
        
        // Function to edit student
        function editStudent(id) {
            window.location.href = '<?php echo BASE_URL; ?>?page=siswa/edit&id=' + id;
            // window.location.href = '<?php echo BASE_URL; ?>?page=siswa/edit&id=' + id;
        }
        
        // Function to input pelanggaran
        function inputPelanggaran(id) {
            window.location.href = '<?php echo BASE_URL; ?>?page=pelanggaran/create&siswa_id=' + id;
        }
        
        // Function to delete student
        function deleteStudent(id, name) {
            if (confirm('Apakah Anda yakin ingin menghapus data siswa: ' + name + '?')) {
                window.location.href = '<?php echo BASE_URL; ?>/process_siswa.php?action=delete&id=' + id;
            }
        }
        
        // Export to Excel
        function exportToExcel() {
            window.location.href = '<?php echo BASE_URL; ?>/export_siswa.php';
        }
    </script>
</body>
</html>