<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';

// Log aktivitas logout
if (isLoggedIn()) {
    $userId = getUserId();
    $action = 'logout';
    $desc = 'User berhasil logout';
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)";
    $logStmt = mysqli_prepare($conn, $logQuery);
    mysqli_stmt_bind_param($logStmt, 'issss', $userId, $action, $desc, $ip, $userAgent);
    mysqli_stmt_execute($logStmt);
    mysqli_stmt_close($logStmt);
}

// Destroy session
destroyUserSession();

// Redirect ke login
redirect('/modules/auth/login.php?logout=1');
?>