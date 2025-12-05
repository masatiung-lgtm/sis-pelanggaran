<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Database connection
$conn = getDBConnection();

// Get siswa data if siswa_id is provided
$siswa_id = isset($_GET['siswa_id']) ? intval($_GET['siswa_id']) : 0;
$siswa = null;
if ($siswa_id > 0) {
    $result = $conn->query("SELECT * FROM siswa WHERE id = $siswa_id");
    $siswa = $result->fetch_assoc();
}

// Get jenis pelanggaran
$jenis_pelanggaran_result = $conn->query("SELECT * FROM jenis_pelanggaran ORDER BY kategori, nama_pelanggaran");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Pelanggaran - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .student-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #2c7a5a;
        }
        .point-display {
            font-size: 24px;
            font-weight: bold;
            color: #dc3545;
            text-align: center;
        }
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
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
                    <h4 class="mb-0"><i class="fas fa-plus-circle me-2 text-warning"></i>Input Pelanggaran</h4>
                    <small class="text-muted">Form pencatatan pelanggaran siswa</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=pelanggaran" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <form action="<?php echo BASE_URL; ?>/process_pelanggaran.php" method="POST" enctype="multipart/form-data">
                <!-- Student Info -->
                <div class="student-info">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5>Informasi Siswa</h5>
                            <?php if ($siswa): ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Nama:</strong> <?php echo $siswa['nama_lengkap']; ?></p>
                                        <p><strong>NIS:</strong> <?php echo $siswa['nis']; ?></p>
                                        <p><strong>Kelas:</strong> <?php echo $siswa['kelas']; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Total Point Saat Ini:</strong> 
                                            <span class="badge bg-<?php echo $siswa['total_point'] >= 50 ? 'danger' : ($siswa['total_point'] >= 25 ? 'warning' : 'success'); ?>">
                                                <?php echo $siswa['total_point']; ?> point
                                            </span>
                                        </p>
                                        <p><strong>Orang Tua:</strong> <?php echo $siswa['nama_ayah']; ?></p>
                                        <p><strong>No. HP:</strong> <?php echo $siswa['no_hp_ortu'] ?: '-'; ?></p>
                                    </div>
                                </div>
                                <input type="hidden" name="siswa_id" value="<?php echo $siswa['id']; ?>">
                            <?php else: ?>
                                <div class="alert alert-info">
                                    Silahkan pilih siswa terlebih dahulu
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="point-display">
                                <div id="selectedPoint">0</div>
                                <small class="text-muted">Point Pelanggaran</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Form Input -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-section">
                            <h5 class="mb-4">Detail Pelanggaran</h5>
                            
                            <?php if (!$siswa): ?>
                                <div class="mb-3">
                                    <label class="form-label">Pilih Siswa <span class="text-danger">*</span></label>
                                    <select class="form-control" name="siswa_id" id="selectSiswa" required onchange="loadStudentInfo(this.value)">
                                        <option value="">-- Pilih Siswa --</option>
                                        <?php
                                        $siswa_result = $conn->query("SELECT * FROM siswa WHERE status = 'aktif' ORDER BY nama_lengkap");
                                        while ($row = $siswa_result->fetch_assoc()) {
                                            echo '<option value="' . $row['id'] . '">' . $row['nis'] . ' - ' . $row['nama_lengkap'] . ' (' . $row['kelas'] . ')</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Jenis Pelanggaran <span class="text-danger">*</span></label>
                                <select class="form-control" name="jenis_pelanggaran_id" id="selectPelanggaran" required onchange="updatePoint()">
                                    <option value="">-- Pilih Jenis Pelanggaran --</option>
                                    <?php
                                    $current_kategori = '';
                                    while ($row = $jenis_pelanggaran_result->fetch_assoc()) {
                                        if ($current_kategori != $row['kategori']) {
                                            if ($current_kategori != '') {
                                                echo '</optgroup>';
                                            }
                                            echo '<optgroup label="' . $row['kategori'] . '">';
                                            $current_kategori = $row['kategori'];
                                        }
                                        echo '<option value="' . $row['id'] . '" data-point="' . $row['point'] . '">' . $row['nama_pelanggaran'] . ' (' . $row['point'] . ' point)</option>';
                                    }
                                    if ($current_kategori != '') {
                                        echo '</optgroup>';
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Tanggal Pelanggaran <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Catatan Tambahan</label>
                                <textarea class="form-control" name="catatan" rows="3" placeholder="Deskripsi detail pelanggaran..."></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Upload Bukti (Optional)</label>
                                <input type="file" class="form-control" name="bukti_foto" accept="image/*,.pdf">
                                <small class="text-muted">Format: JPG, PNG, PDF (max 2MB)</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="kirim_whatsapp" id="kirimWhatsApp" checked>
                                <label class="form-check-label" for="kirimWhatsApp">
                                    <i class="fab fa-whatsapp text-success me-2"></i>Kirim notifikasi ke WhatsApp orang tua
                                </label>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Sistem akan otomatis mengirim notifikasi ke orang tua siswa melalui WhatsApp
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="form-section">
                            <h5 class="mb-4">Informasi Point</h5>
                            
                            <div class="mb-4">
                                <h6>Kategori Point:</h6>
                                <ul class="list-group">
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>1-24 point</span>
                                        <span class="badge bg-success">Ringan</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>25-49 point</span>
                                        <span class="badge bg-primary">Sedang</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>50-74 point</span>
                                        <span class="badge bg-info">Panggil Orang Tua</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>75-99 point</span>
                                        <span class="badge bg-warning">Skorsing</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>100+ point</span>
                                        <span class="badge bg-danger">Keluarkan</span>
                                    </li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Total Point Siswa:</h6>
                                <div class="text-center">
                                    <h2 id="totalPointSiswa"><?php echo $siswa ? $siswa['total_point'] : '0'; ?></h2>
                                    <small class="text-muted">Akumulasi point saat ini</small>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Total Setelah Ditambah:</h6>
                                <div class="text-center">
                                    <h2 id="totalAfter"><?php echo $siswa ? $siswa['total_point'] : '0'; ?></h2>
                                    <small class="text-muted">Prediksi total point</small>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100 py-3">
                                <i class="fas fa-save me-2"></i>Simpan Pelanggaran
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        function updatePoint() {
            var select = document.getElementById('selectPelanggaran');
            var selectedOption = select.options[select.selectedIndex];
            var point = selectedOption.getAttribute('data-point') || 0;
            
            document.getElementById('selectedPoint').textContent = point;
            
            // Update total after
            var currentTotal = parseInt(document.getElementById('totalPointSiswa').textContent) || 0;
            document.getElementById('totalAfter').textContent = currentTotal + parseInt(point);
        }
        
        function loadStudentInfo(studentId) {
            if (studentId) {
                window.location.href = '<?php echo BASE_URL; ?>?page=pelanggaran/create&siswa_id=' + studentId;
            }
        }
        
        // Auto select if siswa_id is provided in URL
        $(document).ready(function() {
            updatePoint();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>