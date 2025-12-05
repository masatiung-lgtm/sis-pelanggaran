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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = $conn->real_escape_string($_POST['nis']);
    $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
    $jenis_kelamin = $conn->real_escape_string($_POST['jenis_kelamin']);
    $kelas = $conn->real_escape_string($_POST['kelas']);
    $nama_ayah = $conn->real_escape_string($_POST['nama_ayah']);
    $nama_ibu = $conn->real_escape_string($_POST['nama_ibu']);
    $no_hp_ortu = $conn->real_escape_string($_POST['no_hp_ortu']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Handle file upload
    $foto = $siswa['foto'];
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'siswa_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = ROOT_PATH . '/uploads/siswa/' . $new_filename;
            
            // Create directory if not exists
            if (!is_dir(ROOT_PATH . '/uploads/siswa')) {
                mkdir(ROOT_PATH . '/uploads/siswa', 0755, true);
            }
            
            // Delete old photo if exists
            if ($foto && file_exists(ROOT_PATH . '/uploads/siswa/' . $foto)) {
                unlink(ROOT_PATH . '/uploads/siswa/' . $foto);
            }
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                $foto = $new_filename;
            }
        }
    }
    
    // Check if NIS already exists (excluding current siswa)
    $check_sql = "SELECT id FROM siswa WHERE nis = '$nis' AND id != $siswa_id";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error'] = 'NIS sudah terdaftar oleh siswa lain!';
    } else {
        $update_sql = "UPDATE siswa SET 
                      nis = '$nis',
                      nama_lengkap = '$nama_lengkap',
                      jenis_kelamin = '$jenis_kelamin',
                      kelas = '$kelas',
                      nama_ayah = '$nama_ayah',
                      nama_ibu = '$nama_ibu',
                      no_hp_ortu = '$no_hp_ortu',
                      foto = '$foto',
                      status = '$status'
                      WHERE id = $siswa_id";
        
        if ($conn->query($update_sql)) {
            $_SESSION['success'] = 'Data siswa berhasil diperbarui!';
            header('Location: ' . BASE_URL . '?page=siswa/detail&id=' . $siswa_id);
            exit;
        } else {
            $_SESSION['error'] = 'Gagal memperbarui data: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Siswa - <?php echo $siswa['nama_lengkap']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ddd;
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
                    <h4 class="mb-0"><i class="fas fa-edit me-2 text-warning"></i>Edit Data Siswa</h4>
                    <small class="text-muted">Perbarui informasi siswa</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=siswa/detail&id=<?php echo $siswa_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Form Edit Siswa</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">NIS <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="nis" 
                                                   value="<?php echo htmlspecialchars($siswa['nis']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="nama_lengkap" 
                                                   value="<?php echo htmlspecialchars($siswa['nama_lengkap']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                            <select class="form-control" name="jenis_kelamin" required>
                                                <option value="L" <?php echo $siswa['jenis_kelamin'] == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                                <option value="P" <?php echo $siswa['jenis_kelamin'] == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="kelas" 
                                                   value="<?php echo htmlspecialchars($siswa['kelas']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Ayah</label>
                                            <input type="text" class="form-control" name="nama_ayah" 
                                                   value="<?php echo htmlspecialchars($siswa['nama_ayah']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Ibu</label>
                                            <input type="text" class="form-control" name="nama_ibu" 
                                                   value="<?php echo htmlspecialchars($siswa['nama_ibu']); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">No. HP Orang Tua</label>
                                            <input type="text" class="form-control" name="no_hp_ortu" 
                                                   value="<?php echo htmlspecialchars($siswa['no_hp_ortu']); ?>"
                                                   placeholder="08xxxxxxxxxx">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-control" name="status">
                                                <option value="aktif" <?php echo $siswa['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="alumni" <?php echo $siswa['status'] == 'alumni' ? 'selected' : ''; ?>>Alumni</option>
                                                <option value="mutasi" <?php echo $siswa['status'] == 'mutasi' ? 'selected' : ''; ?>>Mutasi</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Foto Siswa</label>
                                            <input type="file" class="form-control" name="foto" 
                                                   accept="image/*" id="fotoInput">
                                            <small class="text-muted">Kosongkan jika tidak ingin mengubah foto</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Preview Foto</label>
                                            <div class="text-center">
                                                <?php if ($siswa['foto'] && file_exists(ROOT_PATH . '/uploads/siswa/' . $siswa['foto'])): ?>
                                                    <img src="<?php echo BASE_URL; ?>/uploads/siswa/<?php echo $siswa['foto']; ?>" 
                                                         class="photo-preview" id="photoPreview" alt="Foto Siswa">
                                                <?php else: ?>
                                                    <div class="photo-preview bg-secondary d-flex align-items-center justify-content-center text-white" id="photoPreview">
                                                        <i class="fas fa-user fa-3x"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                                    </button>
                                    <a href="<?php echo BASE_URL; ?>?page=siswa/detail&id=<?php echo $siswa_id; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>Batal
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-info"></i>Informasi</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h6>Total Point Pelanggaran:</h6>
                                <h2 class="text-center"><?php echo $siswa['total_point']; ?> Point</h2>
                                <div class="text-center">
                                    <?php 
                                    $point = $siswa['total_point'];
                                    $badge_class = $point >= 100 ? 'danger' : 
                                                  ($point >= 75 ? 'warning' : 
                                                  ($point >= 50 ? 'info' : 
                                                  ($point >= 25 ? 'primary' : 'success')));
                                    ?>
                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                        <?php 
                                        if ($point >= 100) echo 'PERLU TINDAKAN';
                                        elseif ($point >= 75) echo 'SKORSING';
                                        elseif ($point >= 50) echo 'PANGGIL ORTU';
                                        elseif ($point >= 25) echo 'PERHATIAN';
                                        else echo 'AMAN';
                                        ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Perhatian:</h6>
                                <ul class="mb-0">
                                    <li>Pastikan NIS unik</li>
                                    <li>Data yang sudah disimpan tidak dapat dikembalikan</li>
                                    <li>Foto maksimal 2MB</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview photo before upload
        document.getElementById('fotoInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('photoPreview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // Replace div with img
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'photo-preview';
                        img.id = 'photoPreview';
                        preview.parentNode.replaceChild(img, preview);
                    }
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>