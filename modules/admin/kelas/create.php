<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Tambah Kelas - Admin';

$errors = [];
$formData = [];

// Get mata kuliah list
$mkList = mysqli_query($conn, "SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC");

// Get dosen list
$dosenList = mysqli_query($conn, "SELECT d.id, u.nama_lengkap, d.nip FROM dosen d JOIN users u ON d.user_id = u.id WHERE u.status = 'aktif' ORDER BY u.nama_lengkap ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'nama_kelas' => clean($_POST['nama_kelas']),
        'mata_kuliah_id' => intval($_POST['mata_kuliah_id']),
        'dosen_id' => intval($_POST['dosen_id']),
        'tahun_ajaran' => clean($_POST['tahun_ajaran']),
        'semester' => clean($_POST['semester'])
    ];
    
    // Validation
    if (!validateRequired($formData['nama_kelas'])) {
        $errors[] = 'Nama kelas harus diisi';
    }
    
    if (!validateNumber($formData['mata_kuliah_id']) || $formData['mata_kuliah_id'] < 1) {
        $errors[] = 'Mata kuliah harus dipilih';
    }
    
    if (!validateNumber($formData['dosen_id']) || $formData['dosen_id'] < 1) {
        $errors[] = 'Dosen harus dipilih';
    }
    
    if (!validateRequired($formData['tahun_ajaran'])) {
        $errors[] = 'Tahun ajaran harus diisi';
    }
    
    if (!validateRequired($formData['semester'])) {
        $errors[] = 'Semester harus dipilih';
    }
    
    if (empty($errors)) {
        $insertQuery = "INSERT INTO kelas (nama_kelas, mata_kuliah_id, dosen_id, tahun_ajaran, semester) 
                       VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insertQuery);
        mysqli_stmt_bind_param($stmt, 'siiis', 
            $formData['nama_kelas'], 
            $formData['mata_kuliah_id'], 
            $formData['dosen_id'], 
            $formData['tahun_ajaran'], 
            $formData['semester']
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $kelasId = mysqli_insert_id($conn);
            
            // Log
            $logAction = 'create_kelas';
            $logDesc = 'Admin menambah kelas: ' . $formData['nama_kelas'];
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $userId = getUserId();
            $ip = $_SERVER['REMOTE_ADDR'];
            $ua = $_SERVER['HTTP_USER_AGENT'];
            mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
            mysqli_stmt_execute($logStmt);
            
            setFlash(FLASH_SUCCESS, 'Kelas berhasil ditambahkan!');
            redirect('/modules/admin/kelas/index.php');
        } else {
            $errors[] = 'Gagal menambahkan: ' . mysqli_error($conn);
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
            <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" class="hover:text-blue-600">Kelas</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Tambah</span>
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Tambah Kelas</h1>
            <p class="text-gray-600 mt-2">Buat kelas perkuliahan baru</p>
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
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Mata Kuliah <span class="text-red-500">*</span>
                        </label>
                        <select name="mata_kuliah_id" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <?php while ($mk = mysqli_fetch_assoc($mkList)): ?>
                            <option value="<?= $mk['id'] ?>" <?= ($formData['mata_kuliah_id'] ?? '') == $mk['id'] ? 'selected' : '' ?>>
                                <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nama Kelas <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_kelas" required 
                            value="<?= $formData['nama_kelas'] ?? '' ?>"
                            placeholder="Contoh: A, B, Reguler, Karyawan"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Dosen Pengampu <span class="text-red-500">*</span>
                    </label>
                    <select name="dosen_id" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Dosen --</option>
                        <?php while ($dosen = mysqli_fetch_assoc($dosenList)): ?>
                        <option value="<?= $dosen['id'] ?>" <?= ($formData['dosen_id'] ?? '') == $dosen['id'] ? 'selected' : '' ?>>
                            <?= $dosen['nama_lengkap'] ?> (<?= $dosen['nip'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Tahun Ajaran <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="tahun_ajaran" required 
                            value="<?= $formData['tahun_ajaran'] ?? date('Y') . '/' . (date('Y') + 1) ?>"
                            placeholder="2024/2025"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Semester <span class="text-red-500">*</span>
                        </label>
                        <select name="semester" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Semester --</option>
                            <option value="ganjil" <?= ($formData['semester'] ?? '') === 'ganjil' ? 'selected' : '' ?>>Ganjil</option>
                            <option value="genap" <?= ($formData['semester'] ?? '') === 'genap' ? 'selected' : '' ?>>Genap</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-4 pt-6 border-t">
                    <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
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