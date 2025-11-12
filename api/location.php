<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../helpers/functions.php';
require_once '../helpers/validation.php';
require_once '../helpers/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . BASE_URL);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
    // Check authentication for POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isLoggedIn()) {
        throw new Exception('Unauthorized - Please login first', 401);
    }

    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            handleGetRequest();
            break;
            
        case 'POST':
            handlePostRequest();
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

function handleGetRequest() {
    global $conn, $response;
    
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'campus_location':
            getCampusLocation();
            break;
            
        case 'validate_distance':
            $userLat = floatval($_GET['lat'] ?? 0);
            $userLon = floatval($_GET['lon'] ?? 0);
            if ($userLat && $userLon) {
                validateDistance($userLat, $userLon);
            } else {
                throw new Exception('Latitude and longitude are required', 400);
            }
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function handlePostRequest() {
    global $conn, $response;
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON input', 400);
    }
    
    $action = $data['action'] ?? '';
    
    switch ($action) {
        case 'validate_attendance_location':
            validateAttendanceLocation($data);
            break;
            
        default:
            throw new Exception('Invalid action', 400);
    }
}

function getCampusLocation() {
    global $conn, $response;
    
    $query = "SELECT setting_key, setting_value FROM settings 
              WHERE setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi', 'nama_kampus')";
    $result = mysqli_query($conn, $query);
    
    $settings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $response['success'] = true;
    $response['message'] = 'Campus location retrieved successfully';
    $response['data'] = [
        'nama_kampus' => $settings['nama_kampus'] ?? 'Universitas Example',
        'latitude' => floatval($settings['kampus_latitude'] ?? '-6.200000'),
        'longitude' => floatval($settings['kampus_longitude'] ?? '106.816666'),
        'radius_absensi' => floatval($settings['radius_absensi'] ?? 100)
    ];
    
    echo json_encode($response);
}

function validateDistance($userLat, $userLon) {
    global $conn, $response;
    
    // Get campus location
    $query = "SELECT setting_key, setting_value FROM settings 
              WHERE setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi')";
    $result = mysqli_query($conn, $query);
    
    $settings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $campusLat = floatval($settings['kampus_latitude'] ?? '-6.200000');
    $campusLon = floatval($settings['kampus_longitude'] ?? '106.816666');
    $radius = floatval($settings['radius_absensi'] ?? 100);
    
    // Calculate distance
    $distance = calculateDistance($userLat, $userLon, $campusLat, $campusLon);
    $withinRadius = $distance <= $radius;
    
    $response['success'] = true;
    $response['message'] = 'Distance validation completed';
    $response['data'] = [
        'user_latitude' => $userLat,
        'user_longitude' => $userLon,
        'campus_latitude' => $campusLat,
        'campus_longitude' => $campusLon,
        'distance' => round($distance, 2),
        'max_distance' => $radius,
        'within_radius' => $withinRadius,
        'status' => $withinRadius ? 'within_range' : 'out_of_range'
    ];
    
    echo json_encode($response);
}

function validateAttendanceLocation($data) {
    global $conn, $response;
    
    // Validate required fields
    $required = ['latitude', 'longitude', 'sesi_id'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            throw new Exception("Field '$field' is required", 400);
        }
    }
    
    $userLat = floatval($data['latitude']);
    $userLon = floatval($data['longitude']);
    $sesiId = intval($data['sesi_id']);
    
    // Validate coordinates
    if (!validateCoordinates($userLat, $userLon)) {
        throw new Exception('Invalid coordinates', 400);
    }
    
    // Get campus location and session info
    $query = "SELECT s.setting_key, s.setting_value 
              FROM settings s
              WHERE s.setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi')";
    $result = mysqli_query($conn, $query);
    
    $settings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $campusLat = floatval($settings['kampus_latitude'] ?? '-6.200000');
    $campusLon = floatval($settings['kampus_longitude'] ?? '106.816666');
    $radius = floatval($settings['radius_absensi'] ?? 100);
    
    // Check if session exists and is active
    $sesiQuery = "SELECT * FROM sesi_absensi WHERE id = ? AND status_sesi = 'buka'";
    $stmt = mysqli_prepare($conn, $sesiQuery);
    mysqli_stmt_bind_param($stmt, 'i', $sesiId);
    mysqli_stmt_execute($stmt);
    $sesiData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!$sesiData) {
        throw new Exception('Attendance session not found or closed', 404);
    }
    
    // Calculate distance
    $distance = calculateDistance($userLat, $userLon, $campusLat, $campusLon);
    $withinRadius = $distance <= $radius;
    
    $response['success'] = true;
    $response['message'] = $withinRadius ? 'Location validated successfully' : 'Location is outside allowed radius';
    $response['data'] = [
        'valid' => $withinRadius,
        'distance' => round($distance, 2),
        'max_distance' => $radius,
        'session_active' => true,
        'session_id' => $sesiId
    ];
    
    if (!$withinRadius) {
        $response['data']['error'] = "Anda berada " . round($distance) . "m dari kampus. Maksimal: {$radius}m";
    }
    
    echo json_encode($response);
}
?>