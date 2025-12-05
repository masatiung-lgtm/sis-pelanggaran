
## 15. Backup Script (database/backup.php)

```php
<?php
// database/backup.php
namespace App\Database;

class BackupManager {
    private $db;
    private $backupDir;
    
    public function __construct() {
        $this->db = new \App\Models\Database();
        $this->backupDir = APP_ROOT . '/database/backup/';
        
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }
    
    public function createBackup() {
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $this->backupDir . $filename;
        
        // Get all tables
        $tables = [];
        $result = $this->db->query('SHOW TABLES');
        
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }
        
        $sqlScript = "";
        
        // Create SQL script
        foreach ($tables as $table) {
            // Drop table
            $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n\n";
            
            // Create table
            $createTable = $this->db->query("SHOW CREATE TABLE `$table`");
            $row = $createTable->fetch_row();
            $sqlScript .= $row[1] . ";\n\n";
            
            // Insert data
            $data = $this->db->query("SELECT * FROM `$table`");
            
            if ($data->num_rows > 0) {
                $sqlScript .= "INSERT INTO `$table` VALUES\n";
                $rows = [];
                
                while ($row = $data->fetch_assoc()) {
                    $values = array_map(function($value) {
                        return is_null($value) ? 'NULL' : "'" . addslashes($value) . "'";
                    }, array_values($row));
                    
                    $rows[] = "(" . implode(", ", $values) . ")";
                }
                
                $sqlScript .= implode(",\n", $rows) . ";\n\n";
            }
        }
        
        // Save to file
        if (file_put_contents($filepath, $sqlScript)) {
            $this->cleanOldBackups();
            return [
                'success' => true,
                'filename' => $filename,
                'size' => filesize($filepath)
            ];
        }
        
        return ['success' => false, 'error' => 'Gagal membuat backup'];
    }
    
    private function cleanOldBackups($daysToKeep = 30) {
        $files = glob($this->backupDir . 'backup_*.sql');
        $now = time();
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if ($now - filemtime($file) >= 60 * 60 * 24 * $daysToKeep) {
                    unlink($file);
                }
            }
        }
    }
    
    public function restoreBackup($filename) {
        $filepath = $this->backupDir . $filename;
        
        if (!file_exists($filepath)) {
            return ['success' => false, 'error' => 'File backup tidak ditemukan'];
        }
        
        // Read SQL file
        $sql = file_get_contents($filepath);
        $queries = explode(";\n", $sql);
        
        // Execute queries
        foreach ($queries as $query) {
            if (trim($query) != '') {
                $this->db->query($query);
            }
        }
        
        return ['success' => true, 'message' => 'Backup berhasil direstore'];
    }
    
    public function scheduleAutoBackup() {
        // Call this function via cron job
        // Example cron: 0 0 * * * php /path/to/backup.php
        
        $result = $this->createBackup();
        
        // Log hasil backup
        $logData = [
            'type' => 'backup',
            'description' => 'Auto backup database',
            'status' => $result['success'] ? 'success' : 'failed',
            'details' => json_encode($result),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('system_logs', $logData);
        
        return $result;
    }
}