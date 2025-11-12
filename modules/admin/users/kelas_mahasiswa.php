<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Kelola Kelas Mahasiswa - Admin';

$mahasiswaId = isset($_GET['mahasiswa_id']) ? intval($_GET['mahasiswa_id']) : 0;

// Get mahasiswa data
$mhsQuery = "SELECT m.*, u.nama_lengkap, u.username 
             FROM mahasiswa m 
             JOIN users u ON m.user_id = u.id 
             WHERE m.id = ?";
$stmt = mysqli_prepare($conn, $mhsQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$mahasiswa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mahasiswa) {
    redirect('/modules/admin/users/index.php');
}

// Process add kelas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kelas_id'])) {
    $kelasId = intval($_POST['kelas_id']);
    
    // Check if already enrolled
    $checkQuery = "SELECT id FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
    mysqli_stmt_execute($stmt);
    
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
        $insertQuery = "INSERT INTO kelas_mahasiswa (kelas_id, mahasiswa_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $insertQuery);
        mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlash(FLASH_SUCCESS, 'Mahasiswa berhasil ditambahkan ke kelas!');
        } else {
            setFlash(FLASH_ERROR, 'Gagal menambahkan ke kelas');
        }
    } else {
        setFlash(FLASH_ERROR, 'Mahasiswa sudah terdaftar di kelas ini');
    }
}

// Process remove kelas
if (isset($_GET['remove_kelas'])) {
    $kelasId = intval($_GET['remove_kelas']);
    
    $deleteQuery = "DELETE FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
    
    if (mysqli_stmt_execute($stmt)) {
        setFlash(FLASH_SUCCESS, 'Mahasiswa berhasil dihapus dari kelas!');
    } else {
        setFlash(FLASH_ERROR, 'Gagal menghapus dari kelas');
    }
}

// Get current kelas
$currentKelasQuery = "SELECT k.*, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
                      FROM kelas_mahasiswa km
                      JOIN kelas k ON km.kelas_id = k.id
                      JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                      JOIN dosen d ON k.dosen_id = d.id
                      JOIN users u ON d.user_id = u.id
                      WHERE km.mahasiswa_id = ?
                      ORDER BY mk.nama_mk, k.nama_kelas";
$stmt = mysqli_prepare($conn, $currentKelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$currentKelas = mysqli_stmt_get_result($stmt);

// Get available kelas (not enrolled yet)
$availableKelasQuery = "SELECT k.*, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
                        FROM kelas k
                        JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                        JOIN dosen d ON k.dosen_id = d.id
                        JOIN users u ON d.user_id = u.id
                        WHERE k.id NOT IN (
                            SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?
                        )
                        ORDER BY mk.nama_mk, k.nama_kelas";
$stmt = mysqli_prepare($conn, $availableKelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$availableKelas = mysqli_stmt_get_result($stmt);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/users/index.php" class="hover:text-blue-600">Users</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Kelola Kelas</span>
        </div>

        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Kelola Kelas Mahasiswa</h1>
                    <p class="text-gray-600 mt-2">
                        <?= $mahasiswa['nama_lengkap'] ?> (<?= $mahasiswa['nim'] ?>)
                    </p>
                </div>
                <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                   class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium">
                    Kembali
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($flash = getFlash()): ?>
        <div class="bg-<?= $flash['type'] === 'success' ? 'green' : 'red' ?>-50 border-l-4 border-<?= $flash['type'] === 'success' ? 'green' : 'red' ?>-500 p-4 mb-6">
            <div class="flex">
                <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> text-<?= $flash['type'] === 'success' ? 'green' : 'red' ?>-500"></i>
                <p class="ml-3 text-<?= $flash['type'] === 'success' ? 'green' : 'red' ?>-700"><?= $flash['message'] ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Current Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-chalkboard-teacher mr-2 text-blue-600"></i>
                    Kelas yang Diikuti
                </h3>
                
                <?php if (mysqli_num_rows($currentKelas) > 0): ?>
                    <div class="space-y-3">
                        <?php while ($kelas = mysqli_fetch_assoc($currentKelas)): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-900"><?= $kelas['nama_mk'] ?></h4>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Kelas: <?= $kelas['nama_kelas'] ?> | 
                                        Kode: <?= $kelas['kode_mk'] ?>
                                    </p>
                                    <p class="text-sm text-gray-500 mt-1">
                                        Dosen: <?= $kelas['nama_dosen'] ?>
                                    </p>
                                    <p class="text-xs text-gray-400 mt-2">
                                        <?= $kelas['tahun_ajaran'] ?> - <?= ucfirst($kelas['semester']) ?>
                                    </p>
                                </div>
                                <a href="?mahasiswa_id=<?= $mahasiswaId ?>&remove_kelas=<?= $kelas['id'] ?>" 
                                   onclick="return confirm('Hapus mahasiswa dari kelas <?= $kelas['nama_kelas'] ?>?')"
                                   class="ml-4 text-red-600 hover:text-red-800" title="Hapus dari kelas">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-3"></i>
                        <p>Belum mengikuti kelas</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Add Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-plus-circle mr-2 text-green-600"></i>
                    Tambah ke Kelas
                </h3>
                
                <?php if (mysqli_num_rows($availableKelas) > 0): ?>
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Pilih Kelas
                            </label>
                            <select name="kelas_id" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Pilih Kelas --</option>
                                <?php while ($kelas = mysqli_fetch_assoc($availableKelas)): ?>
                                <option value="<?= $kelas['id'] ?>">
                                    <?= $kelas['nama_mk'] ?> (<?= $kelas['kode_mk'] ?>) - 
                                    <?= $kelas['nama_kelas'] ?> - 
                                    <?= $kelas['nama_dosen'] ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" 
                            class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg font-semibold">
                            <i class="fas fa-user-plus mr-2"></i>Tambah ke Kelas
                        </button>
                    </form>
                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-check-circle text-4xl mb-3 text-green-500"></i>
                        <p>Mahasiswa sudah terdaftar di semua kelas</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jadwal Mahasiswa -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-calendar-alt mr-2 text-purple-600"></i>
                Jadwal Perkuliahan
            </h3>
            
            <?php
            // Get jadwal for this mahasiswa
            $jadwalQuery = "SELECT j.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
                           FROM jadwal j
                           JOIN kelas k ON j.kelas_id = k.id
                           JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                           JOIN dosen d ON k.dosen_id = d.id
                           JOIN users u ON d.user_id = u.id
                           WHERE k.id IN (
                               SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?
                           )
                           ORDER BY 
                               FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'),
                               j.jam_mulai";
            $stmt = mysqli_prepare($conn, $jadwalQuery);
            mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
            mysqli_stmt_execute($stmt);
            $jadwalList = mysqli_stmt_get_result($stmt);
            ?>
            
            <?php if (mysqli_num_rows($jadwalList) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hari</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jam</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ruangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($jadwal = mysqli_fetch_assoc($jadwalList)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= $jadwal['hari'] ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    <?= substr($jadwal['jam_mulai'], 0, 5) ?> - <?= substr($jadwal['jam_selesai'], 0, 5) ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="font-medium text-gray-900"><?= $jadwal['nama_mk'] ?></div>
                                    <div class="text-gray-500 text-xs"><?= $jadwal['kode_mk'] ?></div>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?= $jadwal['nama_kelas'] ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?= $jadwal['nama_dosen'] ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?= $jadwal['ruangan'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-calendar-times text-4xl mb-3"></i>
                    <p>Belum ada jadwal perkuliahan</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>