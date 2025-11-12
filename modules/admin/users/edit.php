<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Edit User - Admin';

$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$errors = [];

// Get user data
$userQuery = "SELECT u.*, r.nama_role FROM users u 
              JOIN roles r ON u.role_id = r.id 
              WHERE u.id = ?";
$stmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    redirect('/modules/admin/users/index.php');
}

$userData = mysqli_fetch_assoc($result);

// Get role-specific data
$roleData = null;
if ($userData['nama_role'] === ROLE_DOSEN) {
    $dosenQuery = "SELECT * FROM dosen WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $dosenQuery);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $roleData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
} elseif ($userData['nama_role'] === ROLE_MAHASISWA) {
    $mhsQuery = "SELECT * FROM mahasiswa WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $mhsQuery);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $roleData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email']);
    $namaLengkap = clean($_POST['nama_lengkap']);
    $status = clean($_POST['status']);
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (!validateRequired($email)) {
        $errors[] = 'Email harus diisi';
    } elseif (!validateEmail($email)) {
        $errors[] = 'Format email tidak valid';
    }
    
    if (!validateRequired($namaLengkap)) {
        $errors[] = 'Nama lengkap harus diisi';
    }
    
    // Check email uniqueness (except current user)
    $checkEmail = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $checkEmail);
    mysqli_stmt_bind_param($stmt, 'si', $email, $userId);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'Email sudah digunakan';
    }
    
    // Password validation (if filled)
    if (!empty($password)) {
        if (!validateMinLength($password, 6)) {
            $errors[] = 'Password minimal 6 karakter';
        }
        if ($password !== $_POST['password_confirm']) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }
    }
    
    // If no errors, update
    if (empty($errors)) {
        // Update user
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET email = ?, nama_lengkap = ?, password = ?, status = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'ssssi', $email, $namaLengkap, $hashedPassword, $status, $userId);
        } else {
            $updateQuery = "UPDATE users SET email = ?, nama_lengkap = ?, status = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'sssi', $email, $namaLengkap, $status, $userId);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            // Update role-specific data
            if ($userData['nama_role'] === ROLE_DOSEN && isset($_POST['nip'])) {
                $nip = clean($_POST['nip']);
                $mataKuliahUtama = clean($_POST['mata_kuliah_utama']);
                
                if ($roleData) {
                    $updateDosen = "UPDATE dosen SET nip = ?, mata_kuliah_utama = ? WHERE user_id = ?";
                    $stmtDosen = mysqli_prepare($conn, $updateDosen);
                    mysqli_stmt_bind_param($stmtDosen, 'ssi', $nip, $mataKuliahUtama, $userId);
                } else {
                    $insertDosen = "INSERT INTO dosen (user_id, nip, mata_kuliah_utama) VALUES (?, ?, ?)";
                    $stmtDosen = mysqli_prepare($conn, $insertDosen);
                    mysqli_stmt_bind_param($stmtDosen, 'iss', $userId, $nip, $mataKuliahUtama);
                }
                mysqli_stmt_execute($stmtDosen);
            }
            
            if ($userData['nama_role'] === ROLE_MAHASISWA && isset($_POST['nim'])) {
                $nim = clean($_POST['nim']);
                $jurusan = clean($_POST['jurusan']);
                $angkatan = intval($_POST['angkatan']);
                
                if ($roleData) {
                    $updateMhs = "UPDATE mahasiswa SET nim = ?, jurusan = ?, angkatan = ? WHERE user_id = ?";
                    $stmtMhs = mysqli_prepare($conn, $updateMhs);
                    mysqli_stmt_bind_param($stmtMhs, 'ssii', $nim, $jurusan, $angkatan, $userId);
                } else {
                    $insertMhs = "INSERT INTO mahasiswa (user_id, nim, jurusan, angkatan) VALUES (?, ?, ?, ?)";
                    $stmtMhs = mysqli_prepare($conn, $insertMhs);
                    mysqli_stmt_bind_param($stmtMhs, 'issi', $userId, $nim, $jurusan, $angkatan);
                }
                mysqli_stmt_execute($stmtMhs);
                
                // Update kelas mahasiswa
                if (isset($_POST['kelas_ids'])) {
                    // Get mahasiswa_id
                    $mhsIdQuery = "SELECT id FROM mahasiswa WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $mhsIdQuery);
                    mysqli_stmt_bind_param($stmt, 'i', $userId);
                    mysqli_stmt_execute($stmt);
                    $mahasiswaId = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];
                    
                    // Delete existing assignments
                    $deleteQuery = "DELETE FROM kelas_mahasiswa WHERE mahasiswa_id = ?";
                    $stmt = mysqli_prepare($conn, $deleteQuery);
                    mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
                    mysqli_stmt_execute($stmt);
                    
                    // Insert new assignments
                    foreach ($_POST['kelas_ids'] as $kelasId) {
                        $insertKelas = "INSERT INTO kelas_mahasiswa (kelas_id, mahasiswa_id) VALUES (?, ?)";
                        $stmtKelas = mysqli_prepare($conn, $insertKelas);
                        mysqli_stmt_bind_param($stmtKelas, 'ii', $kelasId, $mahasiswaId);
                        mysqli_stmt_execute($stmtKelas);
                    }
                }
            }
            
            // Log
            $logAction = 'update_user';
            $logDesc = 'Admin mengupdate user: ' . $userData['username'];
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
            
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $currentUserId = getUserId();
            mysqli_stmt_bind_param($logStmt, 'issss', $currentUserId, $logAction, $logDesc, $ipAddress, $userAgent);
            mysqli_stmt_execute($logStmt);
            
            setFlash(FLASH_SUCCESS, 'User berhasil diupdate!');
            redirect('/modules/admin/users/index.php');
        } else {
            $errors[] = 'Gagal mengupdate user: ' . mysqli_error($conn);
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/users/index.php" class="hover:text-blue-600">Users</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Edit User</span>
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Edit User</h1>
            <p class="text-gray-600 mt-2">Update informasi user: <?= $userData['username'] ?></p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Terdapat kesalahan:</h3>
                    <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-md p-8">
            <form method="POST" action="">
                <!-- Info Box -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                    <div class="flex">
                        <i class="fas fa-info-circle text-blue-500"></i>
                        <div class="ml-3 text-sm text-blue-700">
                            <p><strong>Username:</strong> <?= $userData['username'] ?></p>
                            <p><strong>Role:</strong> <?= ucfirst($userData['nama_role']) ?></p>
                            <p class="mt-2 text-xs">Username dan Role tidak dapat diubah</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required 
                            value="<?= $userData['email'] ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" required 
                            value="<?= $userData['nama_lengkap'] ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Password Baru
                        </label>
                        <input type="password" name="password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Kosongkan jika tidak ingin mengubah password</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Konfirmasi Password
                        </label>
                        <input type="password" name="password_confirm" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <?php if ($userData['nama_role'] === ROLE_DOSEN): ?>
                <div class="border-t border-gray-200 pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Dosen</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">NIP</label>
                            <input type="text" name="nip" 
                                value="<?= $roleData['nip'] ?? '' ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Mata Kuliah Utama</label>
                            <input type="text" name="mata_kuliah_utama" 
                                value="<?= $roleData['mata_kuliah_utama'] ?? '' ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($userData['nama_role'] === ROLE_MAHASISWA): ?>
                <div class="border-t border-gray-200 pt-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Mahasiswa</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">NIM</label>
                            <input type="text" name="nim" 
                                value="<?= $roleData['nim'] ?? '' ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Jurusan</label>
                            <input type="text" name="jurusan" 
                                value="<?= $roleData['jurusan'] ?? '' ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Angkatan</label>
                            <input type="number" name="angkatan" min="2000" max="2099"
                                value="<?= $roleData['angkatan'] ?? date('Y') ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="aktif" <?= $userData['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $userData['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                       class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                        Batal
                    </a>
                    <button type="submit" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition shadow-lg">
                        <i class="fas fa-save mr-2"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>