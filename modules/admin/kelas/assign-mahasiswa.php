<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Assign Mahasiswa ke Kelas - Admin';

$kelasId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get kelas data
$kelasQuery = "SELECT k.*, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               JOIN dosen d ON k.dosen_id = d.id
               JOIN users u ON d.user_id = u.id
               WHERE k.id = ?";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $kelasId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    redirect('/modules/admin/kelas/index.php');
}

$kelasData = mysqli_fetch_assoc($result);

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $mahasiswaIds = $_POST['mahasiswa_ids'] ?? [];
        
        if (!empty($mahasiswaIds)) {
            $success = 0;
            foreach ($mahasiswaIds as $mahasiswaId) {
                // Check if already exists
                $checkQuery = "SELECT id FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
                $stmt = mysqli_prepare($conn, $checkQuery);
                mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
                mysqli_stmt_execute($stmt);
                
                if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
                    $insertQuery = "INSERT INTO kelas_mahasiswa (kelas_id, mahasiswa_id) VALUES (?, ?)";
                    $stmt = mysqli_prepare($conn, $insertQuery);
                    mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
                    if (mysqli_stmt_execute($stmt)) {
                        $success++;
                    }
                }
            }
            
            setFlash(FLASH_SUCCESS, "$success mahasiswa berhasil ditambahkan ke kelas!");
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $kelasId);
            exit;
        }
    }
    
    if ($action === 'remove') {
        $mahasiswaId = intval($_POST['mahasiswa_id']);
        
        $deleteQuery = "DELETE FROM kelas_mahasiswa WHERE kelas_id = ? AND mahasiswa_id = ?";
        $stmt = mysqli_prepare($conn, $deleteQuery);
        mysqli_stmt_bind_param($stmt, 'ii', $kelasId, $mahasiswaId);
        
        if (mysqli_stmt_execute($stmt)) {
            setFlash(FLASH_SUCCESS, 'Mahasiswa berhasil dihapus dari kelas!');
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $kelasId);
            exit;
        }
    }
}

// Get mahasiswa yang sudah di kelas
$mahasiswaKelasQuery = "SELECT m.*, u.nama_lengkap, u.email
                        FROM kelas_mahasiswa km
                        JOIN mahasiswa m ON km.mahasiswa_id = m.id
                        JOIN users u ON m.user_id = u.id
                        WHERE km.kelas_id = ?
                        ORDER BY u.nama_lengkap ASC";
$stmt = mysqli_prepare($conn, $mahasiswaKelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $kelasId);
mysqli_stmt_execute($stmt);
$mahasiswaKelas = mysqli_stmt_get_result($stmt);

// Get mahasiswa yang belum di kelas
$mahasiswaBelumQuery = "SELECT m.*, u.nama_lengkap, u.email
                        FROM mahasiswa m
                        JOIN users u ON m.user_id = u.id
                        WHERE u.status = 'aktif'
                        AND m.id NOT IN (SELECT mahasiswa_id FROM kelas_mahasiswa WHERE kelas_id = ?)
                        ORDER BY u.nama_lengkap ASC";
$stmt = mysqli_prepare($conn, $mahasiswaBelumQuery);
mysqli_stmt_bind_param($stmt, 'i', $kelasId);
mysqli_stmt_execute($stmt);
$mahasiswaBelum = mysqli_stmt_get_result($stmt);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" class="hover:text-blue-600">Kelas</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Assign Mahasiswa</span>
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Assign Mahasiswa ke Kelas</h1>
            <div class="mt-4 bg-blue-50 border-l-4 border-blue-500 p-4">
                <div class="flex">
                    <i class="fas fa-info-circle text-blue-500"></i>
                    <div class="ml-3 text-sm text-blue-700">
                        <p><strong>Kelas:</strong> <?= $kelasData['nama_mk'] ?> (<?= $kelasData['kode_mk'] ?>) - <?= $kelasData['nama_kelas'] ?></p>
                        <p><strong>Dosen:</strong> <?= $kelasData['nama_dosen'] ?></p>
                        <p><strong>Tahun Ajaran:</strong> <?= $kelasData['tahun_ajaran'] ?> (<?= ucfirst($kelasData['semester']) ?>)</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($flash = getFlash()): ?>
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 alert-auto-hide">
            <div class="flex">
                <i class="fas fa-check-circle text-green-500"></i>
                <p class="ml-3 text-green-700"><?= $flash['message'] ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left: Tambah Mahasiswa -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-user-plus text-green-600 mr-2"></i>
                    Tambah Mahasiswa ke Kelas
                </h3>

                <?php if (mysqli_num_rows($mahasiswaBelum) > 0): ?>
                <form method="POST" action="" id="addForm">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-4">
                        <input type="text" id="searchAdd" placeholder="Cari nama atau NIM..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="max-h-96 overflow-y-auto border border-gray-200 rounded-lg">
                        <?php while ($mhs = mysqli_fetch_assoc($mahasiswaBelum)): ?>
                        <label class="flex items-center p-3 hover:bg-gray-50 cursor-pointer border-b search-item"
                               data-name="<?= strtolower($mhs['nama_lengkap']) ?>"
                               data-nim="<?= strtolower($mhs['nim']) ?>">
                            <input type="checkbox" name="mahasiswa_ids[]" value="<?= $mhs['id'] ?>"
                                class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900"><?= $mhs['nama_lengkap'] ?></p>
                                <p class="text-xs text-gray-500"><?= $mhs['nim'] ?> | <?= $mhs['email'] ?></p>
                            </div>
                        </label>
                        <?php endwhile; ?>
                    </div>

                    <button type="submit" 
                        class="w-full mt-4 bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg font-semibold transition">
                        <i class="fas fa-plus-circle mr-2"></i>Tambahkan yang Dipilih
                    </button>
                </form>
                <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-check-circle text-4xl mb-3"></i>
                    <p>Semua mahasiswa sudah terdaftar di kelas ini</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Daftar Mahasiswa di Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-users text-blue-600 mr-2"></i>
                    Mahasiswa di Kelas (<?= mysqli_num_rows($mahasiswaKelas) ?>)
                </h3>

                <?php if (mysqli_num_rows($mahasiswaKelas) > 0): ?>
                <div class="mb-4">
                    <input type="text" id="searchRemove" placeholder="Cari mahasiswa..."
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="max-h-96 overflow-y-auto space-y-2">
                    <?php while ($mhs = mysqli_fetch_assoc($mahasiswaKelas)): ?>
                    <div class="flex items-center justify-between p-3 border border-gray-200 rounded-lg hover:bg-gray-50 remove-item"
                         data-name="<?= strtolower($mhs['nama_lengkap']) ?>"
                         data-nim="<?= strtolower($mhs['nim']) ?>">
                        <div>
                            <p class="text-sm font-medium text-gray-900"><?= $mhs['nama_lengkap'] ?></p>
                            <p class="text-xs text-gray-500"><?= $mhs['nim'] ?> | <?= $mhs['email'] ?></p>
                        </div>
                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus mahasiswa dari kelas?')">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="mahasiswa_id" value="<?= $mhs['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800" title="Hapus">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        </form>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-user-slash text-4xl mb-3"></i>
                    <p>Belum ada mahasiswa di kelas ini</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
               class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg font-medium transition">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Daftar Kelas
            </a>
        </div>
    </div>
</div>

<script>
// Search functionality for add
document.getElementById('searchAdd')?.addEventListener('keyup', function() {
    const search = this.value.toLowerCase();
    document.querySelectorAll('#addForm .search-item').forEach(item => {
        const name = item.getAttribute('data-name');
        const nim = item.getAttribute('data-nim');
        if (name.includes(search) || nim.includes(search)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
});

// Search functionality for remove
document.getElementById('searchRemove')?.addEventListener('keyup', function() {
    const search = this.value.toLowerCase();
    document.querySelectorAll('.remove-item').forEach(item => {
        const name = item.getAttribute('data-name');
        const nim = item.getAttribute('data-nim');
        if (name.includes(search) || nim.includes(search)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
});
</script>

<?php include '../../../includes/footer.php'; ?>