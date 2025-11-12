<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';
require_once '../../helpers/validation.php';

// Jika sudah login, redirect
if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validasi input
    if (!validateRequired($username) || !validateRequired($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        // Query user
        $query = "SELECT u.*, r.nama_role 
                  FROM users u 
                  JOIN roles r ON u.role_id = r.id 
                  WHERE u.username = ? AND u.status = ?";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ss', $username, $status);
        $status = STATUS_AKTIF;
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session
                setUserSession($user);
                
                // Log aktivitas
                $userId = $user['id'];
                $action = 'login';
                $desc = 'User berhasil login';
                $ip = $_SERVER['REMOTE_ADDR'];
                $userAgent = $_SERVER['HTTP_USER_AGENT'];
                
                $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                            VALUES (?, ?, ?, ?, ?)";
                $logStmt = mysqli_prepare($conn, $logQuery);
                mysqli_stmt_bind_param($logStmt, 'issss', $userId, $action, $desc, $ip, $userAgent);
                mysqli_stmt_execute($logStmt);
                
                // Redirect ke dashboard
                redirect('/index.php');
            } else {
                $error = 'Username atau password salah';
            }
        } else {
            $error = 'Username atau password salah';
        }
        
        mysqli_stmt_close($stmt);
    }
}

$pageTitle = 'Login - Absensi Online';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-500 to-purple-600 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Card Login -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-8 text-center">
                <div class="w-20 h-20 bg-white rounded-full mx-auto mb-4 flex items-center justify-center">
                    <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-white mb-2">Absensi Online</h1>
                <p class="text-blue-100">Sistem Absensi Berbasis Lokasi</p>
            </div>
            
            <!-- Form -->
            <div class="p-8">
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm"><?= $error ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm">Anda tidak memiliki akses ke halaman tersebut</p>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['logout'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm">Anda berhasil logout</p>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="space-y-6">
                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            Username
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <input type="text" id="username" name="username" required
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Masukkan username"
                                value="<?= $_POST['username'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            Password
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                            </div>
                            <input type="password" id="password" name="password" required
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Masukkan password">
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 rounded-lg font-semibold hover:shadow-lg transform hover:-translate-y-0.5 transition duration-200">
                        Login
                    </button>
                </form>
                
                <!-- Demo Accounts Info -->
                <div class="mt-8 pt-6 border-t border-gray-200">
                    <p class="text-xs text-gray-500 text-center mb-3">Akun Demo (Password: password)</p>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div class="text-center p-2 bg-gray-50 rounded">
                            <p class="font-semibold text-gray-700">Admin</p>
                            <p class="text-gray-500">admin</p>
                        </div>
                        <div class="text-center p-2 bg-gray-50 rounded">
                            <p class="font-semibold text-gray-700">Dosen</p>
                            <p class="text-gray-500">dosen1</p>
                        </div>
                        <div class="text-center p-2 bg-gray-50 rounded">
                            <p class="font-semibold text-gray-700">Mahasiswa</p>
                            <p class="text-gray-500">mhs001</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-white text-sm mt-6">
            &copy; <?= date('Y') ?> Sistem Absensi Online. All rights reserved.
        </p>
    </div>
</body>
</html>