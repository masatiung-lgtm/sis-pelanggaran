<?php
// get_siswa_info.php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$id = $_GET['id'] ?? 0;
if ($id == 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "db_point_pelanggaran");
$sql = "SELECT * FROM siswa WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $siswa = $result->fetch_assoc();
    echo json_encode(['success' => true, 'data' => $siswa]);
} else {
    echo json_encode(['success' => false, 'error' => 'Student not found']);
}

$conn->close();
?>