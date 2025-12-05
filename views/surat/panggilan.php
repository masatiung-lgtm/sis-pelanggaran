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

// Get semua siswa untuk dropdown
$siswa_result = $conn->query("SELECT * FROM siswa WHERE status = 'aktif' ORDER BY nama_lengkap");

// Generate surat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id = intval($_POST['siswa_id']);
    $siswa_result_detail = $conn->query("SELECT * FROM siswa WHERE id = $siswa_id");
    $siswa_detail = $siswa_result_detail->fetch_assoc();
    
    $nomor_surat = 'SP/' . date('Y') . '/' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $data = [
        'nomor_surat' => $nomor_surat,
        'siswa_nama' => $siswa_detail['nama_lengkap'],
        'siswa_nis' => $siswa_detail['nis'],
        'kelas' => $siswa_detail['kelas'],
        'total_point' => $siswa_detail['total_point'],
        'orang_tua' => $siswa_detail['nama_ayah'],
        'hari_tanggal' => $_POST['hari_tanggal'],
        'jam' => $_POST['jam'],
        'tempat' => $_POST['tempat'],
        'agenda' => $_POST['agenda'],
        'kepala_madrasah' => $_POST['kepala_madrasah'],
        'nip_kepala' => $_POST['nip_kepala']
    ];
    
    // Untuk sementara, simpan sebagai file txt dulu
    $filename = 'Surat_Panggilan_' . $nomor_surat . '.txt';
    $filepath = ROOT_PATH . '/uploads/surat/' . $filename;
    
    // Simpan data surat ke database
    $sql = "INSERT INTO surat_panggilan (nomor_surat, siswa_id, tanggal_surat, tanggal_panggilan, 
            jam_panggilan, tempat, agenda, total_point, file_path, created_by) 
            VALUES ('$nomor_surat', $siswa_id, NOW(), '" . $_POST['hari_tanggal'] . "', 
            '" . $_POST['jam'] . "', '" . $conn->real_escape_string($_POST['tempat']) . "', 
            '" . $conn->real_escape_string($_POST['agenda']) . "', " . $siswa_detail['total_point'] . ", 
            '" . $filepath . "', " . $_SESSION['user_id'] . ")";
    
    if ($conn->query($sql)) {
        // Simpan file txt
        $content = "SURAT PEMANGGILAN ORANG TUA/WALI SISWA\n";
        $content .= "Nomor: $nomor_surat\n";
        $content .= "Kepada Yth: Orang Tua/Wali Siswa\n";
        $content .= "Di Tempat\n\n";
        $content .= "Dengan hormat,\n";
        $content .= "Sehubungan dengan pelanggaran tata tertib yang dilakukan oleh siswa berikut:\n\n";
        $content .= "Nama Siswa: " . $siswa_detail['nama_lengkap'] . "\n";
        $content .= "NIS: " . $siswa_detail['nis'] . "\n";
        $content .= "Kelas: " . $siswa_detail['kelas'] . "\n";
        $content .= "Total Point Pelanggaran: " . $siswa_detail['total_point'] . " Point\n";
        $content .= "Orang Tua/Wali: " . $siswa_detail['nama_ayah'] . "\n\n";
        $content .= "Maka kami mengharapkan kehadiran Bapak/Ibu pada:\n\n";
        $content .= "Hari/Tanggal: " . $_POST['hari_tanggal'] . "\n";
        $content .= "Pukul: " . $_POST['jam'] . " WIB\n";
        $content .= "Tempat: " . $_POST['tempat'] . "\n";
        $content .= "Agenda: " . $_POST['agenda'] . "\n\n";
        $content .= "Demikian surat panggilan ini kami sampaikan.\n";
        $content .= "Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.\n\n";
        $content .= "Kepala Madrasah,\n\n";
        $content .= $_POST['kepala_madrasah'] . "\n";
        $content .= "NIP. " . $_POST['nip_kepala'] . "\n";
        
        file_put_contents($filepath, $content);
        
        // Send WhatsApp notification if checked
        if (isset($_POST['kirim_whatsapp']) && $_POST['kirim_whatsapp'] == 'on') {
            $message = "Assalamu'alaikum Wr. Wb.\n\n";
            $message .= "Dengan hormat, kami mengundang Bapak/Ibu orang tua/wali dari:\n";
            $message .= "*" . $siswa_detail['nama_lengkap'] . "* (Kelas: " . $siswa_detail['kelas'] . ")\n\n";
            $message .= "Untuk hadir pada:\n";
            $message .= "📅 Tanggal: " . $_POST['hari_tanggal'] . "\n";
            $message .= "🕐 Waktu: " . $_POST['jam'] . "\n";
            $message .= "📍 Tempat: " . $_POST['tempat'] . "\n";
            $message .= "📋 Agenda: " . $_POST['agenda'] . "\n\n";
            $message .= "Total point pelanggaran: *" . $siswa_detail['total_point'] . "*\n\n";
            $message .= "Harap konfirmasi kehadiran.\n";
            $message .= "Terima kasih.";
            
            $_SESSION['whatsapp_message'] = $message;
            $_SESSION['whatsapp_phone'] = $siswa_detail['no_hp_ortu'];
            $_SESSION['info'] = 'Notifikasi WhatsApp siap dikirim ke: ' . $siswa_detail['no_hp_ortu'];
        }
        
        $_SESSION['success'] = 'Surat panggilan berhasil dibuat! Nomor: ' . $nomor_surat;
        
        // Redirect to download
        header('Location: ' . BASE_URL . '/download_surat.php?file=' . urlencode($filename));
        exit;
    } else {
        $_SESSION['error'] = 'Gagal membuat surat: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Surat Panggilan - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .preview-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            border: 2px dashed #ddd;
        }
        .surat-preview {
            background: white;
            padding: 30px;
            min-height: 500px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            font-family: 'Times New Roman', serif;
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
                    <h4 class="mb-0"><i class="fas fa-envelope-open-text me-2 text-primary"></i>Buat Surat Panggilan</h4>
                    <small class="text-muted">Surat panggilan orang tua siswa</small>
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
                                                    data-nohp="<?php echo $row['no_hp_ortu']; ?>"
                                                    <?php echo ($row['id'] == $siswa_id) ? 'selected' : ''; ?>>
                                                <?php echo $row['nis']; ?> - <?php echo $row['nama_lengkap']; ?> 
                                                (<?php echo $row['kelas']; ?>) - <?php echo $row['total_point']; ?> point
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div id="siswaInfo">
                                    <?php if ($siswa): ?>
                                        <div class="alert alert-info">
                                            <h6>Informasi Siswa:</h6>
                                            <p><strong>Nama:</strong> <?php echo $siswa['nama_lengkap']; ?></p>
                                            <p><strong>NIS:</strong> <?php echo $siswa['nis']; ?></p>
                                            <p><strong>Kelas:</strong> <?php echo $siswa['kelas']; ?></p>
                                            <p><strong>Total Point:</strong> <?php echo $siswa['total_point']; ?></p>
                                            <p><strong>Orang Tua:</strong> <?php echo $siswa['nama_ayah']; ?></p>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            Silahkan pilih siswa terlebih dahulu
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Detail Panggilan</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Hari/Tanggal <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="hari_tanggal" 
                                                   value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Jam <span class="text-danger">*</span></label>
                                            <input type="time" class="form-control" name="jam" value="09:00" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Tempat <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="tempat" 
                                           value="Ruang Guru BK Madrasah Aliyah Negeri" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Agenda <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="agenda" rows="3" required>Pembinaan dan konsultasi mengenai pelanggaran tata tertib yang dilakukan oleh siswa, serta koordinasi penanganan bersama orang tua/wali.</textarea>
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
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="kirim_whatsapp" id="kirimWhatsApp" checked>
                                    <label class="form-check-label" for="kirimWhatsApp">
                                        <i class="fab fa-whatsapp text-success me-2"></i>Kirim notifikasi WhatsApp ke orang tua
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Preview -->
                <div class="preview-section">
                    <h5 class="mb-3">Preview Surat</h5>
                    <div class="surat-preview" id="suratPreview">
                        <h4 style="text-align: center; color: #2c7a5a;">SURAT PEMANGGILAN ORANG TUA/WALI SISWA</h4>
                        <p>Dengan hormat,</p>
                        <p>Sehubungan dengan pelanggaran tata tertib yang dilakukan oleh siswa berikut:</p>
                        <p><strong>Nama Siswa:</strong> <span id="previewNama"><?php echo $siswa ? $siswa['nama_lengkap'] : '[Nama Siswa]'; ?></span></p>
                        <p><strong>Kelas:</strong> <span id="previewKelas"><?php echo $siswa ? $siswa['kelas'] : '[Kelas]'; ?></span></p>
                        <p><strong>Total Point:</strong> <span id="previewPoint"><?php echo $siswa ? $siswa['total_point'] : '[Point]'; ?></span> point</p>
                        <p>Maka kami mengharapkan kehadiran Bapak/Ibu pada:</p>
                        <p><strong>Hari/Tanggal:</strong> <?php echo date('d/m/Y', strtotime('+3 days')); ?></p>
                        <p><strong>Pukul:</strong> 09:00 WIB</p>
                        <p><strong>Tempat:</strong> Ruang Guru BK Madrasah Aliyah Negeri</p>
                        <p>Demikian surat panggilan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>
                    </div>
                </div>
                
                <!-- Submit -->
                <div class="mt-4 text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-print me-2"></i>Buat dan Cetak Surat
                    </button>
                    <button type="button" class="btn btn-success btn-lg" onclick="sendWhatsAppTest()">
                        <i class="fab fa-whatsapp me-2"></i>Test WhatsApp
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
                const nohp = selectedOption.getAttribute('data-nohp');
                
                // Update info box
                document.getElementById('siswaInfo').innerHTML = `
                    <div class="alert alert-info">
                        <h6>Informasi Siswa:</h6>
                        <p><strong>Nama:</strong> ${nama}</p>
                        <p><strong>NIS:</strong> ${nis}</p>
                        <p><strong>Kelas:</strong> ${kelas}</p>
                        <p><strong>Total Point:</strong> ${point}</p>
                        <p><strong>Orang Tua:</strong> ${ortu}</p>
                        ${nohp ? `<p><strong>No. HP:</strong> ${nohp}</p>` : ''}
                    </div>
                `;
                
                // Update preview
                document.getElementById('previewNama').textContent = nama;
                document.getElementById('previewKelas').textContent = kelas;
                document.getElementById('previewPoint').textContent = point;
            } else {
                document.getElementById('siswaInfo').innerHTML = `
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Silahkan pilih siswa terlebih dahulu
                    </div>
                `;
            }
        }
        
        function sendWhatsAppTest() {
            const select = document.getElementById('selectSiswa');
            const selectedOption = select.options[select.selectedIndex];
            
            if (!selectedOption.value) {
                alert('Silahkan pilih siswa terlebih dahulu');
                return;
            }
            
            const nama = selectedOption.getAttribute('data-nama');
            const kelas = selectedOption.getAttribute('data-kelas');
            const point = selectedOption.getAttribute('data-point');
            const nohp = selectedOption.getAttribute('data-nohp');
            
            if (!nohp) {
                alert('Siswa ini tidak memiliki nomor WhatsApp orang tua');
                return;
            }
            
            const message = `Assalamu'alaikum Wr. Wb.

Dengan hormat, kami mengundang Bapak/Ibu orang tua/wali dari:
*${nama}* (Kelas: ${kelas})

Untuk hadir pada:
📅 Tanggal: <?php echo date('d/m/Y', strtotime('+3 days')); ?>
🕐 Waktu: 09:00
📍 Tempat: Ruang Guru BK Madrasah Aliyah Negeri
📋 Agenda: Pembinaan dan konsultasi mengenai pelanggaran tata tertib

Total point pelanggaran: *${point}*

Harap konfirmasi kehadiran.
Terima kasih.`;
            
            window.open(`https://wa.me/${nohp}?text=${encodeURIComponent(message)}`, '_blank');
        }
        
        // Auto update preview when form changes
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('change', function() {
                if (this.name === 'hari_tanggal') {
                    const date = new Date(this.value);
                    document.querySelector('#suratPreview p:nth-child(6)').innerHTML = 
                        `<strong>Hari/Tanggal:</strong> ${date.toLocaleDateString('id-ID')}`;
                }
                if (this.name === 'jam') {
                    document.querySelector('#suratPreview p:nth-child(7)').innerHTML = 
                        `<strong>Pukul:</strong> ${this.value} WIB`;
                }
                if (this.name === 'tempat') {
                    document.querySelector('#suratPreview p:nth-child(8)').innerHTML = 
                        `<strong>Tempat:</strong> ${this.value}`;
                }
                if (this.name === 'agenda') {
                    // Agenda tidak ditampilkan di preview sederhana
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>