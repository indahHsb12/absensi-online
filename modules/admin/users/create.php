<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Tambah User - Admin';

$errors = [];
$formData = [];

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'role' => clean($_POST['role']),
        'username' => clean($_POST['username']),
        'email' => clean($_POST['email']),
        'nama_lengkap' => clean($_POST['nama_lengkap']),
        'password' => $_POST['password'],
        'password_confirm' => $_POST['password_confirm'],
        'status' => clean($_POST['status'])
    ];
    
    // Validation
    if (!validateRequired($formData['role'])) {
        $errors[] = 'Role harus dipilih';
    }
    
    if (!validateRequired($formData['username'])) {
        $errors[] = 'Username harus diisi';
    } elseif (!validateMinLength($formData['username'], 3)) {
        $errors[] = 'Username minimal 3 karakter';
    }
    
    if (!validateRequired($formData['email'])) {
        $errors[] = 'Email harus diisi';
    } elseif (!validateEmail($formData['email'])) {
        $errors[] = 'Format email tidak valid';
    }
    
    if (!validateRequired($formData['nama_lengkap'])) {
        $errors[] = 'Nama lengkap harus diisi';
    }
    
    if (!validateRequired($formData['password'])) {
        $errors[] = 'Password harus diisi';
    } elseif (!validateMinLength($formData['password'], 6)) {
        $errors[] = 'Password minimal 6 karakter';
    }
    
    if ($formData['password'] !== $formData['password_confirm']) {
        $errors[] = 'Konfirmasi password tidak cocok';
    }
    
    // Check username uniqueness
    $checkUsername = "SELECT id FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $checkUsername);
    mysqli_stmt_bind_param($stmt, 's', $formData['username']);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'Username sudah digunakan';
    }
    
    // Check email uniqueness
    $checkEmail = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkEmail);
    mysqli_stmt_bind_param($stmt, 's', $formData['email']);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'Email sudah digunakan';
    }
    
    // If no errors, insert
    if (empty($errors)) {
        // Get role_id
        $roleQuery = "SELECT id FROM roles WHERE nama_role = ?";
        $stmt = mysqli_prepare($conn, $roleQuery);
        mysqli_stmt_bind_param($stmt, 's', $formData['role']);
        mysqli_stmt_execute($stmt);
        $roleId = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];
        
        // Hash password
        $hashedPassword = password_hash($formData['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $insertUser = "INSERT INTO users (role_id, username, password, email, nama_lengkap, status) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insertUser);
        mysqli_stmt_bind_param($stmt, 'isssss', $roleId, $formData['username'], $hashedPassword, 
                              $formData['email'], $formData['nama_lengkap'], $formData['status']);
        
        if (mysqli_stmt_execute($stmt)) {
            $userId = mysqli_insert_id($conn);
            
            // If dosen, insert to dosen table
            if ($formData['role'] === ROLE_DOSEN && isset($_POST['nip'])) {
                $nip = clean($_POST['nip']);
                $mataKuliahUtama = clean($_POST['mata_kuliah_utama']);
                
                $insertDosen = "INSERT INTO dosen (user_id, nip, mata_kuliah_utama) VALUES (?, ?, ?)";
                $stmtDosen = mysqli_prepare($conn, $insertDosen);
                mysqli_stmt_bind_param($stmtDosen, 'iss', $userId, $nip, $mataKuliahUtama);
                mysqli_stmt_execute($stmtDosen);
            }
            
            // If mahasiswa, insert to mahasiswa table
            if ($formData['role'] === ROLE_MAHASISWA && isset($_POST['nim'])) {
                $nim = clean($_POST['nim']);
                $jurusan = clean($_POST['jurusan']);
                $angkatan = intval($_POST['angkatan']);
                
                $insertMhs = "INSERT INTO mahasiswa (user_id, nim, jurusan, angkatan) VALUES (?, ?, ?, ?)";
                $stmtMhs = mysqli_prepare($conn, $insertMhs);
                mysqli_stmt_bind_param($stmtMhs, 'issi', $userId, $nim, $jurusan, $angkatan);
                mysqli_stmt_execute($stmtMhs);
                
                $mahasiswaId = mysqli_insert_id($conn);
                
                // Assign to selected classes
                if (isset($_POST['kelas_ids']) && is_array($_POST['kelas_ids'])) {
                    foreach ($_POST['kelas_ids'] as $kelasId) {
                        $insertKelas = "INSERT INTO kelas_mahasiswa (kelas_id, mahasiswa_id) VALUES (?, ?)";
                        $stmtKelas = mysqli_prepare($conn, $insertKelas);
                        mysqli_stmt_bind_param($stmtKelas, 'ii', $kelasId, $mahasiswaId);
                        mysqli_stmt_execute($stmtKelas);
                    }
                }
            }
            
            // Log activity
            $logAction = 'create_user';
            $logDesc = 'Admin membuat user baru: ' . $formData['username'];
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
            
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                        VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $currentUserId = getUserId();
            mysqli_stmt_bind_param($logStmt, 'issss', $currentUserId, $logAction, $logDesc, $ipAddress, $userAgent);
            mysqli_stmt_execute($logStmt);
            
            setFlash(FLASH_SUCCESS, 'User berhasil ditambahkan!');
            redirect('/modules/admin/users/index.php');
        } else {
            $errors[] = 'Gagal menambahkan user: ' . mysqli_error($conn);
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
include '../../../includes/sidebar.php'; // TAMBAHKAN INI
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8"> <!-- TAMBAHKAN lg:ml-64 -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/users/index.php" class="hover:text-blue-600">Users</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Tambah User</span>
        </div>

        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Tambah User Baru</h1>
            <p class="text-gray-600 mt-2">Buat akun pengguna baru</p>
        </div>

        <!-- Errors -->
        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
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

        <!-- Form -->
        <div class="bg-white rounded-xl shadow-md p-8">
            <form method="POST" action="" id="userForm">
                <!-- Role -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Role <span class="text-red-500">*</span>
                    </label>
                    <select name="role" id="role" required onchange="toggleRoleFields()"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Role --</option>
                        <option value="admin" <?= ($formData['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="dosen" <?= ($formData['role'] ?? '') === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                        <option value="mahasiswa" <?= ($formData['role'] ?? '') === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                    </select>
                </div>

                <!-- Username -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Username <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="username" required 
                        value="<?= $formData['username'] ?? '' ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Minimal 3 karakter, tanpa spasi</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required 
                            value="<?= $formData['email'] ?? '' ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" required 
                            value="<?= $formData['nama_lengkap'] ?? '' ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Password -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Password <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password" required 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter</p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Konfirmasi Password <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password_confirm" required 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- Dosen Fields -->
                <div id="dosenFields" class="hidden mb-6">
                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Dosen</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">NIP</label>
                                <input type="text" name="nip" 
                                    value="<?= $_POST['nip'] ?? '' ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Mata Kuliah Utama</label>
                                <input type="text" name="mata_kuliah_utama" 
                                    value="<?= $_POST['mata_kuliah_utama'] ?? '' ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mahasiswa Fields -->
                <div id="mahasiswaFields" class="hidden mb-6">
                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Data Mahasiswa</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">NIM</label>
                                <input type="text" name="nim" 
                                    value="<?= $_POST['nim'] ?? '' ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Jurusan</label>
                                <input type="text" name="jurusan" 
                                    value="<?= $_POST['jurusan'] ?? '' ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Angkatan</label>
                                <input type="number" name="angkatan" min="2000" max="2099"
                                    value="<?= $_POST['angkatan'] ?? date('Y') ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="aktif" <?= ($formData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= ($formData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                       class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                        <i class="fas fa-arrow-left mr-2"></i>Kembali
                    </a>
                    <button type="submit" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition shadow-lg">
                        <i class="fas fa-save mr-2"></i>Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleRoleFields() {
    const role = document.getElementById('role').value;
    const dosenFields = document.getElementById('dosenFields');
    const mahasiswaFields = document.getElementById('mahasiswaFields');
    
    // Hide all
    dosenFields.classList.add('hidden');
    mahasiswaFields.classList.add('hidden');
    
    // Show based on role
    if (role === 'dosen') {
        dosenFields.classList.remove('hidden');
    } else if (role === 'mahasiswa') {
        mahasiswaFields.classList.remove('hidden');
    }
}

// Call on load if role is already selected
document.addEventListener('DOMContentLoaded', function() {
    toggleRoleFields();
    
    // Preserve form data on role-specific fields after form submission with errors
    const role = document.getElementById('role').value;
    if (role === 'dosen' || role === 'mahasiswa') {
        toggleRoleFields();
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>