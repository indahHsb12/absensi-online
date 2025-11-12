<?php
// Input Validation Helper

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate required field
function validateRequired($value) {
    return !empty(trim($value));
}

// Validate min length
function validateMinLength($value, $minLength) {
    return strlen(trim($value)) >= $minLength;
}

// Validate max length
function validateMaxLength($value, $maxLength) {
    return strlen(trim($value)) <= $maxLength;
}

// Validate number
function validateNumber($value) {
    return is_numeric($value);
}

// Validate coordinates
function validateCoordinates($latitude, $longitude) {
    $lat = floatval($latitude);
    $lon = floatval($longitude);
    
    if ($lat < -90 || $lat > 90) {
        return false;
    }
    
    if ($lon < -180 || $lon > 180) {
        return false;
    }
    
    return true;
}

// Validate image upload
function validateImage($file) {
    $errors = [];
    
    // Check if file exists
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "File tidak ditemukan";
        return $errors;
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Terjadi kesalahan saat upload file";
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = "Ukuran file maksimal 2MB";
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        $errors[] = "Tipe file harus JPG, JPEG, atau PNG";
    }
    
    return $errors;
}

// Sanitize filename
function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    return $filename;
}

// Generate unique filename
function generateUniqueFilename($extension) {
    return uniqid() . '_' . time() . '.' . $extension;
}

// Validate date format
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// Validate time format
function validateTime($time, $format = 'H:i') {
    $t = DateTime::createFromFormat($format, $time);
    return $t && $t->format($format) === $time;
}
?>