<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Database connection
$conn = getDBConnection();

// Get siswa data if provided
$siswa_id = isset($_GET['siswa_id']) ? intval($_GET['siswa_id']) : 0;
$siswa = null;
if ($siswa_id > 0) {
    $result = $conn->query("SELECT * FROM siswa WHERE id = $siswa_id");
    $siswa = $result->fetch_assoc();
}

// Get semua siswa dengan point >= 75 untuk dropdown
$siswa_result = $conn->query("SELECT * FROM siswa WHERE status = 'aktif' AND total_point >= 75 ORDER BY total_point DESC");

// Generate surat skorsing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id = intval($_POST['siswa_id']);
    $siswa_result_detail = $conn->query("SELECT * FROM siswa WHERE id = $siswa_id");
    $siswa_detail = $siswa_result_detail->fetch_assoc();
    
    $nomor_surat = 'SS/' . date('Y') . '/' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $data = [
        'nomor_surat' => $nomor_surat,
        'siswa_nama' => $siswa_detail['nama_lengkap'],
        'siswa_nis' => $siswa_detail['nis'],
        'kelas' => $siswa_detail['kelas'],
        'total_point' => $siswa_detail['total_point'],
        'orang_tua' => $siswa_detail['nama_ayah'],
        'tanggal_awal' => $_POST['tanggal_awal'],
        'tanggal_akhir' => $_POST['tanggal_akhir'],
        'alasan' => $_POST['alasan'],
        'kepala_madrasah' => $_POST['kepala_madrasah'],
        'nip_kepala' => $_POST['nip_kepala']
    ];
    
    // Simpan sebagai file txt
    $filename = 'Surat_Skorsing_' . $nomor_surat . '.txt';
    $filepath = ROOT_PATH . '/uploads/surat/' . $filename;
    
    // Simpan ke database
    $sql = "INSERT INTO surat_skorsing (nomor_surat, siswa_id, tanggal_surat, tanggal_awal, 
            tanggal_akhir, alasan, total_point, file_path, created_by) 
            VALUES ('$nomor_surat', $siswa_id, NOW(), '" . $_POST['tanggal_awal'] . "', 
            '" . $_POST['tanggal_akhir'] . "', '" . $conn->real_escape_string($_POST['alasan']) . "', 
            " . $siswa_detail['total_point'] . ", '" . $filepath . "', " . $_SESSION['user_id'] . ")";
    
    if ($conn->query($sql)) {
        // Update status siswa jika perlu
        if ($siswa_detail['total_point'] >= 100) {
            $update_sql = "UPDATE siswa SET status = 'dikeluarkan' WHERE id = $siswa_id";
            $conn->query($update_sql);
        }
        
        // Buat file surat
        $content = "SURAT SKORSING SISWA\n";
        $content .= "Nomor: $nomor_surat\n\n";
        $content .= "Yang bertanda tangan di bawah ini, Kepala Madrasah Aliyah Negeri:\n\n";
        $content .= "Dengan ini memberikan sanksi SKORSING kepada:\n\n";
        $content .= "Nama Siswa: " . $siswa_detail['nama_lengkap'] . "\n";
        $content .= "NIS: " . $siswa_detail['nis'] . "\n";
        $content .= "Kelas: " . $siswa_detail['kelas'] . "\n";
        $content .= "Orang Tua/Wali: " . $siswa_detail['nama_ayah'] . "\n\n";
        $content .= "Alasan Skorsing:\n";
        $content .= $_POST['alasan'] . "\n\n";
        $content .= "Total Point Pelanggaran: " . $siswa_detail['total_point'] . " Point\n\n";
        $content .= "Masa Skorsing:\n";
        $content .= "Tanggal Awal: " . $_POST['tanggal_awal'] . "\n";
        $content .= "Tanggal Akhir: " . $_POST['tanggal_akhir'] . "\n\n";
        $content .= "Selama masa skorsing, siswa tidak diperkenankan mengikuti kegiatan pembelajaran di madrasah.\n\n";
        $content .= "Demikian surat skorsing ini dibuat untuk dapat dilaksanakan sebagaimana mestinya.\n\n";
        $content .= "Hormat kami,\n\n\n";
        $content .= $_POST['kepala_madrasah'] . "\n";
        $content .= "Kepala Madrasah Aliyah Negeri\n";
        $content .= "NIP. " . $_POST['nip_kepala'] . "\n";
        
        file_put_contents($filepath, $content);
        
        $_SESSION['success'] = 'Surat skorsing berhasil dibuat! Nomor: ' . $nomor_surat;
        
        // Redirect to download
        header('Location: ' . BASE_URL . '/download_surat.php?file=' . urlencode($filename));
        exit;
    } else {
        $_SESSION['error'] = 'Gagal membuat surat skorsing: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Surat Skorsing - Sistem Point Pelanggaran</title>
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
                    <h4 class="mb-0"><i class="fas fa-user-slash me-2 text-warning"></i>Buat Surat Skorsing</h4>
                    <small class="text-muted">Surat skorsing untuk siswa dengan point ≥ 75</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=surat" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Pilih Siswa</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Siswa <span class="text-danger">*</span></label>
                                    <select class="form-control" name="siswa_id" id="selectSiswa" required 
                                            onchange="updateSiswaInfo()">
                                        <option value="">-- Pilih Siswa --</option>
                                        <?php while ($row = $siswa_result->fetch_assoc()): ?>
                                            <option value="<?php echo $row['id']; ?>" 
                                                    data-nama="<?php echo $row['nama_lengkap']; ?>"
                                                    data-nis="<?php echo $row['nis']; ?>"
                                                    data-kelas="<?php echo $row['kelas']; ?>"
                                                    data-point="<?php echo $row['total_point']; ?>"
                                                    data-ortu="<?php echo $row['nama_ayah']; ?>"
                                                    <?php echo ($row['id'] == $siswa_id) ? 'selected' : ''; ?>>
                                                <?php echo $row['nis']; ?> - <?php echo $row['nama_lengkap']; ?> 
                                                (<?php echo $row['kelas']; ?>) - <?php echo $row['total_point']; ?> point
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <small class="text-muted">Hanya menampilkan siswa dengan point ≥ 75</small>
                                </div>
                                
                                <div id="siswaInfo">
                                    <?php if ($siswa): ?>
                                        <div class="alert alert-warning">
                                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Informasi Siswa:</h6>
                                            <p><strong>Nama:</strong> <?php echo $siswa['nama_lengkap']; ?></p>
                                            <p><strong>NIS:</strong> <?php echo $siswa['nis']; ?></p>
                                            <p><strong>Kelas:</strong> <?php echo $siswa['kelas']; ?></p>
                                            <p><strong>Total Point:</strong> <?php echo $siswa['total_point']; ?> (Skorsing)</p>
                                            <p><strong>Orang Tua:</strong> <?php echo $siswa['nama_ayah']; ?></p>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Pilih siswa yang akan diberikan skorsing
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Detail Skorsing</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tanggal Awal Skorsing <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="tanggal_awal" 
                                                   value="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tanggal Akhir Skorsing <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="tanggal_akhir" 
                                                   value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Alasan Skorsing <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="alasan" rows="4" required>Berdasarkan peraturan madrasah, siswa dengan akumulasi point pelanggaran melebihi batas yang ditentukan wajib diberikan sanksi skorsing untuk evaluasi dan pembinaan.</textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Kepala Madrasah</label>
                                            <input type="text" class="form-control" name="kepala_madrasah" 
                                                   value="Dr. H. Ahmad Fauzi, M.Pd.">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">NIP</label>
                                            <input type="text" class="form-control" name="nip_kepala" 
                                                   value="197005152000121001">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Warning -->
                <div class="alert alert-danger mt-4">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>PERINGATAN!</h5>
                    <p class="mb-0">
                        Surat skorsing hanya boleh dibuat untuk siswa dengan point pelanggaran ≥ 75. 
                        Pastikan data sudah benar sebelum membuat surat.
                    </p>
                </div>
                
                <!-- Submit -->
                <div class="mt-4 text-center">
                    <button type="submit" class="btn btn-warning btn-lg">
                        <i class="fas fa-file-contract me-2"></i>Buat Surat Skorsing
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateSiswaInfo() {
            const select = document.getElementById('selectSiswa');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                const nama = selectedOption.getAttribute('data-nama');
                const nis = selectedOption.getAttribute('data-nis');
                const kelas = selectedOption.getAttribute('data-kelas');
                const point = selectedOption.getAttribute('data-point');
                const ortu = selectedOption.getAttribute('data-ortu');
                
                document.getElementById('siswaInfo').innerHTML = `
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Informasi Siswa:</h6>
                        <p><strong>Nama:</strong> ${nama}</p>
                                            <p><strong>NIS:</strong> ${nis}</p>
                        <p><strong>Kelas:</strong> ${kelas}</p>
                        <p><strong>Total Point:</strong> ${point} (Skorsing)</p>
                        <p><strong>Orang Tua:</strong> ${ortu}</p>
                    </div>
                `;
            } else {
                document.getElementById('siswaInfo').innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Pilih siswa yang akan diberikan skorsing
                    </div>
                `;
            }
        }
        
        // Set minimum date for tanggal akhir
        document.querySelector('input[name="tanggal_awal"]').addEventListener('change', function() {
            const tanggalAkhir = document.querySelector('input[name="tanggal_akhir"]');
            if (this.value) {
                tanggalAkhir.min = this.value;
                if (tanggalAkhir.value < this.value) {
                    const nextWeek = new Date(this.value);
                    nextWeek.setDate(nextWeek.getDate() + 7);
                    tanggalAkhir.value = nextWeek.toISOString().split('T')[0];
                }
            }
        });
    </script>
</body>
</html>