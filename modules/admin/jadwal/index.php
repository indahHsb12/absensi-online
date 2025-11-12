<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Manajemen Jadwal - Admin';

// Filters
$filterKelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : null;
$filterHari = isset($_GET['hari']) ? clean($_GET['hari']) : null;
$search = isset($_GET['search']) ? clean($_GET['search']) : null;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$jadwalQuery = "SELECT j.*, k.nama_kelas, mk.kode_mk, mk.nama_mk, mk.sks,
               u.nama_lengkap as nama_dosen
               FROM jadwal j
               JOIN kelas k ON j.kelas_id = k.id
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               JOIN dosen d ON k.dosen_id = d.id
               JOIN users u ON d.user_id = u.id
               WHERE 1=1";

$params = [];
$types = '';

if ($filterKelas) {
    $jadwalQuery .= " AND j.kelas_id = ?";
    $params[] = $filterKelas;
    $types .= 'i';
}

if ($filterHari) {
    $jadwalQuery .= " AND j.hari = ?";
    $params[] = $filterHari;
    $types .= 's';
}

if ($search) {
    $jadwalQuery .= " AND (mk.nama_mk LIKE ? OR k.nama_kelas LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

$jadwalQuery .= " ORDER BY 
    FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'),
    j.jam_mulai ASC
    LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $jadwalQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$jadwalResult = mysqli_stmt_get_result($stmt);

// Count total
$countQuery = "SELECT COUNT(*) as total FROM jadwal j
               JOIN kelas k ON j.kelas_id = k.id
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE 1=1";
$countParams = [];
$countTypes = '';

if ($filterKelas) {
    $countQuery .= " AND j.kelas_id = ?";
    $countParams[] = $filterKelas;
    $countTypes .= 'i';
}

if ($filterHari) {
    $countQuery .= " AND j.hari = ?";
    $countParams[] = $filterHari;
    $countTypes .= 's';
}

if ($search) {
    $countQuery .= " AND mk.nama_mk LIKE ?";
    $countParams[] = "%$search%";
    $countTypes .= 's';
}

$stmtCount = mysqli_prepare($conn, $countQuery);
if (!empty($countParams)) {
    mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
}
mysqli_stmt_execute($stmtCount);
$totalRecords = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalRecords / $limit);

// Get kelas list for filter
$kelasList = mysqli_query($conn, "SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

// Hari list
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

// Stats
$statsQuery = "SELECT 
    COUNT(*) as total_jadwal,
    COUNT(DISTINCT kelas_id) as total_kelas,
    COUNT(DISTINCT hari) as total_hari
    FROM jadwal";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $statsQuery));

// Handle flash messages
$flash = getFlash();

include '../../../includes/header.php';
include '../../../includes/navbar.php';
include '../../../includes/sidebar.php'; // TAMBAHKAN INI
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8"> <!-- TAMBAHKAN lg:ml-64 -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Manajemen Jadwal</h1>
                <p class="text-gray-600 mt-2">Kelola jadwal perkuliahan</p>
            </div>
            <a href="<?= BASE_URL ?>/modules/admin/jadwal/create.php" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition">
                <i class="fas fa-plus mr-2"></i>Tambah Jadwal
            </a>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
        <div class="mb-6 bg-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-50 border-l-4 border-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-500 p-4 alert-auto-hide">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-<?= $flash['type'] === FLASH_SUCCESS ? 'check' : 'times' ?>-circle text-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-700"><?= $flash['message'] ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Jadwal</p>
                        <p class="text-3xl font-bold text-blue-600"><?= $stats['total_jadwal'] ?></p>
                    </div>
                    <i class="fas fa-calendar-alt text-3xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Kelas Terjadwal</p>
                        <p class="text-3xl font-bold text-green-600"><?= $stats['total_kelas'] ?></p>
                    </div>
                    <i class="fas fa-chalkboard text-3xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Hari Aktif</p>
                        <p class="text-3xl font-bold text-purple-600"><?= $stats['total_hari'] ?></p>
                    </div>
                    <i class="fas fa-clock text-3xl text-purple-500"></i>
                </div>
            </div>
        </div>

        <!-- Filters & Search -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
                    <input type="text" name="search" value="<?= $search ?>" 
                        placeholder="Mata kuliah atau kelas..."
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Filter Kelas -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Kelas</label>
                    <select name="kelas" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Kelas</option>
                        <?php while ($kelas = mysqli_fetch_assoc($kelasList)): ?>
                        <option value="<?= $kelas['id'] ?>" <?= $filterKelas == $kelas['id'] ? 'selected' : '' ?>>
                            <?= $kelas['nama_kelas'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Filter Hari -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Hari</label>
                    <select name="hari" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Hari</option>
                        <?php foreach ($hariList as $hari): ?>
                        <option value="<?= $hari ?>" <?= $filterHari == $hari ? 'selected' : '' ?>>
                            <?= $hari ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="flex items-end space-x-2">
                    <button type="submit" 
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <?php if ($filterKelas || $filterHari || $search): ?>
                    <a href="<?= BASE_URL ?>/modules/admin/jadwal/index.php" 
                       class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Jadwal Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hari</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ruangan</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($jadwalResult) > 0): ?>
                            <?php while ($jadwal = mysqli_fetch_assoc($jadwalResult)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                    <?= $jadwal['hari'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <div class="font-medium"><?= substr($jadwal['jam_mulai'], 0, 5) ?></div>
                                    <div class="text-xs text-gray-500">s/d <?= substr($jadwal['jam_selesai'], 0, 5) ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-medium text-gray-900"><?= $jadwal['nama_mk'] ?></div>
                                    <div class="text-gray-500 text-xs"><?= $jadwal['kode_mk'] ?> | <?= $jadwal['sks'] ?> SKS</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $jadwal['nama_kelas'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $jadwal['nama_dosen'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $jadwal['ruangan'] ?? '-' ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="<?= BASE_URL ?>/modules/admin/jadwal/edit.php?id=<?= $jadwal['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $jadwal['id'] ?>, '<?= $jadwal['nama_mk'] ?> - <?= $jadwal['hari'] ?>')" 
                                            class="text-red-600 hover:text-red-800" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-calendar-times text-4xl mb-3"></i>
                                    <p>Belum ada data jadwal</p>
                                    <?php if ($filterKelas || $filterHari || $search): ?>
                                    <p class="text-sm mt-2">Coba dengan filter lain atau <a href="<?= BASE_URL ?>/modules/admin/jadwal/index.php" class="text-blue-600 hover:text-blue-800">reset filter</a></p>
                                    <?php else: ?>
                                    <a href="<?= BASE_URL ?>/modules/admin/jadwal/create.php" 
                                       class="inline-block mt-4 text-blue-600 hover:text-blue-800">
                                        Tambah Jadwal Pertama →
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="bg-gray-50 px-6 py-4 flex items-center justify-between border-t border-gray-200">
                <div class="text-sm text-gray-700">
                    Menampilkan <?= $offset + 1 ?> - <?= min($offset + $limit, $totalRecords) ?> dari <?= $totalRecords ?> data
                </div>
                <div class="flex space-x-2">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterHari ? '&hari=' . $filterHari : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterHari ? '&hari=' . $filterHari : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterHari ? '&hari=' . $filterHari : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function confirmDelete(jadwalId, jadwalInfo) {
    if (confirm(`Apakah Anda yakin ingin menghapus jadwal:\n"${jadwalInfo}"?\n\nData yang terkait juga akan dihapus!`)) {
        window.location.href = '<?= BASE_URL ?>/modules/admin/jadwal/delete.php?id=' + jadwalId;
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>