<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../helpers/functions.php';
require_once '../helpers/validation.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . BASE_URL);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error reporting for API
error_reporting(E_ALL);
ini_set('display_errors', 1);

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed', 405);
    }

    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON input', 400);
    }

    $action = $data['action'] ?? '';

    switch ($action) {
        case 'login':
            handleLogin($data);
            break;
            
        case 'check_session':
            handleCheckSession();
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    $code = $e->getCode() ?: 500;
    http_response_code($code);
    echo json_encode($response);
    exit;
}

function handleLogin($data) {
    global $conn, $response;
    
    $username = clean($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validation
    if (!validateRequired($username) || !validateRequired($password)) {
        throw new Exception('Username and password are required', 400);
    }
    
    // Query user with role information
    $query = "SELECT u.*, r.nama_role 
              FROM users u 
              JOIN roles r ON u.role_id = r.id 
              WHERE u.username = ? AND u.status = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    $status = STATUS_AKTIF;
    mysqli_stmt_bind_param($stmt, 'ss', $username, $status);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Start session and set user data
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['nama_role'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['avatar'] = $user['avatar'];
            
            // Get additional role-specific data
            $userData = [
                'id' => $user['id'],
                'username' => $user['username'],
                'nama_lengkap' => $user['nama_lengkap'],
                'email' => $user['email'],
                'role' => $user['nama_role'],
                'avatar' => $user['avatar']
            ];
            
            if ($user['nama_role'] === ROLE_MAHASISWA) {
                $mhsQuery = "SELECT nim, jurusan, angkatan FROM mahasiswa WHERE user_id = ?";
                $stmt = mysqli_prepare($conn, $mhsQuery);
                mysqli_stmt_bind_param($stmt, 'i', $user['id']);
                mysqli_stmt_execute($stmt);
                $mhsData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                if ($mhsData) {
                    $userData = array_merge($userData, $mhsData);
                }
            } elseif ($user['nama_role'] === ROLE_DOSEN) {
                $dosenQuery = "SELECT nip, mata_kuliah_utama FROM dosen WHERE user_id = ?";
                $stmt = mysqli_prepare($conn, $dosenQuery);
                mysqli_stmt_bind_param($stmt, 'i', $user['id']);
                mysqli_stmt_execute($stmt);
                $dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                if ($dosenData) {
                    $userData = array_merge($userData, $dosenData);
                }
            }
            
            // Log activity
            $logAction = 'api_login';
            $logDesc = 'User login via API: ' . $username;
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
            
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                        VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            mysqli_stmt_bind_param($logStmt, 'issss', $user['id'], $logAction, $logDesc, $ipAddress, $userAgent);
            mysqli_stmt_execute($logStmt);
            
            $response['success'] = true;
            $response['message'] = 'Login successful';
            $response['data'] = $userData;
            
        } else {
            throw new Exception('Invalid username or password', 401);
        }
    } else {
        throw new Exception('Invalid username or password', 401);
    }
    
    echo json_encode($response);
}

function handleCheckSession() {
    global $response;
    
    session_start();
    
    if (isset($_SESSION['user_id'])) {
        $response['success'] = true;
        $response['message'] = 'Session is valid';
        $response['data'] = [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nama_lengkap' => $_SESSION['nama_lengkap'],
            'role' => $_SESSION['user_role']
        ];
    } else {
        $response['success'] = false;
        $response['message'] = 'No valid session';
    }
    
    echo json_encode($response);
}

function handleLogout() {
    global $conn, $response;
    
    session_start();
    
    if (isset($_SESSION['user_id'])) {
        // Log activity
        $logAction = 'api_logout';
        $logDesc = 'User logout via API';
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'];
        
        $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?)";
        $logStmt = mysqli_prepare($conn, $logQuery);
        mysqli_stmt_bind_param($logStmt, 'issss', $_SESSION['user_id'], $logAction, $logDesc, $ipAddress, $userAgent);
        mysqli_stmt_execute($logStmt);
        
        // Destroy session
        session_unset();
        session_destroy();
    }
    
    $response['success'] = true;
    $response['message'] = 'Logout successful';
    
    echo json_encode($response);
}
?>