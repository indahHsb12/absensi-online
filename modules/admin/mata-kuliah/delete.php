<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);

$mkId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($mkId == 0) {
    setFlash(FLASH_ERROR, 'Mata kuliah tidak valid');
    redirect('/modules/admin/mata-kuliah/index.php');
}

// Get data
$mkQuery = "SELECT kode_mk FROM mata_kuliah WHERE id = ?";
$stmt = mysqli_prepare($conn, $mkQuery);
mysqli_stmt_bind_param($stmt, 'i', $mkId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    setFlash(FLASH_ERROR, 'Mata kuliah tidak ditemukan');
    redirect('/modules/admin/mata-kuliah/index.php');
}

$mkData = mysqli_fetch_assoc($result);

// Delete
$deleteQuery = "DELETE FROM mata_kuliah WHERE id = ?";
$stmt = mysqli_prepare($conn, $deleteQuery);
mysqli_stmt_bind_param($stmt, 'i', $mkId);

if (mysqli_stmt_execute($stmt)) {
    $logAction = 'delete_mata_kuliah';
    $logDesc = 'Admin menghapus mata kuliah: ' . $mkData['kode_mk'];
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    $userId = getUserId();
    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'];
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
    mysqli_stmt_execute($logStmt);
    
    setFlash(FLASH_SUCCESS, 'Mata kuliah berhasil dihapus!');
} else {
    setFlash(FLASH_ERROR, 'Gagal menghapus: ' . mysqli_error($conn));
}

redirect('/modules/admin/mata-kuliah/index.php');
?>