<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '?page=auth/login');
    exit;
}

// Database connection
$conn = getDBConnection();

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provider = $_POST['provider'] ?? 'fonnte';
    $api_key = $_POST['api_key'] ?? '';
    $api_url = $_POST['api_url'] ?? '';
    $sender_name = $_POST['sender_name'] ?? 'Madrasah Aliyah';
    $auto_send = isset($_POST['auto_send']) ? 1 : 0;
    
    // Update settings in database
    $settings = [
        ['key' => 'whatsapp_provider', 'value' => $provider, 'category' => 'whatsapp'],
        ['key' => 'whatsapp_api_key', 'value' => $api_key, 'category' => 'whatsapp'],
        ['key' => 'whatsapp_api_url', 'value' => $api_url, 'category' => 'whatsapp'],
        ['key' => 'whatsapp_sender_name', 'value' => $sender_name, 'category' => 'whatsapp'],
        ['key' => 'whatsapp_auto_send', 'value' => $auto_send, 'category' => 'whatsapp']
    ];
    
    foreach ($settings as $setting) {
        $check_sql = "SELECT id FROM settings WHERE `key` = '{$setting['key']}'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $update_sql = "UPDATE settings SET value = '{$setting['value']}' WHERE `key` = '{$setting['key']}'";
            $conn->query($update_sql);
        } else {
            $insert_sql = "INSERT INTO settings (`key`, value, category) 
                          VALUES ('{$setting['key']}', '{$setting['value']}', '{$setting['category']}')";
            $conn->query($insert_sql);
        }
    }
    
    $_SESSION['success'] = 'Pengaturan WhatsApp berhasil disimpan!';
}

// Load current settings
$settings_result = $conn->query("SELECT * FROM settings WHERE category = 'whatsapp'");
$current_settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $current_settings[$row['key']] = $row['value'];
}

// Test WhatsApp
$test_result = null;
if (isset($_POST['test_whatsapp'])) {
    require_once ROOT_PATH . '/app/libraries/WhatsAppAPI.php';
    $whatsapp = new WhatsAppAPI($current_settings['whatsapp_provider'] ?? 'fonnte');
    $test_result = $whatsapp->sendMessage($_POST['test_phone'], $_POST['test_message']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan WhatsApp - Sistem Point Pelanggaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .provider-card {
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .provider-card:hover {
            border-color: #2c7a5a;
            transform: translateY(-5px);
        }
        .provider-card.active {
            border-color: #2c7a5a;
            background: rgba(44, 122, 90, 0.05);
        }
        .provider-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .test-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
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
                    <h4 class="mb-0"><i class="fab fa-whatsapp me-2 text-success"></i>Pengaturan WhatsApp API</h4>
                    <small class="text-muted">Konfigurasi notifikasi WhatsApp otomatis</small>
                </div>
                <div>
                    <a href="<?php echo BASE_URL; ?>?page=pengaturan" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Content -->
        <div class="container-fluid mt-4">
            <form method="POST" action="">
                <!-- Provider Selection -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Pilih Provider WhatsApp</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="provider-card text-center <?php echo ($current_settings['whatsapp_provider'] ?? 'fonnte') == 'fonnte' ? 'active' : ''; ?>" 
                                     onclick="selectProvider('fonnte')">
                                    <div class="provider-icon text-success">
                                        <i class="fab fa-whatsapp"></i>
                                    </div>
                                    <h5>Fonnte</h5>
                                    <p class="text-muted small">Recommended</p>
                                    <input type="radio" name="provider" value="fonnte" 
                                           <?php echo ($current_settings['whatsapp_provider'] ?? 'fonnte') == 'fonnte' ? 'checked' : ''; ?> 
                                           style="display: none;" id="provider_fonnte">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="provider-card text-center <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'woowa' ? 'active' : ''; ?>" 
                                     onclick="selectProvider('woowa')">
                                    <div class="provider-icon text-success">
                                        <i class="fas fa-comment"></i>
                                    </div>
                                    <h5>Woowa</h5>
                                    <p class="text-muted small">Alternative</p>
                                    <input type="radio" name="provider" value="woowa" 
                                           <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'woowa' ? 'checked' : ''; ?> 
                                           style="display: none;" id="provider_woowa">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="provider-card text-center <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'whatsapp_cloud' ? 'active' : ''; ?>" 
                                     onclick="selectProvider('whatsapp_cloud')">
                                    <div class="provider-icon text-success">
                                        <i class="fab fa-facebook"></i>
                                    </div>
                                    <h5>WhatsApp Cloud</h5>
                                    <p class="text-muted small">Official API</p>
                                    <input type="radio" name="provider" value="whatsapp_cloud" 
                                           <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'whatsapp_cloud' ? 'checked' : ''; ?> 
                                           style="display: none;" id="provider_whatsapp_cloud">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="provider-card text-center <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'zenziva' ? 'active' : ''; ?>" 
                                     onclick="selectProvider('zenziva')">
                                    <div class="provider-icon text-success">
                                        <i class="fas fa-sms"></i>
                                    </div>
                                    <h5>Zenziva</h5>
                                    <p class="text-muted small">Local Provider</p>
                                    <input type="radio" name="provider" value="zenziva" 
                                           <?php echo ($current_settings['whatsapp_provider'] ?? '') == 'zenziva' ? 'checked' : ''; ?> 
                                           style="display: none;" id="provider_zenziva">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- API Configuration -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Konfigurasi API</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">API Key / Token</label>
                                    <input type="password" class="form-control" name="api_key" 
                                           value="<?php echo htmlspecialchars($current_settings['whatsapp_api_key'] ?? ''); ?>" 
                                           placeholder="Masukkan API Key">
                                    <small class="text-muted">Dapatkan dari provider yang dipilih</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">API URL (Opsional)</label>
                                    <input type="text" class="form-control" name="api_url" 
                                           value="<?php echo htmlspecialchars($current_settings['whatsapp_api_url'] ?? ''); ?>" 
                                           placeholder="URL endpoint API">
                                    <small class="text-muted">Kosongkan untuk menggunakan URL default</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nama Pengirim</label>
                                    <input type="text" class="form-control" name="sender_name" 
                                           value="<?php echo htmlspecialchars($current_settings['whatsapp_sender_name'] ?? 'Madrasah Aliyah'); ?>" 
                                           placeholder="Nama sekolah/pengirim">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" name="auto_send" 
                                               id="auto_send" <?php echo ($current_settings['whatsapp_auto_send'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="auto_send">
                                            Kirim otomatis saat input pelanggaran
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Panduan Mendapatkan API Key:</h6>
                            <ol class="mb-0">
                                <li><strong>Fonnte:</strong> Daftar di <a href="https://fonnte.com" target="_blank">fonnte.com</a>, verifikasi nomor, dapatkan API Key</li>
                                <li><strong>Woowa:</strong> Daftar di <a href="https://woowa.id" target="_blank">woowa.id</a>, setup device, dapatkan Device ID</li>
                                <li><strong>WhatsApp Cloud:</strong> Buat Meta Developer Account, buat app, dapatkan Access Token</li>
                                <li><strong>Zenziva:</strong> Daftar di <a href="https://zenziva.co.id" target="_blank">zenziva.co.id</a>, aktifkan WhatsApp, dapatkan userkey & passkey</li>
                            </ol>
                        </div>
                    </div>
                </div>
                
                <!-- Template Messages -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Template Pesan</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Template Pelanggaran</label>
                            <textarea class="form-control" rows="6" readonly>
Assalamu'alaikum Wr. Wb.

Kami informasikan bahwa Ananda *{nama_siswa}* kelas *{kelas}*
telah melakukan pelanggaran: 
*{jenis_pelanggaran}*

Point: *{point}*
Total point saat ini: *{total_point}*

Dimohon kepada orang tua untuk memberikan pembinaan.

Terima kasih.</textarea>
                            <small class="text-muted">Template ini akan digunakan untuk notifikasi pelanggaran</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Variabel yang tersedia:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-primary">nama_siswa</span>
                                <span class="badge bg-primary">kelas</span>
                                <span class="badge bg-primary">jenis_pelanggaran</span>
                                <span class="badge bg-primary">point</span>
                                <span class="badge bg-primary">total_point</span>
                                <span class="badge bg-primary">tanggal</span>
                                <span class="badge bg-primary">waktu</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Test Section -->
                <div class="test-section">
                    <h5 class="mb-4"><i class="fas fa-vial me-2"></i>Test Pengiriman WhatsApp</h5>
                    
                    <?php if ($test_result): ?>
                        <div class="alert alert-<?php echo $test_result['success'] ? 'success' : 'danger'; ?>">
                            <h6>Hasil Test:</h6>
                            <p><?php echo $test_result['success'] ? '✅ Pesan berhasil dikirim!' : '❌ Gagal mengirim: ' . $test_result['error']; ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Nomor WhatsApp Test</label>
                                <input type="text" class="form-control" name="test_phone" 
                                       placeholder="08xxxxxxxxxx" value="<?php echo $_POST['test_phone'] ?? ''; ?>">
                                <small class="text-muted">Nomor harus terdaftar di WhatsApp</small>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Pesan Test</label>
                                <textarea class="form-control" name="test_message" rows="3" placeholder="Pesan test..."><?php echo $_POST['test_message'] ?? 'Test pengiriman WhatsApp dari Sistem Point Pelanggaran'; ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-3">
                        <button type="submit" name="test_whatsapp" class="btn btn-success">
                            <i class="fas fa-paper-plane me-2"></i>Test Kirim WhatsApp
                        </button>
                        <button type="submit" name="save_settings" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Log History -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Riwayat Pengiriman WhatsApp</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Nomor</th>
                                    <th>Pesan</th>
                                    <th>Status</th>
                                    <th>Message ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $log_sql = "SELECT * FROM whatsapp_logs ORDER BY created_at DESC LIMIT 10";
                                $log_result = $conn->query($log_sql);
                                
                                if ($log_result->num_rows > 0) {
                                    while ($log = $log_result->fetch_assoc()) {
                                        $status_class = $log['status'] == 'sent' ? 'success' : 'danger';
                                        ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?></td>
                                            <td><?php echo substr($log['phone'], 0, 4) . '****' . substr($log['phone'], -4); ?></td>
                                            <td>
                                                <small><?php echo substr($log['message'], 0, 50) . '...'; ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $log['status']; ?>
                                                </span>
                                            </td>
                                            <td><small><?php echo $log['message_id'] ?: '-'; ?></small></td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                            <p>Belum ada riwayat pengiriman</p>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectProvider(provider) {
            // Remove active class from all cards
            document.querySelectorAll('.provider-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // Add active class to selected card
            document.querySelector(`.provider-card[onclick*="${provider}"]`).classList.add('active');
            
            // Check the radio button
            document.getElementById(`provider_${provider}`).checked = true;
            
            // Update API URL placeholder based on provider
            const apiUrlInput = document.querySelector('input[name="api_url"]');
            const providers = {
                'fonnte': 'https://api.fonnte.com/send',
                'woowa': 'https://api.woowa.id/v1/messages',
                'whatsapp_cloud': 'https://graph.facebook.com/v17.0/{phone_number_id}/messages',
                'zenziva': 'https://console.zenziva.net/wareguler/api/sendWA/'
            };
            
            apiUrlInput.placeholder = providers[provider] || 'URL endpoint API';
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>