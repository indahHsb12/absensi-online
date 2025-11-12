<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

$jadwalId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($jadwalId == 0) {
    setFlash(FLASH_ERROR, 'Jadwal tidak valid');
    redirect('/modules/admin/jadwal/index.php');
}

// Get jadwal data for logging
$jadwalQuery = "SELECT j.*, k.nama_kelas, mk.nama_mk 
               FROM jadwal j
               JOIN kelas k ON j.kelas_id = k.id
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE j.id = ?";
$stmt = mysqli_prepare($conn, $jadwalQuery);
mysqli_stmt_bind_param($stmt, 'i', $jadwalId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    setFlash(FLASH_ERROR, 'Jadwal tidak ditemukan');
    redirect('/modules/admin/jadwal/index.php');
}

$jadwalData = mysqli_fetch_assoc($result);

// Delete jadwal
$deleteQuery = "DELETE FROM jadwal WHERE id = ?";
$stmt = mysqli_prepare($conn, $deleteQuery);
mysqli_stmt_bind_param($stmt, 'i', $jadwalId);

if (mysqli_stmt_execute($stmt)) {
    // Log activity
    $logAction = 'delete_jadwal';
    $logDesc = 'Admin menghapus jadwal: ' . $jadwalData['nama_mk'] . ' - ' . $jadwalData['nama_kelas'] . ' - ' . $jadwalData['hari'];
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    $userId = getUserId();
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
    mysqli_stmt_execute($logStmt);
    
    setFlash(FLASH_SUCCESS, 'Jadwal berhasil dihapus!');
} else {
    setFlash(FLASH_ERROR, 'Gagal menghapus jadwal: ' . mysqli_error($conn));
}

redirect('/modules/admin/jadwal/index.php');
?>