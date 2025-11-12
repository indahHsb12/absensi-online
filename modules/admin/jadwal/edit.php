<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Edit Jadwal - Admin';

$jadwalId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$errors = [];

// Get jadwal data
$jadwalQuery = "SELECT j.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, mk.sks,
               u.nama_lengkap as nama_dosen, k.dosen_id
               FROM jadwal j
               JOIN kelas k ON j.kelas_id = k.id
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               JOIN dosen d ON k.dosen_id = d.id
               JOIN users u ON d.user_id = u.id
               WHERE j.id = ?";
$stmt = mysqli_prepare($conn, $jadwalQuery);
mysqli_stmt_bind_param($stmt, 'i', $jadwalId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    redirect('/modules/admin/jadwal/index.php');
}

$jadwalData = mysqli_fetch_assoc($result);

// Get kelas list
$kelasQuery = "SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks,
               u.nama_lengkap as nama_dosen
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               JOIN dosen d ON k.dosen_id = d.id
               JOIN users u ON d.user_id = u.id
               ORDER BY mk.nama_mk ASC, k.nama_kelas ASC";
$kelasList = mysqli_query($conn, $kelasQuery);

// Hari list
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'kelas_id' => intval($_POST['kelas_id']),
        'hari' => clean($_POST['hari']),
        'jam_mulai' => clean($_POST['jam_mulai']),
        'jam_selesai' => clean($_POST['jam_selesai']),
        'ruangan' => clean($_POST['ruangan'])
    ];
    
    // Validation
    if (!validateRequired($formData['kelas_id']) || $formData['kelas_id'] < 1) {
        $errors[] = 'Kelas harus dipilih';
    }
    
    if (!validateRequired($formData['hari'])) {
        $errors[] = 'Hari harus dipilih';
    } elseif (!in_array($formData['hari'], $hariList)) {
        $errors[] = 'Hari tidak valid';
    }
    
    if (!validateRequired($formData['jam_mulai'])) {
        $errors[] = 'Jam mulai harus diisi';
    } elseif (!validateTime($formData['jam_mulai'])) {
        $errors[] = 'Format jam mulai tidak valid';
    }
    
    if (!validateRequired($formData['jam_selesai'])) {
        $errors[] = 'Jam selesai harus diisi';
    } elseif (!validateTime($formData['jam_selesai'])) {
        $errors[] = 'Format jam selesai tidak valid';
    }
    
    // Check time conflict (exclude current jadwal)
    if (empty($errors)) {
        $conflictQuery = "SELECT j.id FROM jadwal j 
                         WHERE j.kelas_id = ? 
                         AND j.hari = ? 
                         AND j.id != ?
                         AND ((j.jam_mulai <= ? AND j.jam_selesai > ?) 
                         OR (j.jam_mulai < ? AND j.jam_selesai >= ?)
                         OR (j.jam_mulai >= ? AND j.jam_selesai <= ?))";
        $stmt = mysqli_prepare($conn, $conflictQuery);
        mysqli_stmt_bind_param($stmt, 'issssssss', 
            $formData['kelas_id'], $formData['hari'], $jadwalId,
            $formData['jam_mulai'], $formData['jam_mulai'],
            $formData['jam_selesai'], $formData['jam_selesai'],
            $formData['jam_mulai'], $formData['jam_selesai']
        );
        mysqli_stmt_execute($stmt);
        
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $errors[] = 'Konflik jadwal: Kelas sudah memiliki jadwal pada waktu tersebut';
        }
    }
    
    // Check if start time is before end time
    if (empty($errors) && strtotime($formData['jam_mulai']) >= strtotime($formData['jam_selesai'])) {
        $errors[] = 'Jam mulai harus sebelum jam selesai';
    }
    
    // If no errors, update
    if (empty($errors)) {
        $updateQuery = "UPDATE jadwal SET 
                       kelas_id = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruangan = ?
                       WHERE id = ?";
        $stmt = mysqli_prepare($conn, $updateQuery);
        mysqli_stmt_bind_param($stmt, 'issssi', 
            $formData['kelas_id'], 
            $formData['hari'], 
            $formData['jam_mulai'], 
            $formData['jam_selesai'], 
            $formData['ruangan'],
            $jadwalId
        );
        
        if (mysqli_stmt_execute($stmt)) {
            // Log activity
            $logAction = 'update_jadwal';
            $logDesc = 'Admin mengupdate jadwal - ID: ' . $jadwalId;
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
            
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                        VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $userId = getUserId();
            mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
            mysqli_stmt_execute($logStmt);
            
            setFlash(FLASH_SUCCESS, 'Jadwal berhasil diupdate!');
            redirect('/modules/admin/jadwal/index.php');
        } else {
            $errors[] = 'Gagal mengupdate jadwal: ' . mysqli_error($conn);
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/jadwal/index.php" class="hover:text-blue-600">Jadwal</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Edit Jadwal</span>
        </div>

        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Edit Jadwal</h1>
            <p class="text-gray-600 mt-2">Update jadwal perkuliahan</p>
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
            <form method="POST" action="" id="form-jadwal">
                <!-- Info Box -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500"></i>
                        </div>
                        <div class="ml-3 text-sm text-blue-700">
                            <p><strong>Jadwal Saat Ini:</strong> <?= $jadwalData['nama_mk'] ?> - <?= $jadwalData['nama_kelas'] ?></p>
                            <p><strong>Dosen:</strong> <?= $jadwalData['nama_dosen'] ?></p>
                        </div>
                    </div>
                </div>

                <!-- Pilih Kelas -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Pilih Kelas <span class="text-red-500">*</span>
                    </label>
                    <select name="kelas_id" id="kelas_id" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Pilih Kelas --</option>
                        <?php 
                        mysqli_data_seek($kelasList, 0);
                        while ($kelas = mysqli_fetch_assoc($kelasList)): 
                        ?>
                        <option value="<?= $kelas['id'] ?>" <?= ($jadwalData['kelas_id'] == $kelas['id'] || ($_POST['kelas_id'] ?? '') == $kelas['id']) ? 'selected' : '' ?>>
                            <?= $kelas['nama_mk'] ?> (<?= $kelas['kode_mk'] ?>) - <?= $kelas['nama_kelas'] ?> 
                            - Dosen: <?= $kelas['nama_dosen'] ?> (<?= $kelas['sks'] ?> SKS)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Hari -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Hari <span class="text-red-500">*</span>
                        </label>
                        <select name="hari" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Hari --</option>
                            <?php foreach ($hariList as $hari): ?>
                            <option value="<?= $hari ?>" <?= ($jadwalData['hari'] == $hari || ($_POST['hari'] ?? '') == $hari) ? 'selected' : '' ?>>
                                <?= $hari ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Ruangan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Ruangan
                        </label>
                        <input type="text" name="ruangan" 
                            value="<?= $_POST['ruangan'] ?? $jadwalData['ruangan'] ?>"
                            placeholder="Contoh: Lab A301, Ruang 101"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Jam Mulai -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Jam Mulai <span class="text-red-500">*</span>
                        </label>
                        <input type="time" name="jam_mulai" required
                            value="<?= $_POST['jam_mulai'] ?? substr($jadwalData['jam_mulai'], 0, 5) ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Jam Selesai -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Jam Selesai <span class="text-red-500">*</span>
                        </label>
                        <input type="time" name="jam_selesai" required
                            value="<?= $_POST['jam_selesai'] ?? substr($jadwalData['jam_selesai'], 0, 5) ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex items-center justify-end space-x-4">
                    <a href="<?= BASE_URL ?>/modules/admin/jadwal/index.php" 
                       class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                        Batal
                    </a>
                    <button type="submit" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition shadow-lg">
                        <i class="fas fa-save mr-2"></i>
                        Update Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-set end time based on start time (default 1.5 hours later)
document.querySelector('input[name="jam_mulai"]').addEventListener('change', function() {
    const startTime = this.value;
    if (startTime) {
        const start = new Date(`2000-01-01T${startTime}`);
        const end = new Date(start.getTime() + 90 * 60 * 1000); // Add 1.5 hours
        const endTime = end.toTimeString().slice(0, 5);
        document.querySelector('input[name="jam_selesai"]').value = endTime;
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>