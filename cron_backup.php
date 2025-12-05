<?php
// cron_backup.php
require_once 'config/database.php';
require_once 'app/libraries/BackupManager.php';

// Only allow access via CLI or specific IP
if (php_sapi_name() !== 'cli' && $_SERVER['REMOTE_ADDR'] !== '127.0.0.1') {
    die('Access denied');
}

$backupManager = new BackupManager();
$result = $backupManager->scheduleAutoBackup();

// Log result
file_put_contents(ROOT_PATH . '/database/backups/cron_log.txt', 
    date('Y-m-d H:i:s') . ' - ' . json_encode($result) . PHP_EOL, 
    FILE_APPEND);

echo json_encode($result);