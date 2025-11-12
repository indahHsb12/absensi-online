<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../helpers/functions.php';
require_once '../helpers/validation.php';
require_once '../helpers/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . BASE_URL);
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    // Check authentication
    if (!isLoggedIn()) {
        throw new Exception('Unauthorized - Please login first', 401);
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
            
        case 'POST':
            handlePostRequest($action);
            break;
            
        case 'PUT':
            handlePutRequest($action);
            break;
            
        default:
            throw new Exception('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    $code = $e->getCode() ?: 500;
    http_response_code($code);
    echo json_encode($response);
    exit;
}

function handleGetRequest($action) {
    global $conn, $response;
    
    $userId = getUserId();
    $userRole = getUserRole();
    
    switch ($action) {
        case 'active_sessions':
            // Get active sessions for current user
            if ($userRole === ROLE_MAHASISWA) {
                getActiveSessionsForMahasiswa($userId);
            } elseif ($userRole === ROLE_DOSEN) {
                getActiveSessionsForDosen($userId);
            } else {
                throw new Exception('Access denied for this role', 403);
            }
            break;
            
        case 'attendance_history':
            if ($userRole === ROLE_MAHASISWA) {
                getAttendanceHistoryForMahasiswa($userId);
            } else {
                throw new Exception('Access denied for this role', 403);
            }
            break;
            
        case 'session_detail':
            $sessionId = intval($_GET['session_id'] ?? 0);
            if ($sessionId > 0) {
                getSessionDetail($sessionId, $userId, $userRole);
            } else {
                throw new Exception('Session ID is required', 400);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function handlePostRequest($action) {
    global $conn, $response;
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON input', 400);
    }
    
    $userId = getUserId();
    $userRole = getUserRole();
    
    switch ($action) {
        case 'submit_attendance':
            if ($userRole === ROLE_MAHASISWA) {
                submitAttendance($data, $userId);
            } else {
                throw new Exception('Access denied for this role', 403);
            }
            break;
            
        case 'create_session':
            if ($userRole === ROLE_DOSEN) {
                createAttendanceSession($data, $userId);
            } else {
                throw new Exception('Access denied for this role', 403);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function handlePutRequest($action) {
    global $conn, $response;
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON input', 400);
    }
    
    $userId = getUserId();
    $userRole = getUserRole();
    
    switch ($action) {
        case 'close_session':
            if ($userRole === ROLE_DOSEN) {
                closeAttendanceSession($data, $userId);
            } else {
                throw new Exception('Access denied for this role', 403);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

// API Functions
function getActiveSessionsForMahasiswa($userId) {
    global $conn, $response;
    
    // Get mahasiswa ID
    $mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $mahasiswaQuery);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$mahasiswaData) {
        throw new Exception('Mahasiswa data not found', 404);
    }
    
    $mahasiswaId = $mahasiswaData['id'];
    $today = date('Y-m-d');
    
    $query = "SELECT s.*, k.nama_kelas, mk.nama_mk, mk.kode_mk,
              j.ruangan, j.jam_mulai, j.jam_selesai,
              u.nama_lengkap as nama_dosen,
              (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND mahasiswa_id = ?) as sudah_absen
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              LEFT JOIN jadwal j ON s.jadwal_id = j.id
              JOIN dosen d ON s.dosen_id = d.id
              JOIN users u ON d.user_id = u.id
              WHERE s.status_sesi = 'buka' 
              AND DATE(s.tanggal) = ?
              AND s.kelas_id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)
              ORDER BY s.jam_buka ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'isi', $mahasiswaId, $today, $mahasiswaId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $sessions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sessions[] = [
            'id' => $row['id'],
            'nama_mk' => $row['nama_mk'],
            'kode_mk' => $row['kode_mk'],
            'nama_kelas' => $row['nama_kelas'],
            'nama_dosen' => $row['nama_dosen'],
            'tanggal' => $row['tanggal'],
            'jam_buka' => substr($row['jam_buka'], 0, 5),
            'materi' => $row['materi'],
            'ruangan' => $row['ruangan'],
            'jadwal_jam_mulai' => $row['jam_mulai'] ? substr($row['jam_mulai'], 0, 5) : null,
            'jadwal_jam_selesai' => $row['jam_selesai'] ? substr($row['jam_selesai'], 0, 5) : null,
            'sudah_absen' => (bool)$row['sudah_absen']
        ];
    }
    
    $response['success'] = true;
    $response['message'] = 'Active sessions retrieved successfully';
    $response['data'] = $sessions;
    
    echo json_encode($response);
}

function getAttendanceHistoryForMahasiswa($userId) {
    global $conn, $response;
    
    // Get mahasiswa ID
    $mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $mahasiswaQuery);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$mahasiswaData) {
        throw new Exception('Mahasiswa data not found', 404);
    }
    
    $mahasiswaId = $mahasiswaData['id'];
    
    // Pagination
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Filters
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    $status = $_GET['status'] ?? null;
    
    $query = "SELECT a.*, s.tanggal, s.materi,
              k.nama_kelas, mk.nama_mk, mk.kode_mk,
              u.nama_lengkap as nama_dosen
              FROM absensi a
              JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              JOIN dosen d ON s.dosen_id = d.id
              JOIN users u ON d.user_id = u.id
              WHERE a.mahasiswa_id = ?";
    
    $countQuery = "SELECT COUNT(*) as total FROM absensi a
                   JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
                   WHERE a.mahasiswa_id = ?";
    
    $params = [$mahasiswaId];
    $types = 'i';
    $countParams = [$mahasiswaId];
    $countTypes = 'i';
    
    if ($startDate) {
        $query .= " AND s.tanggal >= ?";
        $countQuery .= " AND s.tanggal >= ?";
        $params[] = $startDate;
        $countParams[] = $startDate;
        $types .= 's';
        $countTypes .= 's';
    }
    
    if ($endDate) {
        $query .= " AND s.tanggal <= ?";
        $countQuery .= " AND s.tanggal <= ?";
        $params[] = $endDate;
        $countParams[] = $endDate;
        $types .= 's';
        $countTypes .= 's';
    }
    
    if ($status) {
        $query .= " AND a.status_absensi = ?";
        $countQuery .= " AND a.status_absensi = ?";
        $params[] = $status;
        $countParams[] = $status;
        $types .= 's';
        $countTypes .= 's';
    }
    
    $query .= " ORDER BY a.waktu_absensi DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    // Get total count
    $stmtCount = mysqli_prepare($conn, $countQuery);
    mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
    mysqli_stmt_execute($stmtCount);
    $totalResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount));
    $total = $totalResult['total'];
    
    // Get data
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $attendance = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $attendance[] = [
            'id' => $row['id'],
            'nama_mk' => $row['nama_mk'],
            'kode_mk' => $row['kode_mk'],
            'nama_kelas' => $row['nama_kelas'],
            'nama_dosen' => $row['nama_dosen'],
            'tanggal' => $row['tanggal'],
            'waktu_absensi' => $row['waktu_absensi'],
            'status_absensi' => $row['status_absensi'],
            'jarak_dari_kampus' => $row['jarak_dari_kampus'],
            'materi' => $row['materi'],
            'keterangan' => $row['keterangan']
        ];
    }
    
    $response['success'] = true;
    $response['message'] = 'Attendance history retrieved successfully';
    $response['data'] = [
        'attendance' => $attendance,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ];
    
    echo json_encode($response);
}

function submitAttendance($data, $userId) {
    global $conn, $response;
    
    // Validate required fields
    $required = ['sesi_id', 'latitude', 'longitude'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            throw new Exception("Field '$field' is required", 400);
        }
    }
    
    $sesiId = intval($data['sesi_id']);
    $latitude = floatval($data['latitude']);
    $longitude = floatval($data['longitude']);
    $keterangan = clean($data['keterangan'] ?? '');
    
    // Get mahasiswa ID
    $mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $mahasiswaQuery);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$mahasiswaData) {
        throw new Exception('Mahasiswa data not found', 404);
    }
    
    $mahasiswaId = $mahasiswaData['id'];
    
    // Validate coordinates
    if (!validateCoordinates($latitude, $longitude)) {
        throw new Exception('Invalid coordinates', 400);
    }
    
    // Get settings for location validation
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
    
    // Calculate distance
    $distance = calculateDistance($latitude, $longitude, $kampusLat, $kampusLon);
    
    if ($distance > $radiusAbsensi) {
        throw new Exception("Anda berada di luar radius absensi (" . round($distance) . "m dari kampus). Maksimal: {$radiusAbsensi}m", 400);
    }
    
    // Check if session exists and is active
    $sesiQuery = "SELECT s.*, k.nama_kelas, j.jam_mulai 
                  FROM sesi_absensi s
                  JOIN kelas k ON s.kelas_id = k.id
                  LEFT JOIN jadwal j ON s.jadwal_id = j.id
                  WHERE s.id = ? AND s.status_sesi = 'buka'";
    $stmt = mysqli_prepare($conn, $sesiQuery);
    mysqli_stmt_bind_param($stmt, 'i', $sesiId);
    mysqli_stmt_execute($stmt);
    $sesiData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$sesiData) {
        throw new Exception('Sesi absensi tidak ditemukan atau sudah ditutup', 404);
    }
    
    // Check if mahasiswa is enrolled
    $enrollQuery = "SELECT * FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
    $stmt = mysqli_prepare($conn, $enrollQuery);
    mysqli_stmt_bind_param($stmt, 'ii', $sesiData['kelas_id'], $mahasiswaId);
    mysqli_stmt_execute($stmt);
    
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
        throw new Exception('Anda tidak terdaftar di kelas ini', 403);
    }
    
    // Check if already attended
    $checkQuery = "SELECT * FROM absensi WHERE sesi_absensi_id = ? AND mahasiswa_id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, 'ii', $sesiId, $mahasiswaId);
    mysqli_stmt_execute($stmt);
    
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        throw new Exception('Anda sudah melakukan absensi untuk sesi ini', 400);
    }
    
    // Determine status
    $statusAbsensi = ABSENSI_HADIR;
    $currentTime = date('H:i:s');
    $toleransiTerlambat = intval($settings['toleransi_terlambat'] ?? 15);
    
    if ($sesiData['jam_mulai']) {
        $jamMulai = strtotime($sesiData['jam_mulai']);
        $jamSekarang = strtotime($currentTime);
        $selisihMenit = ($jamSekarang - $jamMulai) / 60;
        
        if ($selisihMenit > $toleransiTerlambat) {
            $statusAbsensi = ABSENSI_TERLAMBAT;
        }
    }
    
    // Insert attendance
    $insertQuery = "INSERT INTO absensi 
                    (sesi_absensi_id, mahasiswa_id, latitude, longitude, jarak_dari_kampus, status_absensi, keterangan) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insertQuery);
    mysqli_stmt_bind_param($stmt, 'iidddss', 
        $sesiId, 
        $mahasiswaId, 
        $latitude, 
        $longitude, 
        $distance, 
        $statusAbsensi, 
        $keterangan
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $absensiId = mysqli_insert_id($conn);
        
        // Log activity
        $logAction = 'api_absensi';
        $logDesc = 'Mahasiswa melakukan absensi via API - Status: ' . $statusAbsensi;
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'];
        
        $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?)";
        $logStmt = mysqli_prepare($conn, $logQuery);
        mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
        mysqli_stmt_execute($logStmt);
        
        $response['success'] = true;
        $response['message'] = 'Absensi berhasil dicatat';
        $response['data'] = [
            'absensi_id' => $absensiId,
            'status' => $statusAbsensi,
            'waktu' => date('Y-m-d H:i:s'),
            'jarak' => round($distance, 2)
        ];
    } else {
        throw new Exception('Gagal menyimpan absensi: ' . mysqli_error($conn), 500);
    }
    
    echo json_encode($response);
}

// Additional functions for other actions would be implemented similarly...
// For brevity, I'm showing the main structure

?>