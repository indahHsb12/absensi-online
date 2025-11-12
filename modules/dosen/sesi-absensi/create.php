<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

// Require dosen role
requireRole(ROLE_DOSEN);

$pageTitle = 'Buat Sesi Absensi - Absensi Online';

// Get dosen ID
$userId = getUserId();
$dosenQuery = "SELECT * FROM dosen WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $dosenQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosenId = $dosenData['id'];

$errors = [];
$success = false;

// Get kelas list
$kelasQuery = "SELECT k.*, mk.nama_mk, mk.kode_mk,
               (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = k.id) as jumlah_mahasiswa
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE k.dosen_id = ?
               ORDER BY mk.nama_mk ASC";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_stmt_get_result($stmt);

// Get jadwal for selected kelas
$selectedKelas = isset($_GET['kelas_id']) ? intval($_GET['kelas_id']) : (isset($_POST['kelas_id']) ? intval($_POST['kelas_id']) : null);
$jadwalList = null;

if ($selectedKelas) {
    $jadwalQuery = "SELECT * FROM jadwal WHERE kelas_id = ? ORDER BY hari, jam_mulai ASC";
    $stmt = mysqli_prepare($conn, $jadwalQuery);
    mysqli_stmt_bind_param($stmt, 'i', $selectedKelas);
    mysqli_stmt_execute($stmt);
    $jadwalList = mysqli_stmt_get_result($stmt);
}

// Initialize form values with default values
$formValues = [
    'tanggal' => date('Y-m-d'),
    'jam_buka' => date('H:i'),
    'materi' => '',
    'kelas_id' => $selectedKelas,
    'jadwal_id' => null
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form values with proper validation
    $formValues['kelas_id'] = isset($_POST['kelas_id']) ? intval($_POST['kelas_id']) : null;
    $formValues['jadwal_id'] = !empty($_POST['jadwal_id']) ? intval($_POST['jadwal_id']) : null;
    $formValues['tanggal'] = isset($_POST['tanggal']) ? clean($_POST['tanggal']) : date('Y-m-d');
    $formValues['jam_buka'] = isset($_POST['jam_buka']) ? clean($_POST['jam_buka']) : date('H:i');
    $formValues['materi'] = isset($_POST['materi']) ? clean($_POST['materi']) : '';
    
    $kelasId = $formValues['kelas_id'];
    $jadwalId = $formValues['jadwal_id'];
    $tanggal = $formValues['tanggal'];
    $jamBuka = $formValues['jam_buka'];
    $materi = $formValues['materi'];
    
    // Validation
    if (!validateRequired($kelasId)) {
        $errors[] = 'Kelas harus dipilih';
    }
    
    if (!validateRequired($tanggal)) {
        $errors[] = 'Tanggal harus diisi';
    } elseif (!validateDate($tanggal)) {
        $errors[] = 'Format tanggal tidak valid';
    }
    
    if (!validateRequired($jamBuka)) {
        $errors[] = 'Jam buka harus diisi';
    } elseif (!validateTime($jamBuka)) {
        $errors[] = 'Format jam tidak valid';
    }
    
    // Check if kelas belongs to dosen
    $checkQuery = "SELECT id FROM kelas WHERE id = ? AND dosen_id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $dosenId);
    mysqli_stmt_execute($stmt);
    $checkResult = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($checkResult) == 0) {
        $errors[] = 'Kelas tidak valid';
    }
    
    // Check if sesi already exists for this class and date
    $dupQuery = "SELECT id FROM sesi_absensi WHERE kelas_id = ? AND tanggal = ? AND status_sesi = 'buka'";
    $stmt = mysqli_prepare($conn, $dupQuery);
    mysqli_stmt_bind_param($stmt, 'is', $kelasId, $tanggal);
    mysqli_stmt_execute($stmt);
    $dupResult = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($dupResult) > 0) {
        $errors[] = 'Sesi absensi untuk kelas ini pada tanggal tersebut sudah ada dan masih buka';
    }
    
    // If no errors, insert
    if (empty($errors)) {
        $insertQuery = "INSERT INTO sesi_absensi 
                       (kelas_id, jadwal_id, dosen_id, tanggal, jam_buka, materi, status_sesi) 
                       VALUES (?, ?, ?, ?, ?, ?, 'buka')";
        $stmt = mysqli_prepare($conn, $insertQuery);
        mysqli_stmt_bind_param($stmt, 'iiisss', $kelasId, $jadwalId, $dosenId, $tanggal, $jamBuka, $materi);
        
        if (mysqli_stmt_execute($stmt)) {
            $sesiId = mysqli_insert_id($conn);
            
            // Log activity
            $logAction = 'create_sesi_absensi';
            $logDesc = 'Dosen membuat sesi absensi baru - ID: ' . $sesiId;
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
            
            $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
                        VALUES (?, ?, ?, ?, ?)";
            $logStmt = mysqli_prepare($conn, $logQuery);
            mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
            mysqli_stmt_execute($logStmt);
            
            $success = true;
            setFlash(FLASH_SUCCESS, 'Sesi absensi berhasil dibuat!');
            
            // Redirect to detail page
            header("Location: " . BASE_URL . "/modules/dosen/sesi-absensi/detail.php?id=" . $sesiId);
            exit;
        } else {
            $errors[] = 'Gagal membuat sesi absensi: ' . mysqli_error($conn);
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex items-center text-sm text-gray-600 mb-4">
                <a href="<?= BASE_URL ?>/modules/dosen/index.php" class="hover:text-blue-600">Dashboard</a>
                <i class="fas fa-chevron-right mx-2 text-xs"></i>
                <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" class="hover:text-blue-600">Sesi Absensi</a>
                <i class="fas fa-chevron-right mx-2 text-xs"></i>
                <span class="text-gray-900">Buat Sesi Baru</span>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">Buat Sesi Absensi Baru</h1>
            <p class="text-gray-600 mt-2">Buka sesi absensi untuk kelas Anda</p>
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
            <form method="POST" action="" id="form-sesi">
                <!-- Pilih Kelas -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Pilih Kelas <span class="text-red-500">*</span>
                    </label>
                    <select name="kelas_id" id="kelas_id" required onchange="this.form.submit()"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Pilih Kelas --</option>
                        <?php 
                        // Reset pointer untuk mysqli_result
                        mysqli_data_seek($kelasList, 0);
                        while ($kelas = mysqli_fetch_assoc($kelasList)): 
                        ?>
                        <option value="<?= $kelas['id'] ?>" <?= $formValues['kelas_id'] == $kelas['id'] ? 'selected' : '' ?>>
                            <?= $kelas['nama_mk'] ?> (<?= $kelas['kode_mk'] ?>) - <?= $kelas['nama_kelas'] ?> 
                            (<?= $kelas['jumlah_mahasiswa'] ?> mahasiswa)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <?php if ($formValues['kelas_id']): ?>
                <!-- Pilih Jadwal (Optional) -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Pilih Jadwal (Opsional)
                    </label>
                    <select name="jadwal_id" id="jadwal_id"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Pilih Jadwal atau Kosongkan --</option>
                        <?php if ($jadwalList && mysqli_num_rows($jadwalList) > 0): ?>
                            <?php while ($jadwal = mysqli_fetch_assoc($jadwalList)): ?>
                            <option value="<?= $jadwal['id'] ?>" 
                                data-jam="<?= substr($jadwal['jam_mulai'], 0, 5) ?>"
                                <?= $formValues['jadwal_id'] == $jadwal['id'] ? 'selected' : '' ?>>
                                <?= $jadwal['hari'] ?> | 
                                <?= substr($jadwal['jam_mulai'], 0, 5) ?> - <?= substr($jadwal['jam_selesai'], 0, 5) ?> | 
                                <?= $jadwal['ruangan'] ?>
                            </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="">Tidak ada jadwal tersedia</option>
                        <?php endif; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        Jika dipilih, jam buka akan otomatis terisi sesuai jadwal
                    </p>
                </div>

                <!-- Tanggal -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Tanggal <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="tanggal" id="tanggal" required
                        value="<?= $formValues['tanggal'] ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- Jam Buka -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Jam Buka <span class="text-red-500">*</span>
                    </label>
                    <input type="time" name="jam_buka" id="jam_buka" required
                        value="<?= $formValues['jam_buka'] ?>"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Waktu mulai sesi absensi dibuka
                    </p>
                </div>

                <!-- Materi -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Materi Perkuliahan
                    </label>
                    <textarea name="materi" rows="3"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Contoh: Pengenalan Algoritma dan Pemrograman"><?= $formValues['materi'] ?></textarea>
                </div>

                <!-- Info Box -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                Setelah sesi dibuat, mahasiswa dapat melakukan absensi. 
                                Jangan lupa untuk menutup sesi setelah perkuliahan selesai.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex items-center justify-end space-x-4">
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" 
                       class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                        Batal
                    </a>
                    <button type="submit" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition shadow-lg">
                        <i class="fas fa-plus-circle mr-2"></i>
                        Buat Sesi Absensi
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-fill jam buka when jadwal is selected
document.getElementById('jadwal_id')?.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const jamMulai = selectedOption.getAttribute('data-jam');
    
    if (jamMulai) {
        document.getElementById('jam_buka').value = jamMulai;
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>