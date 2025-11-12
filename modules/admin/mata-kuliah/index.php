<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Mata Kuliah - Admin';

// Search
$search = isset($_GET['search']) ? clean($_GET['search']) : null;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$mkQuery = "SELECT mk.*,
            (SELECT COUNT(*) FROM kelas WHERE mata_kuliah_id = mk.id) as jumlah_kelas
            FROM mata_kuliah mk
            WHERE 1=1";

$params = [];
$types = '';

if ($search) {
    $mkQuery .= " AND (mk.kode_mk LIKE ? OR mk.nama_mk LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

$mkQuery .= " ORDER BY mk.nama_mk ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $mkQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$mkResult = mysqli_stmt_get_result($stmt);

// Count total
$countQuery = "SELECT COUNT(*) as total FROM mata_kuliah WHERE 1=1";
$countParams = [];
$countTypes = '';

if ($search) {
    $countQuery .= " AND (kode_mk LIKE ? OR nama_mk LIKE ?)";
    $searchParam = "%$search%";
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
    $countTypes .= 'ss';
}

$stmtCount = mysqli_prepare($conn, $countQuery);
if (!empty($countParams)) {
    mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
}
mysqli_stmt_execute($stmtCount);
$totalRecords = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalRecords / $limit);

// Stats
$statsQuery = "SELECT 
    COUNT(*) as total,
    SUM(sks) as total_sks,
    AVG(sks) as avg_sks
    FROM mata_kuliah";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $statsQuery));

// Handle flash messages
$flash = getFlash();

include '../../../includes/header.php';
include '../../../includes/navbar.php';
include '../../../includes/sidebar.php'; // TAMBAHKAN INI
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8"> <!-- TAMBAHKAN lg:ml-64 -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Mata Kuliah</h1>
                <p class="text-gray-600 mt-2">Kelola data mata kuliah</p>
            </div>
            <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/create.php" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition">
                <i class="fas fa-plus mr-2"></i>Tambah Mata Kuliah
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

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Mata Kuliah</p>
                <p class="text-3xl font-bold text-blue-600"><?= $stats['total'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total SKS</p>
                <p class="text-3xl font-bold text-green-600"><?= $stats['total_sks'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Rata-rata SKS</p>
                <p class="text-3xl font-bold text-purple-600"><?= number_format($stats['avg_sks'], 1) ?></p>
            </div>
        </div>

        <!-- Search -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="flex gap-4">
                <div class="flex-1">
                    <input type="text" name="search" value="<?= $search ?>" 
                        placeholder="Cari kode atau nama mata kuliah..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit" 
                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium">
                    <i class="fas fa-search mr-2"></i>Cari
                </button>
                <?php if ($search): ?>
                <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" 
                   class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-medium">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode MK</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Mata Kuliah</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">SKS</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Semester</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Jumlah Kelas</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($mkResult) > 0): ?>
                            <?php while ($mk = mysqli_fetch_assoc($mkResult)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                    <?= $mk['kode_mk'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?= $mk['nama_mk'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-semibold">
                                        <?= $mk['sks'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 text-center">
                                    <?= $mk['semester'] ?? '-' ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 text-center">
                                    <?= $mk['jumlah_kelas'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/edit.php?id=<?= $mk['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $mk['id'] ?>, '<?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>')" 
                                            class="text-red-600 hover:text-red-800" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-book text-4xl mb-3"></i>
                                    <p>Tidak ada data mata kuliah</p>
                                    <?php if ($search): ?>
                                    <p class="text-sm mt-2">Coba dengan kata kunci lain atau <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" class="text-blue-600 hover:text-blue-800">reset pencarian</a></p>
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
                    <a href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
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
function confirmDelete(id, namaMk) {
    if (confirm(`Apakah Anda yakin ingin menghapus mata kuliah "${namaMk}"?\n\nData kelas terkait juga akan terhapus!`)) {
        window.location.href = '<?= BASE_URL ?>/modules/admin/mata-kuliah/delete.php?id=' + id;
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>