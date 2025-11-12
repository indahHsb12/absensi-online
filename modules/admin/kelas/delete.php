<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);

$kelasId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($kelasId == 0) {
    setFlash(FLASH_ERROR, 'Kelas tidak valid');
    redirect('/modules/admin/kelas/index.php');
}

// Get data
$kelasQuery = "SELECT k.nama_kelas, mk.nama_mk FROM kelas k 
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id 
               WHERE k.id = ?";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $kelasId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    setFlash(FLASH_ERROR, 'Kelas tidak ditemukan');
    redirect('/modules/admin/kelas/index.php');
}

$kelasData = mysqli_fetch_assoc($result);

// Delete
$deleteQuery = "DELETE FROM kelas WHERE id = ?";
$stmt = mysqli_prepare($conn, $deleteQuery);
mysqli_stmt_bind_param($stmt, 'i', $kelasId);

if (mysqli_stmt_execute($stmt)) {
    $logAction = 'delete_kelas';
    $logDesc = 'Admin menghapus kelas: ' . $kelasData['nama_mk'] . ' - ' . $kelasData['nama_kelas'];
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    $userId = getUserId();
    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'];
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
    mysqli_stmt_execute($logStmt);
    
    setFlash(FLASH_SUCCESS, 'Kelas berhasil dihapus!');
} else {
    setFlash(FLASH_ERROR, 'Gagal menghapus: ' . mysqli_error($conn));
}

redirect('/modules/admin/kelas/index.php');
?>