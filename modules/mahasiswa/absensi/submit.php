<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

// Set header JSON
header('Content-Type: application/json');

// Require mahasiswa role
if (!isLoggedIn() || !isMahasiswa()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validate input
if (!isset($data['sesi_id']) || !isset($data['mahasiswa_id']) || 
    !isset($data['latitude']) || !isset($data['longitude']) || !isset($data['jarak'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Data tidak lengkap'
    ]);
    exit;
}

$sesiId = intval($data['sesi_id']);
$mahasiswaId = intval($data['mahasiswa_id']);
$latitude = floatval($data['latitude']);
$longitude = floatval($data['longitude']);
$jarak = floatval($data['jarak']);
$keterangan = isset($data['keterangan']) ? clean($data['keterangan']) : null;

// Verify mahasiswa ID matches session
$userId = getUserId();
$mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$mahasiswaData = mysqli_fetch_assoc($result);

if (!$mahasiswaData || $mahasiswaData['id'] != $mahasiswaId) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid mahasiswa ID'
    ]);
    exit;
}

// Validate coordinates
if (!validateCoordinates($latitude, $longitude)) {
    echo json_encode([
        'success' => false,
        'message' => 'Koordinat lokasi tidak valid'
    ]);
    exit;
}

// Get settings
$settingsQuery = "SELECT setting_key, setting_value FROM settings 
                  WHERE setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi', 'toleransi_terlambat')";
$settingsResult = mysqli_query($conn, $settingsQuery);
$settings = [];
while ($row = mysqli_fetch_assoc($settingsResult)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$kampusLat = floatval($settings['kampus_latitude'] ?? '-6.200000');
$kampusLon = floatval($settings['kampus_longitude'] ?? '106.816666');
$radiusAbsensi = floatval($settings['radius_absensi'] ?? 100);
$toleransiTerlambat = intval($settings['toleransi_terlambat'] ?? 15);

// Verify distance (server-side validation)
$calculatedDistance = calculateDistance($latitude, $longitude, $kampusLat, $kampusLon);

if ($calculatedDistance > $radiusAbsensi) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda berada di luar radius absensi (' . round($calculatedDistance) . ' meter dari kampus)'
    ]);
    exit;
}

// Check if sesi exists and is active
$sesiQuery = "SELECT s.*, k.nama_kelas, j.jam_mulai 
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              LEFT JOIN jadwal j ON s.jadwal_id = j.id
              WHERE s.id = ? AND s.status_sesi = 'buka'";
$stmt = mysqli_prepare($conn, $sesiQuery);
mysqli_stmt_bind_param($stmt, 'i', $sesiId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$sesiData = mysqli_fetch_assoc($result);

if (!$sesiData) {
    echo json_encode([
        'success' => false,
        'message' => 'Sesi absensi tidak ditemukan atau sudah ditutup'
    ]);
    exit;
}

// Check if mahasiswa is enrolled in the class
$enrollQuery = "SELECT * FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
$stmt = mysqli_prepare($conn, $enrollQuery);
mysqli_stmt_bind_param($stmt, 'ii', $sesiData['kelas_id'], $mahasiswaId);
mysqli_stmt_execute($stmt);
$enrollResult = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($enrollResult) == 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda tidak terdaftar di kelas ini'
    ]);
    exit;
}

// Check if already attended
$checkQuery = "SELECT * FROM absensi WHERE sesi_absensi_id = ? AND mahasiswa_id = ?";
$stmt = mysqli_prepare($conn, $checkQuery);
mysqli_stmt_bind_param($stmt, 'ii', $sesiId, $mahasiswaId);
mysqli_stmt_execute($stmt);
$checkResult = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($checkResult) > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda sudah melakukan absensi untuk sesi ini'
    ]);
    exit;
}

// Determine status (hadir or terlambat)
$statusAbsensi = ABSENSI_HADIR;
$currentTime = date('H:i:s');

if ($sesiData['jam_mulai']) {
    $jamMulai = strtotime($sesiData['jam_mulai']);
    $jamSekarang = strtotime($currentTime);
    $selisihMenit = ($jamSekarang - $jamMulai) / 60;
    
    if ($selisihMenit > $toleransiTerlambat) {
        $statusAbsensi = ABSENSI_TERLAMBAT;
    }
}

// Insert absensi
$insertQuery = "INSERT INTO absensi 
                (sesi_absensi_id, mahasiswa_id, latitude, longitude, jarak_dari_kampus, status_absensi, keterangan) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insertQuery);
mysqli_stmt_bind_param($stmt, 'iidddss', 
    $sesiId, 
    $mahasiswaId, 
    $latitude, 
    $longitude, 
    $calculatedDistance, 
    $statusAbsensi, 
    $keterangan
);

if (mysqli_stmt_execute($stmt)) {
    // Log activity
    $logAction = 'absensi';
    $logDesc = 'Mahasiswa melakukan absensi - Status: ' . $statusAbsensi;
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                 VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
    mysqli_stmt_execute($logStmt);
    
    echo json_encode([
        'success' => true,
        'message' => 'Absensi berhasil dicatat! Status: ' . ucfirst($statusAbsensi),
        'data' => [
            'status' => $statusAbsensi,
            'jarak' => round($calculatedDistance, 2),
            'waktu' => date('H:i:s')
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan absensi: ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>