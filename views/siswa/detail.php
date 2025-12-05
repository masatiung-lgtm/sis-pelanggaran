<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Get siswa ID
$siswa_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($siswa_id == 0) {
    header('Location: ' . BASE_URL . '?page=siswa');
    exit;
}

// Database connection
$conn = getDBConnection();

// Get siswa data
$sql = "SELECT * FROM siswa WHERE id = $siswa_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    $_SESSION['error'] = 'Data siswa tidak ditemukan';
    header('Location: ' . BASE_URL . '?page=siswa');
    exit;
}

$siswa = $result->fetch_assoc();

// Get pelanggaran history
$pelanggaran_sql = "SELECT ps.*, jp.nama_pelanggaran, jp.kategori 
                    FROM pelanggaran_siswa ps
                    JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
                    WHERE ps.siswa_id = $siswa_id
                    ORDER BY ps.tanggal DESC";
$pelanggaran_result = $conn->query($pelanggaran_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Siswa - <?php echo $siswa['nama_lengkap']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #2c7a5a 0%, #4a9d7c 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            object-fit: cover;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .badge-point {
            font-size: 14px;
            padding: 8px 15px;
            border-radius: 20px;
        }
        .info-card {
            border-left: 4px solid #2c7a5a;
            padding-left: 15px;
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
                    <h4 class="mb-0"><i class="fas fa-user-graduate me-2 text-success"></i>Detail Siswa</h4>
                    <small class="text-muted">Informasi lengkap siswa</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=siswa" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                    <a href="<?php echo BASE_URL; ?>?page=siswa/edit&id=<?php echo $siswa_id; ?>" class="btn btn-warning me-2">
                        <i class="fas fa-edit me-2"></i>Edit
                    </a>
                    <button class="btn btn-danger" onclick="deleteSiswa(<?php echo $siswa_id; ?>, '<?php echo $siswa['nama_lengkap']; ?>')">
                        <i class="fas fa-trash me-2"></i>Hapus
                    </button>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="row align-items-center">
                    <div class="col-md-3 text-center">
                        <?php if ($siswa['foto'] && file_exists(ROOT_PATH . '/uploads/siswa/' . $siswa['foto'])): ?>
                            <img src="<?php echo BASE_URL; ?>/uploads/siswa/<?php echo $siswa['foto']; ?>" 
                                 class="profile-photo" alt="Foto Siswa">
                        <?php else: ?>
                            <div class="profile-photo bg-white d-flex align-items-center justify-content-center">
                                <i class="fas fa-user-graduate fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-9">
                        <h1 class="mb-2"><?php echo $siswa['nama_lengkap']; ?></h1>
                        <h4 class="mb-3"><?php echo $siswa['nis']; ?> - <?php echo $siswa['kelas']; ?></h4>
                        <div class="d-flex align-items-center">
                            <?php 
                            $point = $siswa['total_point'];
                            $badge_class = '';
                            if ($point >= 100) {
                                $badge_class = 'danger';
                                $status = 'PERLU TINDAKAN';
                            } elseif ($point >= 75) {
                                $badge_class = 'warning';
                                $status = 'SKORSING';
                            } elseif ($point >= 50) {
                                $badge_class = 'info';
                                $status = 'PANGGIL ORTU';
                            } elseif ($point >= 25) {
                                $badge_class = 'primary';
                                $status = 'PERHATIAN';
                            } else {
                                $badge_class = 'success';
                                $status = 'AMAN';
                            }
                            ?>
                            <span class="badge bg-<?php echo $badge_class; ?> badge-point me-3">
                                <?php echo $point; ?> POINT - <?php echo $status; ?>
                            </span>
                            <span class="badge bg-light text-dark">
                                Status: <?php echo ucfirst($siswa['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Info Cards -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-primary"></i>Informasi Pribadi</h5>
                        </div>
                        <div class="card-body">
                            <div class="info-card">
                                <h6 class="text-muted mb-1">NIS</h6>
                                <h5><?php echo $siswa['nis']; ?></h5>
                            </div>
                            
                            <div class="info-card">
                                <h6 class="text-muted mb-1">Jenis Kelamin</h6>
                                <h5><?php echo $siswa['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></h5>
                            </div>
                            
                            <div class="info-card">
                                <h6 class="text-muted mb-1">Kelas</h6>
                                <h5><?php echo $siswa['kelas']; ?></h5>
                            </div>
                            
                            <div class="info-card">
                                <h6 class="text-muted mb-1">Tanggal Daftar</h6>
                                <h5><?php echo date('d/m/Y', strtotime($siswa['created_at'])); ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-users me-2 text-success"></i>Informasi Orang Tua</h5>
                        </div>
                        <div class="card-body">
                            <div class="info-card">
                                <h6 class="text-muted mb-1">Nama Ayah</h6>
                                <h5><?php echo $siswa['nama_ayah'] ?: '-'; ?></h5>
                            </div>
                            
                            <div class="info-card">
                                <h6 class="text-muted mb-1">Nama Ibu</h6>
                                <h5><?php echo $siswa['nama_ibu'] ?: '-'; ?></h5>
                            </div>
                            
                            <div class="info-card">
                                <h6 class="text-muted mb-1">No. HP Orang Tua</h6>
                                <h5><?php echo $siswa['no_hp_ortu'] ?: '-'; ?></h5>
                            </div>
                            
                            <?php if ($siswa['no_hp_ortu']): ?>
                            <div class="mt-3">
                                <button class="btn btn-success" onclick="sendWhatsApp('<?php echo $siswa['no_hp_ortu']; ?>', '<?php echo $siswa['nama_lengkap']; ?>')">
                                    <i class="fab fa-whatsapp me-2"></i>Kirim WhatsApp
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pelanggaran History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history me-2 text-warning"></i>Riwayat Pelanggaran</h5>
                    <small>Total: <?php echo $pelanggaran_result->num_rows; ?> pelanggaran</small>
                </div>
                <div class="card-body">
                    <?php if ($pelanggaran_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jenis Pelanggaran</th>
                                        <th>Kategori</th>
                                        <th>Point</th>
                                        <th>Catatan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($pelanggaran = $pelanggaran_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($pelanggaran['tanggal'])); ?></td>
                                            <td><?php echo $pelanggaran['nama_pelanggaran']; ?></td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $pelanggaran['kategori']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning"><?php echo $pelanggaran['point']; ?> point</span>
                                            </td>
                                            <td><?php echo $pelanggaran['catatan'] ?: '-'; ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick="viewPelanggaranDetail(<?php echo $pelanggaran['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deletePelanggaran(<?php echo $pelanggaran['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>Tidak ada riwayat pelanggaran</h5>
                            <p>Siswa ini belum pernah melakukan pelanggaran</p>
                            <a href="<?php echo BASE_URL; ?>?page=pelanggaran/create&siswa_id=<?php echo $siswa_id; ?>" class="btn btn-warning">
                                <i class="fas fa-plus me-2"></i>Tambah Pelanggaran
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <a href="<?php echo BASE_URL; ?>?page=pelanggaran/create&siswa_id=<?php echo $siswa_id; ?>" class="btn btn-warning w-100 mb-2">
                        <i class="fas fa-plus-circle me-2"></i>Tambah Pelanggaran
                    </a>
                </div>
                <div class="col-md-3">
                    <?php if ($siswa['total_point'] >= 50): ?>
                        <a href="<?php echo BASE_URL; ?>?page=surat/panggilan&siswa_id=<?php echo $siswa_id; ?>" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-envelope me-2"></i>Buat Surat Panggilan
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <a href="<?php echo BASE_URL; ?>/export_siswa_detail.php?id=<?php echo $siswa_id; ?>" class="btn btn-success w-100 mb-2">
                        <i class="fas fa-file-export me-2"></i>Export Data
                    </a>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-info w-100 mb-2" onclick="printDetail()">
                        <i class="fas fa-print me-2"></i>Cetak Detail
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteSiswa(id, nama) {
            if (confirm('Apakah Anda yakin ingin menghapus data siswa: ' + nama + '?\n\nSemua data pelanggaran yang terkait juga akan dihapus.')) {
                window.location.href = '<?php echo BASE_URL; ?>/process_siswa.php?action=delete&id=' + id;
            }
        }
        
        function sendWhatsApp(phone, nama) {
            const message = `Assalamu'alaikum Wr. Wb.

Kami informasikan bahwa Ananda *${nama}* memiliki akumulasi point pelanggaran yang perlu diperhatikan.

Dimohon kepada orang tua untuk memberikan pembinaan.

Terima kasih.`;
            
            if (confirm('Kirim WhatsApp ke orang tua?\n\n' + message)) {
                window.open(`https://wa.me/${phone}?text=${encodeURIComponent(message)}`, '_blank');
            }
        }
        
        function viewPelanggaranDetail(id) {
            window.location.href = '<?php echo BASE_URL; ?>?page=pelanggaran/detail&id=' + id;
        }
        
        function deletePelanggaran(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data pelanggaran ini?')) {
                window.location.href = '<?php echo BASE_URL; ?>/process_pelanggaran.php?action=delete&id=' + id;
            }
        }
        
        function printDetail() {
            window.print();
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>