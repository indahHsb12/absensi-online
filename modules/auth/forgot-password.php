<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';

// Jika sudah login, redirect
if (isLoggedIn()) {
    redirect('/index.php');
}

$pageTitle = 'Lupa Password - Absensi Online';
$success = false;
$error = '';

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email'] ?? '');
    
    if (!validateRequired($email) || !validateEmail($email)) {
        $error = 'Email tidak valid';
    } else {
        // Cek apakah email terdaftar
        $query = "SELECT u.*, r.nama_role 
                  FROM users u 
                  JOIN roles r ON u.role_id = r.id 
                  WHERE u.email = ? AND u.status = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ss', $email, STATUS_AKTIF);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            // Generate token reset password
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Simpan token ke database
            $tokenQuery = "INSERT INTO password_resets (email, token, expires_at) 
                          VALUES (?, ?, ?) 
                          ON DUPLICATE KEY UPDATE token = ?, expires_at = ?";
            $tokenStmt = mysqli_prepare($conn, $tokenQuery);
            mysqli_stmt_bind_param($tokenStmt, 'sssss', $email, $token, $expires, $token, $expires);
            
            if (mysqli_stmt_execute($tokenStmt)) {
                // Dalam implementasi real, kirim email di sini
                // Untuk demo, kita simpan token di session
                $_SESSION['reset_token'] = $token;
                $_SESSION['reset_email'] = $email;
                
                $success = true;
                setFlash('success', 'Link reset password telah dikirim ke email Anda.');
            } else {
                $error = 'Gagal membuat token reset';
            }
            
            mysqli_stmt_close($tokenStmt);
        } else {
            $error = 'Email tidak terdaftar atau akun tidak aktif';
        }
        
        mysqli_stmt_close($stmt);
    }
}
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
        <!-- Card Forgot Password -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-8 text-center">
                <div class="w-20 h-20 bg-white rounded-full mx-auto mb-4 flex items-center justify-center">
                    <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Reset Password</h1>
                <p class="text-blue-100">Masukkan email untuk reset password</p>
            </div>
            
            <!-- Form -->
            <div class="p-8">
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm">Link reset password telah dikirim ke email Anda. 
                        <a href="<?= BASE_URL ?>/modules/auth/reset-password.php" class="underline font-semibold">Klik di sini</a> untuk reset password.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/modules/auth/login.php" 
                       class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold text-center block hover:bg-blue-700 transition">
                        Kembali ke Login
                    </a>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                            <p class="text-sm"><?= $error ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-6">
                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                                <input type="email" id="email" name="email" required
                                    class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Masukkan email terdaftar"
                                    value="<?= $_POST['email'] ?? '' ?>">
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit"
                            class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 rounded-lg font-semibold hover:shadow-lg transform hover:-translate-y-0.5 transition duration-200">
                            Kirim Link Reset
                        </button>
                    </form>
                    
                    <!-- Back to Login -->
                    <div class="mt-6 text-center">
                        <a href="<?= BASE_URL ?>/modules/auth/login.php" 
                           class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            ← Kembali ke halaman Login
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-white text-sm mt-6">
            &copy; <?= date('Y') ?> Sistem Absensi Online. All rights reserved.
        </p>
    </div>
</body>
</html>