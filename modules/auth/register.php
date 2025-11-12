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

$pageTitle = 'Registrasi - Absensi Online';
$error = '';
$success = '';

// Proses registrasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = clean($_POST['nama_lengkap'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = clean($_POST['role'] ?? ROLE_MAHASISWA);
    
    // Validasi
    $errors = [];
    
    if (!validateRequired($namaLengkap)) {
        $errors[] = 'Nama lengkap harus diisi';
    }
    
    if (!validateRequired($username) || !validateMinLength($username, 3)) {
        $errors[] = 'Username minimal 3 karakter';
    }
    
    if (!validateRequired($email) || !validateEmail($email)) {
        $errors[] = 'Email tidak valid';
    }
    
    if (!validateRequired($password) || !validateMinLength($password, 6)) {
        $errors[] = 'Password minimal 6 karakter';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Konfirmasi password tidak sama';
    }
    
    if (!in_array($role, [ROLE_MAHASISWA])) {
        $errors[] = 'Role tidak valid';
    }
    
    // Cek username dan email unique
    if (empty($errors)) {
        $checkQuery = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = mysqli_prepare($conn, $checkQuery);
        mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $errors[] = 'Username atau email sudah terdaftar';
        }
        mysqli_stmt_close($stmt);
    }
    
    if (empty($errors)) {
        // Get role ID
        $roleQuery = "SELECT id FROM roles WHERE nama_role = ?";
        $stmt = mysqli_prepare($conn, $roleQuery);
        mysqli_stmt_bind_param($stmt, 's', $role);
        mysqli_stmt_execute($stmt);
        $roleResult = mysqli_stmt_get_result($stmt);
        $roleData = mysqli_fetch_assoc($roleResult);
        
        if ($roleData) {
            $roleId = $roleData['id'];
            
            // Insert user
            $insertQuery = "INSERT INTO users (role_id, username, email, password, nama_lengkap, status) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insertQuery);
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $status = STATUS_AKTIF;
            
            mysqli_stmt_bind_param($stmt, 'isssss', $roleId, $username, $email, $hashedPassword, $namaLengkap, $status);
            
            if (mysqli_stmt_execute($stmt)) {
                $userId = mysqli_insert_id($conn);
                
                // Jika mahasiswa, insert ke tabel mahasiswa
                if ($role === ROLE_MAHASISWA) {
                    $nim = 'MHS' . str_pad($userId, 6, '0', STR_PAD_LEFT);
                    $mahasiswaQuery = "INSERT INTO mahasiswa (user_id, nim) VALUES (?, ?)";
                    $stmt2 = mysqli_prepare($conn, $mahasiswaQuery);
                    mysqli_stmt_bind_param($stmt2, 'is', $userId, $nim);
                    mysqli_stmt_execute($stmt2);
                    mysqli_stmt_close($stmt2);
                }
                
                $success = 'Registrasi berhasil! Silakan login.';
                setFlash('success', $success);
                redirect('/modules/auth/login.php');
            } else {
                $error = 'Gagal melakukan registrasi: ' . mysqli_error($conn);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Role tidak ditemukan';
        }
    } else {
        $error = implode('<br>', $errors);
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
        <!-- Card Register -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-8 text-center">
                <div class="w-20 h-20 bg-white rounded-full mx-auto mb-4 flex items-center justify-center">
                    <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Registrasi Akun</h1>
                <p class="text-blue-100">Buat akun baru untuk mengakses sistem</p>
            </div>
            
            <!-- Form -->
            <div class="p-8">
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm"><?= $error ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                        <p class="text-sm"><?= $success ?></p>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="space-y-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label for="nama_lengkap" class="block text-sm font-medium text-gray-700 mb-2">
                            Nama Lengkap
                        </label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Masukkan nama lengkap"
                            value="<?= $_POST['nama_lengkap'] ?? '' ?>">
                    </div>
                    
                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            Username
                        </label>
                        <input type="text" id="username" name="username" required
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Masukkan username"
                            value="<?= $_POST['username'] ?? '' ?>">
                    </div>
                    
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            Email
                        </label>
                        <input type="email" id="email" name="email" required
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Masukkan email"
                            value="<?= $_POST['email'] ?? '' ?>">
                    </div>
                    
                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            Password
                        </label>
                        <input type="password" id="password" name="password" required
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Masukkan password (min. 6 karakter)">
                    </div>
                    
                    <!-- Confirm Password -->
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                            Konfirmasi Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Ulangi password">
                    </div>
                    
                    <!-- Role (Hanya mahasiswa yang bisa register sendiri) -->
                    <input type="hidden" name="role" value="<?= ROLE_MAHASISWA ?>">
                    
                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 rounded-lg font-semibold hover:shadow-lg transform hover:-translate-y-0.5 transition duration-200 mt-6">
                        Daftar Akun
                    </button>
                </form>
                
                <!-- Login Link -->
                <div class="mt-6 text-center">
                    <p class="text-gray-600 text-sm">
                        Sudah punya akun?
                        <a href="<?= BASE_URL ?>/modules/auth/login.php" 
                           class="text-blue-600 hover:text-blue-800 font-medium">
                            Login di sini
                        </a>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-white text-sm mt-6">
            &copy; <?= date('Y') ?> Sistem Absensi Online. All rights reserved.
        </p>
    </div>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.classList.add('border-red-500');
            } else {
                this.classList.remove('border-red-500');
            }
        });
    </script>
</body>
</html>