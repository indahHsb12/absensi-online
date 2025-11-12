<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);

$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($userId == 0) {
    setFlash(FLASH_ERROR, 'User tidak valid');
    redirect('/modules/admin/users/index.php');
}

// Prevent self-deletion
if ($userId == getUserId()) {
    setFlash(FLASH_ERROR, 'Anda tidak dapat menghapus akun sendiri');
    redirect('/modules/admin/users/index.php');
}

// Get user data
$userQuery = "SELECT username FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    setFlash(FLASH_ERROR, 'User tidak ditemukan');
    redirect('/modules/admin/users/index.php');
}

$userData = mysqli_fetch_assoc($result);

// Delete user (CASCADE will delete related data)
$deleteQuery = "DELETE FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $deleteQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);

if (mysqli_stmt_execute($stmt)) {
    // Log
    $logAction = 'delete_user';
    $logDesc = 'Admin menghapus user: ' . $userData['username'];
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    $currentUserId = getUserId();
    mysqli_stmt_bind_param($logStmt, 'issss', $currentUserId, $logAction, $logDesc, $ipAddress, $userAgent);
    mysqli_stmt_execute($logStmt);
    
    setFlash(FLASH_SUCCESS, 'User berhasil dihapus!');
} else {
    setFlash(FLASH_ERROR, 'Gagal menghapus user: ' . mysqli_error($conn));
}

redirect('/modules/admin/users/index.php');
?>