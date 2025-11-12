<?php
// Helper Functions

// Redirect function
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

// Check if user logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get user role
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Check user role
function hasRole($role) {
    return getUserRole() === $role;
}

// Sanitize input
function clean($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Flash message
function setFlash($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

function getFlash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = [
            'type' => $_SESSION['flash_type'],
            'message' => $_SESSION['flash_message']
        ];
        unset($_SESSION['flash_type']);
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

// Display flash message HTML
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $bgColor = $flash['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 
                   ($flash['type'] === 'error' ? 'bg-red-100 border-red-400 text-red-700' : 
                   ($flash['type'] === 'warning' ? 'bg-yellow-100 border-yellow-400 text-yellow-700' : 
                   'bg-blue-100 border-blue-400 text-blue-700'));
        
        echo '<div class="' . $bgColor . ' border px-4 py-3 rounded-lg mb-4 alert-auto-hide">';
        echo '<p>' . htmlspecialchars($flash['message']) . '</p>';
        echo '</div>';
    }
}

// Calculate distance between two coordinates (Haversine formula)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // meter
    
    $latFrom = deg2rad($lat1);
    $lonFrom = deg2rad($lon1);
    $latTo = deg2rad($lat2);
    $lonTo = deg2rad($lon2);
    
    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;
    
    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos($latFrom) * cos($latTo) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return $earthRadius * $c; // return dalam meter
}

// Format tanggal Indonesia
function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// Format tanggal dan waktu Indonesia
function formatTanggalWaktu($datetime) {
    $timestamp = strtotime($datetime);
    return formatTanggal(date('Y-m-d', $timestamp)) . ' ' . date('H:i', $timestamp);
}

// Format jarak (meter ke km jika > 1000)
function formatJarak($meter) {
    if ($meter < 1000) {
        return round($meter) . ' meter';
    } else {
        return number_format($meter / 1000, 2) . ' km';
    }
}

// Upload file helper
function uploadFile($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png']) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'message' => 'File tidak ditemukan'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Terjadi kesalahan saat upload file'];
    }
    
    // Check file size (max 2MB)
    if ($file['size'] > 2097152) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 2MB'];
    }
    
    // Check file extension
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan'];
    }
    
    // Generate unique filename
    $newFilename = uniqid() . '_' . time() . '.' . $fileExtension;
    $targetPath = $targetDir . '/' . $newFilename;
    
    // Create directory if not exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $newFilename];
    } else {
        return ['success' => false, 'message' => 'Gagal menyimpan file'];
    }
}

// Delete file helper
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

// Get setting value
function getSetting($key) {
    global $conn;
    $query = "SELECT setting_value FROM settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['setting_value'];
    }
    return null;
}

// Update setting value
function updateSetting($key, $value) {
    global $conn;
    $query = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $value, $key);
    return mysqli_stmt_execute($stmt);
}

// Pagination helper
function paginate($totalItems, $itemsPerPage, $currentPage) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    return [
        'total_items' => $totalItems,
        'items_per_page' => $itemsPerPage,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'offset' => $offset,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}

// Generate pagination HTML
function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) {
        return '';
    }
    
    $html = '<div class="flex justify-center items-center space-x-2 mt-6">';
    
    // Previous button
    if ($pagination['has_previous']) {
        $prevPage = $pagination['current_page'] - 1;
        $html .= '<a href="' . $baseUrl . '?page=' . $prevPage . '" class="px-4 py-2 bg-white border border-gray-300 rounded-md hover:bg-gray-50">Previous</a>';
    }
    
    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50';
        $html .= '<a href="' . $baseUrl . '?page=' . $i . '" class="px-4 py-2 border border-gray-300 rounded-md ' . $active . '">' . $i . '</a>';
    }
    
    // Next button
    if ($pagination['has_next']) {
        $nextPage = $pagination['current_page'] + 1;
        $html .= '<a href="' . $baseUrl . '?page=' . $nextPage . '" class="px-4 py-2 bg-white border border-gray-300 rounded-md hover:bg-gray-50">Next</a>';
    }
    
    $html .= '</div>';
    return $html;
}

// Debug helper (only for development)
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}
?>