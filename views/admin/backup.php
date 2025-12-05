<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Only admin can access
if ($_SESSION['role'] != 'admin') {
    header('Location: ' . BASE_URL . '?page=admin/dashboard');
    exit;
}

// Load BackupManager
require_once ROOT_PATH . '/app/libraries/BackupManager.php';
$backupManager = new BackupManager();

// Handle actions
$action = $_GET['action'] ?? '';

if ($action == 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = $_POST['description'] ?? '';
    $result = $backupManager->createBackup($description);
    
    if ($result['success']) {
        $_SESSION['success'] = 'Backup berhasil dibuat!';
    } else {
        $_SESSION['error'] = 'Gagal membuat backup: ' . $result['error'];
    }
    
    header('Location: ' . BASE_URL . '?page=admin/backup');
    exit;
}

if ($action == 'restore' && isset($_GET['file'])) {
    $filename = $_GET['file'];
    $result = $backupManager->restoreBackup($filename);
    
    if ($result['success']) {
        $_SESSION['success'] = 'Database berhasil direstore!';
    } else {
        $_SESSION['error'] = 'Gagal restore database: ' . $result['error'];
    }
    
    header('Location: ' . BASE_URL . '?page=admin/backup');
    exit;
}

if ($action == 'delete' && isset($_GET['file'])) {
    $filename = $_GET['file'];
    $filepath = ROOT_PATH . '/database/backups/' . $filename;
    
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            $_SESSION['success'] = 'Backup berhasil dihapus!';
        } else {
            $_SESSION['error'] = 'Gagal menghapus backup!';
        }
    }
    
    header('Location: ' . BASE_URL . '?page=admin/backup');
    exit;
}

// Get backup list
$backups = $backupManager->getBackupList();

// Helper functions
function formatBytes($bytes, $precision = 2) {
    return BackupManager::formatBytes($bytes, $precision);
}

function extractDescription($filename) {
    $logFile = ROOT_PATH . '/database/backups/backup_log.json';
    return BackupManager::extractDescription($filename, $logFile);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Database - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .danger-zone {
            background: #f8d7da;
            border: 2px solid #dc3545;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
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
                    <h4 class="mb-0"><i class="fas fa-database me-2 text-warning"></i>Backup & Restore Database</h4>
                    <small class="text-muted">Manajemen backup database sistem</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=admin/dashboard" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Create Backup -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Buat Backup Database</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?php echo BASE_URL; ?>?page=admin/backup&action=create">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Deskripsi Backup</label>
                                    <input type="text" class="form-control" name="description" 
                                           placeholder="Contoh: Backup sebelum update sistem" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-plus-circle me-2"></i>Buat Backup Sekarang
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Informasi Backup:</h6>
                            <ul class="mb-0">
                                <li>Backup akan menyimpan semua data termasuk: siswa, pelanggaran, surat, dan pengaturan</li>
                                <li>Backup otomatis dijalankan setiap hari jam 00:00 (jika setup cron job)</li>
                                <li>Hanya menyimpan 30 backup terbaru (lama otomatis terhapus)</li>
                                <li>Ukuran backup: tergantung jumlah data</li>
                            </ul>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Backup List -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Daftar Backup Tersedia</h5>
                    <small>Total: <?php echo count($backups); ?> backup</small>
                </div>
                <div class="card-body">
                    <?php if (empty($backups)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-database fa-3x text-muted mb-3"></i>
                            <h5>Belum ada backup</h5>
                            <p>Silahkan buat backup pertama Anda</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Nama File</th>
                                        <th>Tanggal</th>
                                        <th>Ukuran</th>
                                        <th>Deskripsi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $index => $backup): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <i class="fas fa-file-archive text-warning me-2"></i>
                                                <?php echo $backup['filename']; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', $backup['modified']); ?></td>
                                            <td><?php echo formatBytes($backup['size']); ?></td>
                                            <td>
                                                <?php echo extractDescription($backup['filename']) ?: 'Auto backup'; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="<?php echo BASE_URL; ?>/download_backup.php?file=<?php echo urlencode($backup['filename']); ?>" 
                                                       class="btn btn-primary" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-warning" 
                                                            onclick="showRestoreModal('<?php echo $backup['filename']; ?>')"
                                                            title="Restore">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger" 
                                                            onclick="showDeleteModal('<?php echo $backup['filename']; ?>')"
                                                            title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Export Data -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Export Data ke CSV</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="<?php echo BASE_URL; ?>/export.php?type=siswa" class="btn btn-outline-success w-100">
                                <i class="fas fa-users me-2"></i>Data Siswa
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="<?php echo BASE_URL; ?>/export.php?type=pelanggaran" class="btn btn-outline-warning w-100">
                                <i class="fas fa-exclamation-triangle me-2"></i>Pelanggaran
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="<?php echo BASE_URL; ?>/export.php?type=laporan" class="btn btn-outline-info w-100">
                                <i class="fas fa-chart-bar me-2"></i>Laporan Bulanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Danger Zone -->
            <div class="danger-zone">
                <h5 class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Zona Berbahaya</h5>
                <p class="text-muted">Hanya gunakan fitur ini jika Anda tahu apa yang Anda lakukan!</p>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Upload Backup File</label>
                            <input type="file" class="form-control" id="uploadBackup" accept=".sql,.gz">
                            <small class="text-muted">Format: .sql atau .sql.gz</small>
                        </div>
                        <button type="button" class="btn btn-outline-danger" onclick="uploadBackup()">
                            <i class="fas fa-upload me-2"></i>Upload & Restore
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button type="button" class="btn btn-danger w-100" onclick="showClearDatabaseModal()">
                            <i class="fas fa-trash-alt me-2"></i>Hapus Semua Data
                        </button>
                        <small class="text-muted">Hapus semua data kecuali user admin</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Restore Modal -->
    <div class="modal fade" id="restoreModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Restore Database</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>PERINGATAN!</h6>
                        <p>Restore database akan <strong>menimpa semua data saat ini</strong> dengan data dari backup.</p>
                        <p class="mb-0">Pastikan Anda sudah membuat backup terbaru sebelum melakukan restore!</p>
                    </div>
                    <p>File yang akan direstore: <strong id="restoreFileName"></strong></p>
                    <p>Apakah Anda yakin ingin melanjutkan?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a href="#" id="restoreConfirmBtn" class="btn btn-danger">Ya, Restore Database</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Backup</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Anda akan menghapus backup file: <strong id="deleteFileName"></strong></p>
                    <p class="text-danger">Tindakan ini tidak dapat dibatalkan!</p>
                    <p>Apakah Anda yakin ingin menghapus backup ini?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Ya, Hapus Backup</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showRestoreModal(filename) {
            document.getElementById('restoreFileName').textContent = filename;
            document.getElementById('restoreConfirmBtn').href = 
                '<?php echo BASE_URL; ?>?page=admin/backup&action=restore&file=' + encodeURIComponent(filename);
            
            const modal = new bootstrap.Modal(document.getElementById('restoreModal'));
            modal.show();
        }
        
        function showDeleteModal(filename) {
            document.getElementById('deleteFileName').textContent = filename;
            document.getElementById('deleteConfirmBtn').href = 
                '<?php echo BASE_URL; ?>?page=admin/backup&action=delete&file=' + encodeURIComponent(filename);
            
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }
        
        function uploadBackup() {
            const fileInput = document.getElementById('uploadBackup');
            const file = fileInput.files[0];
            
            if (!file) {
                alert('Silahkan pilih file backup terlebih dahulu');
                return;
            }
            
            if (!file.name.match(/\.(sql|gz)$/i)) {
                alert('Format file harus .sql atau .sql.gz');
                return;
            }
            
            if (!confirm('Upload dan restore backup dari file: ' + file.name + '?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('backup_file', file);
            formData.append('action', 'upload_restore');
            
            fetch('<?php echo BASE_URL; ?>/process_backup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Backup berhasil diupload dan direstore!');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('Terjadi kesalahan: ' + error);
            });
        }
        
        function showClearDatabaseModal() {
            if (confirm('PERINGATAN: Anda akan menghapus SEMUA data siswa, pelanggaran, surat, dan log kecuali user admin!\n\nTekan OK untuk melanjutkan atau Cancel untuk membatalkan.')) {
                if (confirm('SANGAT BERBAHAYA! Apakah Anda BENAR-BENAR yakin?')) {
                    const password = prompt('Masukkan password admin untuk konfirmasi:');
                    if (password === 'admin123') {
                        window.location.href = '<?php echo BASE_URL; ?>?page=admin/backup&action=clear_database';
                    } else {
                        alert('Password salah!');
                    }
                }
            }
        }
    </script>
</body>
</html>