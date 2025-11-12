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
    // Check authentication and admin role
    if (!isLoggedIn() || !isAdmin()) {
        throw new Exception('Unauthorized - Admin access required', 401);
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
            
        case 'DELETE':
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
    
    switch ($action) {
        case 'list':
            getUsersList();
            break;
            
        case 'detail':
            $userId = intval($_GET['id'] ?? 0);
            if ($userId > 0) {
                getUserDetail($userId);
            } else {
                throw new Exception('User ID is required', 400);
            }
            break;
            
        case 'stats':
            getUsersStats();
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
    
    switch ($action) {
        case 'create':
            createUser($data);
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
    
    switch ($action) {
        case 'update':
            $userId = intval($_GET['id'] ?? 0);
            if ($userId > 0) {
                updateUser($userId, $data);
            } else {
                throw new Exception('User ID is required', 400);
            }
            break;
            
        case 'update_status':
            $userId = intval($_GET['id'] ?? 0);
            if ($userId > 0) {
                updateUserStatus($userId, $data);
            } else {
                throw new Exception('User ID is required', 400);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function handleDeleteRequest($action) {
    global $conn, $response;
    
    switch ($action) {
        case 'delete':
            $userId = intval($_GET['id'] ?? 0);
            if ($userId > 0) {
                deleteUser($userId);
            } else {
                throw new Exception('User ID is required', 400);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

// API Functions
function getUsersList() {
    global $conn, $response;
    
    // Pagination
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Filters
    $role = $_GET['role'] ?? null;
    $status = $_GET['status'] ?? null;
    $search = $_GET['search'] ?? null;
    
    $query = "SELECT u.*, r.nama_role FROM users u 
              JOIN roles r ON u.role_id = r.id 
              WHERE 1=1";
    
    $countQuery = "SELECT COUNT(*) as total FROM users u 
                   JOIN roles r ON u.role_id = r.id 
                   WHERE 1=1";
    
    $params = [];
    $types = '';
    $countParams = [];
    $countTypes = '';
    
    if ($role) {
        $query .= " AND r.nama_role = ?";
        $countQuery .= " AND r.nama_role = ?";
        $params[] = $role;
        $countParams[] = $role;
        $types .= 's';
        $countTypes .= 's';
    }
    
    if ($status) {
        $query .= " AND u.status = ?";
        $countQuery .= " AND u.status = ?";
        $params[] = $status;
        $countParams[] = $status;
        $types .= 's';
        $countTypes .= 's';
    }
    
    if ($search) {
        $query .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
        $countQuery .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $countParams[] = $searchParam;
        $countParams[] = $searchParam;
        $countParams[] = $searchParam;
        $types .= 'sss';
        $countTypes .= 'sss';
    }
    
    $query .= " ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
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
    
    $users = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $userData = [
            'id' => $row['id'],
            'username' => $row['username'],
            'email' => $row['email'],
            'nama_lengkap' => $row['nama_lengkap'],
            'role' => $row['nama_role'],
            'status' => $row['status'],
            'avatar' => $row['avatar'],
            'created_at' => $row['created_at']
        ];
        
        // Get role-specific data
        if ($row['nama_role'] === ROLE_MAHASISWA) {
            $mhsQuery = "SELECT nim, jurusan, angkatan FROM mahasiswa WHERE user_id = ?";
            $stmtMhs = mysqli_prepare($conn, $mhsQuery);
            mysqli_stmt_bind_param($stmtMhs, 'i', $row['id']);
            mysqli_stmt_execute($stmtMhs);
            $mhsData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMhs));
            if ($mhsData) {
                $userData = array_merge($userData, $mhsData);
            }
        } elseif ($row['nama_role'] === ROLE_DOSEN) {
            $dosenQuery = "SELECT nip, mata_kuliah_utama FROM dosen WHERE user_id = ?";
            $stmtDosen = mysqli_prepare($conn, $dosenQuery);
            mysqli_stmt_bind_param($stmtDosen, 'i', $row['id']);
            mysqli_stmt_execute($stmtDosen);
            $dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtDosen));
            if ($dosenData) {
                $userData = array_merge($userData, $dosenData);
            }
        }
        
        $users[] = $userData;
    }
    
    $response['success'] = true;
    $response['message'] = 'Users list retrieved successfully';
    $response['data'] = [
        'users' => $users,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ];
    
    echo json_encode($response);
}

function createUser($data) {
    global $conn, $response;
    
    // Validation
    $required = ['role', 'username', 'email', 'nama_lengkap', 'password'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            throw new Exception("Field '$field' is required", 400);
        }
    }
    
    $role = clean($data['role']);
    $username = clean($data['username']);
    $email = clean($data['email']);
    $namaLengkap = clean($data['nama_lengkap']);
    $password = $data['password'];
    $status = clean($data['status'] ?? STATUS_AKTIF);
    
    // Validate role
    if (!in_array($role, [ROLE_ADMIN, ROLE_DOSEN, ROLE_MAHASISWA])) {
        throw new Exception('Invalid role', 400);
    }
    
    // Validate email
    if (!validateEmail($email)) {
        throw new Exception('Invalid email format', 400);
    }
    
    // Validate password
    if (strlen($password) < 6) {
        throw new Exception('Password must be at least 6 characters', 400);
    }
    
    // Check username uniqueness
    $checkUsername = "SELECT id FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $checkUsername);
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        throw new Exception('Username already exists', 400);
    }
    
    // Check email uniqueness
    $checkEmail = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkEmail);
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        throw new Exception('Email already exists', 400);
    }
    
    // Get role_id
    $roleQuery = "SELECT id FROM roles WHERE nama_role = ?";
    $stmt = mysqli_prepare($conn, $roleQuery);
    mysqli_stmt_bind_param($stmt, 's', $role);
    mysqli_stmt_execute($stmt);
    $roleResult = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$roleResult) {
        throw new Exception('Invalid role', 400);
    }
    
    $roleId = $roleResult['id'];
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $insertQuery = "INSERT INTO users (role_id, username, password, email, nama_lengkap, status) 
                   VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insertQuery);
    mysqli_stmt_bind_param($stmt, 'isssss', $roleId, $username, $hashedPassword, $email, $namaLengkap, $status);
    
    if (mysqli_stmt_execute($stmt)) {
        $userId = mysqli_insert_id($conn);
        
        // Insert role-specific data
        if ($role === ROLE_DOSEN && isset($data['nip'])) {
            $nip = clean($data['nip']);
            $mataKuliahUtama = clean($data['mata_kuliah_utama'] ?? '');
            
            $insertDosen = "INSERT INTO dosen (user_id, nip, mata_kuliah_utama) VALUES (?, ?, ?)";
            $stmtDosen = mysqli_prepare($conn, $insertDosen);
            mysqli_stmt_bind_param($stmtDosen, 'iss', $userId, $nip, $mataKuliahUtama);
            mysqli_stmt_execute($stmtDosen);
        }
        
        if ($role === ROLE_MAHASISWA && isset($data['nim'])) {
            $nim = clean($data['nim']);
            $jurusan = clean($data['jurusan'] ?? '');
            $angkatan = intval($data['angkatan'] ?? date('Y'));
            
            $insertMhs = "INSERT INTO mahasiswa (user_id, nim, jurusan, angkatan) VALUES (?, ?, ?, ?)";
            $stmtMhs = mysqli_prepare($conn, $insertMhs);
            mysqli_stmt_bind_param($stmtMhs, 'issi', $userId, $nim, $jurusan, $angkatan);
            mysqli_stmt_execute($stmtMhs);
        }
        
        // Log activity
        $logAction = 'api_create_user';
        $logDesc = 'Admin created user via API: ' . $username;
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'];
        $adminId = getUserId();
        
        $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?)";
        $logStmt = mysqli_prepare($conn, $logQuery);
        mysqli_stmt_bind_param($logStmt, 'issss', $adminId, $logAction, $logDesc, $ipAddress, $userAgent);
        mysqli_stmt_execute($logStmt);
        
        $response['success'] = true;
        $response['message'] = 'User created successfully';
        $response['data'] = ['user_id' => $userId];
        
    } else {
        throw new Exception('Failed to create user: ' . mysqli_error($conn), 500);
    }
    
    echo json_encode($response);
}

// Additional functions for update, delete, etc. would be implemented similarly...

?>