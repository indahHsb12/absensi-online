<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Tambah Mata Kuliah - Admin';

$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'kode_mk' => clean($_POST['kode_mk']),
        'nama_mk' => clean($_POST['nama_mk']),
        'sks' => intval($_POST['sks']),
        'semester' => !empty($_POST['semester']) ? intval($_POST['semester']) : null
    ];
    
    // Validation
    if (!validateRequired($formData['kode_mk'])) {
        $errors[] = 'Kode mata kuliah harus diisi';
    }
    
    if (!validateRequired($formData['nama_mk'])) {
        $errors[] = 'Nama mata kuliah harus diisi';
    }
    
    if (!validateNumber($formData['sks']) || $formData['sks'] < 1 || $formData['sks'] > 6) {
        $errors[] = 'SKS harus antara 1-6';
    }
    
    // Check uniqueness
    $checkQuery = "SELECT id FROM mata_kuliah WHERE kode_mk = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, 's', $formData['kode_mk']);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'Kode mata kuliah sudah digunakan';
    }
    
    if (empty($errors)) {
        $insertQuery = "INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insertQuery);
        mysqli_stmt_bind_param($stmt, 'ssii', $formData['kode_mk'], $formData['nama_mk'], $formData['sks'], $formData['semester']);
        
        if (mysqli_stmt_execute($stmt)) {
            // Log
            $logAction = 'create_mata_kuliah';
            $logDesc = 'Admin menambah mata kuliah: ' . $formData['kode_mk'];
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $userId = getUserId();
            $ip = $_SERVER['REMOTE_ADDR'];
            $ua = $_SERVER['HTTP_USER_AGENT'];
            mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
            mysqli_stmt_execute($logStmt);
            
            setFlash(FLASH_SUCCESS, 'Mata kuliah berhasil ditambahkan!');
            redirect('/modules/admin/mata-kuliah/index.php');
        } else {
            $errors[] = 'Gagal menambahkan: ' . mysqli_error($conn);
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" class="hover:text-blue-600">Mata Kuliah</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Tambah</span>
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Tambah Mata Kuliah</h1>
            <p class="text-gray-600 mt-2">Buat data mata kuliah baru</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <div class="ml-3">
                    <ul class="text-sm text-red-700 list-disc list-inside">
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
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Kode Mata Kuliah <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="kode_mk" required 
                        value="<?= $formData['kode_mk'] ?? '' ?>"
                        placeholder="Contoh: IF101"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Nama Mata Kuliah <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_mk" required 
                        value="<?= $formData['nama_mk'] ?? '' ?>"
                        placeholder="Contoh: Algoritma dan Pemrograman"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            SKS <span class="text-red-500">*</span>
                        </label>
                        <select name="sks" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                            <option value="<?= $i ?>" <?= ($formData['sks'] ?? 3) == $i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Semester (Opsional)
                        </label>
                        <select name="semester"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Semester --</option>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?= $i ?>" <?= ($formData['semester'] ?? '') == $i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-4 pt-6 border-t">
                    <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" 
                       class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                        Batal
                    </a>
                    <button type="submit" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition shadow-lg">
                        <i class="fas fa-save mr-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>