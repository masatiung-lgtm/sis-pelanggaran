<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Access denied');
}

require_once __DIR__ . '/app/libraries/ExcelExporter.php';

$type = $_GET['type'] ?? '';
$exporter = new ExcelExporter();

switch ($type) {
    case 'siswa':
        $result = $exporter->exportSiswa();
        break;
        
    case 'pelanggaran':
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        $result = $exporter->exportPelanggaran($startDate, $endDate);
        break;
        
    case 'laporan':
        $month = $_GET['month'] ?? date('m');
        $year = $_GET['year'] ?? date('Y');
        $result = $exporter->exportLaporanBulanan($month, $year);
        break;
        
    default:
        die('Invalid export type');
}

if ($result['success'] && file_exists($result['path'])) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . $result['size']);
    
    readfile($result['path']);
    
    // Delete file after download (optional)
    unlink($result['path']);
    
    exit;
} else {
    echo 'Export failed: ' . ($result['error'] ?? 'Unknown error');
}