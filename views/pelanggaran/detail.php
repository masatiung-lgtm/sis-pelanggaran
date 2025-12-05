<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Get pelanggaran ID
$pelanggaran_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($pelanggaran_id == 0) {
    header('Location: ' . BASE_URL . '?page=pelanggaran');
    exit;
}

// Database connection
$conn = getDBConnection();

// Get pelanggaran data with joins
$sql = "SELECT ps.*, 
               s.nis, s.nama_lengkap as nama_siswa, s.kelas, s.nama_ayah, s.no_hp_ortu,
               jp.nama_pelanggaran, jp.kategori,
               u.nama_lengkap as nama_guru
        FROM pelanggaran_siswa ps
        JOIN siswa s ON ps.siswa_id = s.id
        JOIN jenis_pelanggaran jp ON ps.jenis_pelanggaran_id = jp.id
        LEFT JOIN users u ON ps.guru_id = u.id
        WHERE ps.id = $pelanggaran_id";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    $_SESSION['error'] = 'Data pelanggaran tidak ditemukan';
    header('Location: ' . BASE_URL . '?page=pelanggaran');
    exit;
}

$pelanggaran = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pelanggaran - <?php echo $pelanggaran['nama_siswa']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .detail-card {
            border-left: 4px solid #2c7a5a;
            padding-left: 15px;
            margin-bottom: 15px;
        }
        .bukti-foto {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
                    <h4 class="mb-0"><i class="fas fa-exclamation-circle me-2 text-warning"></i>Detail Pelanggaran</h4>
                    <small class="text-muted">Informasi lengkap pelanggaran</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=pelanggaran" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                    <button class="btn btn-danger" onclick="deletePelanggaran(<?php echo $pelanggaran_id; ?>)">
                        <i class="fas fa-trash me-2"></i>Hapus
                    </button>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <div class="row">
                <div class="col-md-8">
                    <!-- Pelanggaran Details -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Detail Pelanggaran</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Tanggal Pelanggaran</h6>
                                        <h5><?php echo date('d/m/Y', strtotime($pelanggaran['tanggal'])); ?></h5>
                                    </div>
                                    
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Jenis Pelanggaran</h6>
                                        <h5><?php echo $pelanggaran['nama_pelanggaran']; ?></h5>
                                    </div>
                                    
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Kategori</h6>
                                        <h5>
                                            <span class="badge bg-info"><?php echo $pelanggaran['kategori']; ?></span>
                                        </h5>
                                    </div>
                                    
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Point</h6>
                                        <h5>
                                            <span class="badge bg-warning"><?php echo $pelanggaran['point']; ?> point</span>
                                        </h5>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Dilaporkan Oleh</h6>
                                        <h5><?php echo $pelanggaran['nama_guru'] ?: 'System'; ?></h5>
                                    </div>
                                    
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Waktu Input</h6>
                                        <h5><?php echo date('d/m/Y H:i', strtotime($pelanggaran['created_at'])); ?></h5>
                                    </div>
                                    
                                    <div class="detail-card">
                                        <h6 class="text-muted mb-1">Status</h6>
                                        <h5>
                                            <span class="badge bg-success">Tercatat</span>
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Catatan -->
                            <div class="mt-4">
                                <h6 class="text-muted mb-2">Catatan:</h6>
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <?php echo $pelanggaran['catatan'] ? nl2br(htmlspecialchars($pelanggaran['catatan'])) : '<em>Tidak ada catatan</em>'; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Bukti Foto -->
                            <?php if ($pelanggaran['bukti_foto']): ?>
                            <div class="mt-4">
                                <h6 class="text-muted mb-2">Bukti Foto:</h6>
                                <?php
                                $filepath = ROOT_PATH . '/uploads/bukti/' . $pelanggaran['bukti_foto'];
                                if (file_exists($filepath)):
                                    $filetype = mime_content_type($filepath);
                                    if (strpos($filetype, 'image/') === 0):
                                ?>
                                    <img src="<?php echo BASE_URL; ?>/uploads/bukti/<?php echo $pelanggaran['bukti_foto']; ?>" 
                                         class="bukti-foto" alt="Bukti Foto">
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-file-pdf fa-2x me-2"></i>
                                        <a href="<?php echo BASE_URL; ?>/uploads/bukti/<?php echo $pelanggaran['bukti_foto']; ?>" 
                                           target="_blank" class="btn btn-primary">
                                            Download Bukti PDF
                                        </a>
                                    </div>
                                <?php endif; endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <!-- Student Info -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-user-graduate me-2 text-success"></i>Informasi Siswa</h5>
                        </div>
                        <div class="card-body">
                            <div class="detail-card">
                                <h6 class="text-muted mb-1">Nama Siswa</h6>
                                <h5><?php echo $pelanggaran['nama_siswa']; ?></h5>
                            </div>
                            
                            <div class="detail-card">
                                <h6 class="text-muted mb-1">NIS</h6>
                                <h5><?php echo $pelanggaran['nis']; ?></h5>
                            </div>
                            
                            <div class="detail-card">
                                <h6 class="text-muted mb-1">Kelas</h6>
                                <h5><?php echo $pelanggaran['kelas']; ?></h5>
                            </div>
                            
                            <div class="detail-card">
                                <h6 class="text-muted mb-1">Orang Tua/Wali</h6>
                                <h5><?php echo $pelanggaran['nama_ayah']; ?></h5>
                            </div>
                            
                            <?php if ($pelanggaran['no_hp_ortu']): ?>
                            <div class="mt-3">
                                <button class="btn btn-success w-100" onclick="sendWhatsApp('<?php echo $pelanggaran['no_hp_ortu']; ?>', '<?php echo $pelanggaran['nama_siswa']; ?>', '<?php echo $pelanggaran['nama_pelanggaran']; ?>', <?php echo $pelanggaran['point']; ?>)">
                                    <i class="fab fa-whatsapp me-2"></i>Kirim Notifikasi WhatsApp
                                </button>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <a href="<?php echo BASE_URL; ?>?page=siswa/detail&id=<?php echo $pelanggaran['siswa_id']; ?>" class="btn btn-primary w-100">
                                    <i class="fas fa-user me-2"></i>Lihat Profil Siswa
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="<?php echo BASE_URL; ?>?page=pelanggaran/create&siswa_id=<?php echo $pelanggaran['siswa_id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-plus-circle me-2"></i>Tambah Pelanggaran Lain
                                </a>
                                
                                <?php 
                                // Check if student needs surat panggilan
                                $point_sql = "SELECT total_point FROM siswa WHERE id = " . $pelanggaran['siswa_id'];
                                $point_result = $conn->query($point_sql);
                                $total_point = 0;
                                if ($point_result->num_rows > 0) {
                                    $row = $point_result->fetch_assoc();
                                    $total_point = $row['total_point'];
                                }
                                
                                if ($total_point >= 50):
                                ?>
                                <a href="<?php echo BASE_URL; ?>?page=surat/panggilan&siswa_id=<?php echo $pelanggaran['siswa_id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-envelope me-2"></i>Buat Surat Panggilan
                                </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-info" onclick="printDetail()">
                                    <i class="fas fa-print me-2"></i>Cetak Detail
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deletePelanggaran(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data pelanggaran ini?')) {
                window.location.href = '<?php echo BASE_URL; ?>/process_pelanggaran.php?action=delete&id=' + id;
            }
        }
        
        function sendWhatsApp(phone, nama, pelanggaran, point) {
            const message = `Assalamu'alaikum Wr. Wb.

Kami informasikan bahwa Ananda *${nama}*
telah melakukan pelanggaran: 
*${pelanggaran}*

Point: *${point}*

Dimohon kepada orang tua untuk memberikan pembinaan.

Terima kasih.`;
            
            if (confirm('Kirim notifikasi WhatsApp ke orang tua?\n\n' + message)) {
                window.open(`https://wa.me/${phone}?text=${encodeURIComponent(message)}`, '_blank');
            }
        }
        
        function printDetail() {
            window.print();
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>