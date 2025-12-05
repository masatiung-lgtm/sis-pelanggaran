<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die('Access denied');
}

$file = $_GET['file'] ?? '';
if (empty($file)) {
    die('File not specified');
}

// Security: prevent directory traversal
$file = basename($file);
$filepath = __DIR__ . '/database/backups/' . $file;

if (!file_exists($filepath)) {
    die('File not found');
}

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filepath));

readfile($filepath);
exit;