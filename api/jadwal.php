<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../helpers/functions.php';
require_once '../helpers/validation.php';
require_once '../helpers/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . BASE_URL);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
            if (!isAdmin()) {
                throw new Exception('Admin access required', 403);
            }
            handlePostRequest($action);
            break;
            
        case 'PUT':
            if (!isAdmin()) {
                throw new Exception('Admin access required', 403);
            }
            handlePutRequest($action);
            break;
            
        case 'DELETE':
            if (!isAdmin()) {
                throw new Exception('Admin access required', 403);
            }
            handleDeleteRequest($action);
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
        case 'list':
            getJadwalList($userId, $userRole);
            break;
            
        case 'today':
            getTodayJadwal($userId, $userRole);
            break;
            
        case 'detail':
            $jadwalId = intval($_GET['id'] ?? 0);
            if ($jadwalId > 0) {
                getJadwalDetail($jadwalId);
            } else {
                throw new Exception('Jadwal ID is required', 400);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function getJadwalList($userId, $userRole) {
    global $conn, $response;
    
    // Pagination
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Filters
    $kelasId = $_GET['kelas_id'] ?? null;
    $hari = $_GET['hari'] ?? null;
    
    $query = "SELECT j.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, mk.sks,
              u.nama_lengkap as nama_dosen
              FROM jadwal j
              JOIN kelas k ON j.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              JOIN dosen d ON k.dosen_id = d.id
              JOIN users u ON d.user_id = u.id
              WHERE 1=1";
    
    $countQuery = "SELECT COUNT(*) as total FROM jadwal j WHERE 1=1";
    
    $params = [];
    $types = '';
    $countParams = [];
    $countTypes = '';
    
    // Role-based filtering
    if ($userRole === ROLE_DOSEN) {
        $dosenQuery = "SELECT id FROM dosen WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $dosenQuery);
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if ($dosenData) {
            $query .= " AND k.dosen_id = ?";
            $countQuery .= " AND k.dosen_id = ?";
            $params[] = $dosenData['id'];
            $countParams[] = $dosenData['id'];
            $types .= 'i';
            $countTypes .= 'i';
        }
    } elseif ($userRole === ROLE_MAHASISWA) {
        $mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $mahasiswaQuery);
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if ($mahasiswaData) {
            $query .= " AND k.id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)";
            $countQuery .= " AND k.id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)";
            $params[] = $mahasiswaData['id'];
            $countParams[] = $mahasiswaData['id'];
            $types .= 'i';
            $countTypes .= 'i';
        }
    }
    
    if ($kelasId) {
        $query .= " AND j.kelas_id = ?";
        $countQuery .= " AND j.kelas_id = ?";
        $params[] = $kelasId;
        $countParams[] = $kelasId;
        $types .= 'i';
        $countTypes .= 'i';
    }
    
    if ($hari) {
        $query .= " AND j.hari = ?";
        $countQuery .= " AND j.hari = ?";
        $params[] = $hari;
        $countParams[] = $hari;
        $types .= 's';
        $countTypes .= 's';
    }
    
    $query .= " ORDER BY 
        FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'),
        j.jam_mulai ASC
        LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    // Get total count
    $stmtCount = mysqli_prepare($conn, $countQuery);
    if (!empty($countParams)) {
        mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
    }
    mysqli_stmt_execute($stmtCount);
    $totalResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount));
    $total = $totalResult['total'];
    
    // Get data
    $stmt = mysqli_prepare($conn, $query);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $jadwal = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $jadwal[] = [
            'id' => $row['id'],
            'hari' => $row['hari'],
            'jam_mulai' => substr($row['jam_mulai'], 0, 5),
            'jam_selesai' => substr($row['jam_selesai'], 0, 5),
            'ruangan' => $row['ruangan'],
            'nama_mk' => $row['nama_mk'],
            'kode_mk' => $row['kode_mk'],
            'sks' => $row['sks'],
            'nama_kelas' => $row['nama_kelas'],
            'nama_dosen' => $row['nama_dosen']
        ];
    }
    
    $response['success'] = true;
    $response['message'] = 'Jadwal list retrieved successfully';
    $response['data'] = [
        'jadwal' => $jadwal,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ];
    
    echo json_encode($response);
}

function getTodayJadwal($userId, $userRole) {
    global $conn, $response;
    
    $hariIndo = [
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
        'Sunday' => 'Minggu'
    ];
    
    $hariIni = $hariIndo[date('l')];
    
    $query = "SELECT j.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, mk.sks,
              u.nama_lengkap as nama_dosen
              FROM jadwal j
              JOIN kelas k ON j.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              JOIN dosen d ON k.dosen_id = d.id
              JOIN users u ON d.user_id = u.id
              WHERE j.hari = ?";
    
    $params = [$hariIni];
    $types = 's';
    
    // Role-based filtering
    if ($userRole === ROLE_DOSEN) {
        $dosenQuery = "SELECT id FROM dosen WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $dosenQuery);
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if ($dosenData) {
            $query .= " AND k.dosen_id = ?";
            $params[] = $dosenData['id'];
            $types .= 'i';
        }
    } elseif ($userRole === ROLE_MAHASISWA) {
        $mahasiswaQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $mahasiswaQuery);
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        
        if ($mahasiswaData) {
            $query .= " AND k.id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)";
            $params[] = $mahasiswaData['id'];
            $types .= 'i';
        }
    }
    
    $query .= " ORDER BY j.jam_mulai ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $todayJadwal = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $todayJadwal[] = [
            'id' => $row['id'],
            'jam_mulai' => substr($row['jam_mulai'], 0, 5),
            'jam_selesai' => substr($row['jam_selesai'], 0, 5),
            'ruangan' => $row['ruangan'],
            'nama_mk' => $row['nama_mk'],
            'kode_mk' => $row['kode_mk'],
            'sks' => $row['sks'],
            'nama_kelas' => $row['nama_kelas'],
            'nama_dosen' => $row['nama_dosen']
        ];
    }
    
    $response['success'] = true;
    $response['message'] = "Today's schedule retrieved successfully";
    $response['data'] = [
        'hari' => $hariIni,
        'tanggal' => date('Y-m-d'),
        'jadwal' => $todayJadwal
    ];
    
    echo json_encode($response);
}

// Additional functions for POST, PUT, DELETE would be implemented for admin operations...

?>