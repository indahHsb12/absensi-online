<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require dosen role
requireRole(ROLE_DOSEN);

// Get dosen ID
$userId = getUserId();
$dosenQuery = "SELECT id FROM dosen WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $dosenQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosenId = $dosenData['id'];

// Get sesi ID from URL
$sesiId = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$sesiId) {
    setFlash('error', 'Sesi ID tidak valid');
    redirect('/modules/dosen/sesi-absensi/index.php');
}

// Verify sesi belongs to this dosen and is still open
$sesiQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk 
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              WHERE s.id = ? AND s.dosen_id = ? AND s.status_sesi = 'buka'";
$stmt = mysqli_prepare($conn, $sesiQuery);
mysqli_stmt_bind_param($stmt, 'ii', $sesiId, $dosenId);
mysqli_stmt_execute($stmt);
$sesiData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$sesiData) {
    setFlash('error', 'Sesi tidak ditemukan atau sudah ditutup');
    redirect('/modules/dosen/sesi-absensi/index.php');
}

// Close sesi
$closeQuery = "UPDATE sesi_absensi SET status_sesi = 'tutup', jam_tutup = NOW() WHERE id = ?";
$stmt = mysqli_prepare($conn, $closeQuery);
mysqli_stmt_bind_param($stmt, 'i', $sesiId);

if (mysqli_stmt_execute($stmt)) {
    // Log activity
    $logAction = 'close_sesi';
    $logDesc = 'Menutup sesi absensi - ' . $sesiData['nama_mk'] . ' - ' . $sesiData['nama_kelas'];
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                 VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
    mysqli_stmt_execute($logStmt);
    mysqli_stmt_close($logStmt);
    
    setFlash('success', 'Sesi absensi berhasil ditutup');
} else {
    setFlash('error', 'Gagal menutup sesi absensi');
}

mysqli_stmt_close($stmt);
redirect('/modules/dosen/sesi-absensi/index.php');
?>