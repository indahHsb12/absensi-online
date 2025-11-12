<?php
/**
 * Session Management Helper
 * 
 * @package AbsensiOnline
 * @subpackage Helpers
 */

/**
 * Require authentication - redirect to login if not authenticated
 * 
 * @return void
 */
function requireAuth() {
    if (!isLoggedIn()) {
        redirect('/modules/auth/login.php');
    }
}

/**
 * Require specific role - redirect if user doesn't have required role
 * 
 * @param string|array $allowedRoles Single role or array of allowed roles
 * @return void
 */
function requireRole($allowedRoles) {
    requireAuth();
    
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array(getUserRole(), $allowedRoles)) {
        redirect('/modules/auth/login.php?error=unauthorized');
    }
}

/**
 * Set user session after successful login
 * 
 * @param array $userData User data from database
 * @return void
 */
function setUserSession($userData) {
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['user_role'] = $userData['nama_role'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['nama_lengkap'] = $userData['nama_lengkap'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['avatar'] = $userData['avatar'];
}

/**
 * Destroy user session (logout)
 * 
 * @return void
 */
function destroyUserSession() {
    session_unset();
    session_destroy();
}

/**
 * Get current user ID from session
 * 
 * @return int|null User ID or null if not logged in
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user full name from session
 * 
 * @return string User full name or 'Guest' if not logged in
 */


/**
 * Get current username from session
 * 
 * @return string|null Username or null if not logged in
 */
function getUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get user avatar filename from session
 * 
 * @return string Avatar filename
 */
function getUserAvatar() {
    return $_SESSION['avatar'] ?? 'default-avatar.png';
}

/**
 * Check if user is admin
 * 
 * @return bool True if user is admin
 */
function isAdmin() {
    return hasRole(ROLE_ADMIN);
}

/**
 * Check if user is dosen
 * 
 * @return bool True if user is dosen
 */
function isDosen() {
    return hasRole(ROLE_DOSEN);
}

/**
 * Check if user is mahasiswa
 * 
 * @return bool True if user is mahasiswa
 */
function isMahasiswa() {
    return hasRole(ROLE_MAHASISWA);
}

/**
 * Generate CSRF token for form security
 * 
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * 
 * @param string $token Token to verify
 * @return bool True if token is valid
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}
?>