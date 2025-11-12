<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Kelas - Admin';

// Filters
$filterMK = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;
$filterDosen = isset($_GET['dosen']) ? intval($_GET['dosen']) : null;
$search = isset($_GET['search']) ? clean($_GET['search']) : null;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$kelasQuery = "SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, 
               u.nama_lengkap as nama_dosen,
               (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = k.id) as jumlah_mahasiswa
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               JOIN dosen d ON k.dosen_id = d.id
               JOIN users u ON d.user_id = u.id
               WHERE 1=1";

$params = [];
$types = '';

if ($filterMK) {
    $kelasQuery .= " AND k.mata_kuliah_id = ?";
    $params[] = $filterMK;
    $types .= 'i';
}

if ($filterDosen) {
    $kelasQuery .= " AND k.dosen_id = ?";
    $params[] = $filterDosen;
    $types .= 'i';
}

if ($search) {
    $kelasQuery .= " AND (k.nama_kelas LIKE ? OR mk.nama_mk LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

$kelasQuery .= " ORDER BY mk.nama_mk ASC, k.nama_kelas ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $kelasQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$kelasResult = mysqli_stmt_get_result($stmt);

// Count total
$countQuery = "SELECT COUNT(*) as total FROM kelas k WHERE 1=1";
$countParams = [];
$countTypes = '';

if ($filterMK) {
    $countQuery .= " AND k.mata_kuliah_id = ?";
    $countParams[] = $filterMK;
    $countTypes .= 'i';
}

if ($filterDosen) {
    $countQuery .= " AND k.dosen_id = ?";
    $countParams[] = $filterDosen;
    $countTypes .= 'i';
}

if ($search) {
    $countQuery .= " AND k.nama_kelas LIKE ?";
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

// Get mata kuliah list
$mkList = mysqli_query($conn, "SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC");

// Get dosen list
$dosenList = mysqli_query($conn, "SELECT d.id, u.nama_lengkap FROM dosen d JOIN users u ON d.user_id = u.id ORDER BY u.nama_lengkap ASC");

// Stats
$stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, SUM((SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = kelas.id)) as total_mahasiswa FROM kelas"));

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
                <h1 class="text-3xl font-bold text-gray-900">Manajemen Kelas</h1>
                <p class="text-gray-600 mt-2">Kelola kelas perkuliahan</p>
            </div>
            <a href="<?= BASE_URL ?>/modules/admin/kelas/create.php" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition">
                <i class="fas fa-plus mr-2"></i>Tambah Kelas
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
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Kelas</p>
                <p class="text-3xl font-bold text-blue-600"><?= $stats['total'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-600">Total Mahasiswa Terdaftar</p>
                <p class="text-3xl font-bold text-green-600"><?= $stats['total_mahasiswa'] ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
                    <input type="text" name="search" value="<?= $search ?>" 
                        placeholder="Nama kelas..."
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mata Kuliah</label>
                    <select name="mata_kuliah" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua</option>
                        <?php while ($mk = mysqli_fetch_assoc($mkList)): ?>
                        <option value="<?= $mk['id'] ?>" <?= $filterMK == $mk['id'] ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Dosen</label>
                    <select name="dosen" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua</option>
                        <?php while ($dosen = mysqli_fetch_assoc($dosenList)): ?>
                        <option value="<?= $dosen['id'] ?>" <?= $filterDosen == $dosen['id'] ? 'selected' : '' ?>>
                            <?= $dosen['nama_lengkap'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <?php if ($filterMK || $filterDosen || $search): ?>
                    <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
                       class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Mahasiswa</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tahun Ajaran</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($kelasResult) > 0): ?>
                            <?php while ($kelas = mysqli_fetch_assoc($kelasResult)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-gray-900"><?= $kelas['nama_mk'] ?></div>
                                    <div class="text-gray-500 text-xs"><?= $kelas['kode_mk'] ?> | <?= $kelas['sks'] ?> SKS</div>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                    <?= $kelas['nama_kelas'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $kelas['nama_dosen'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full font-semibold">
                                        <?= $kelas['jumlah_mahasiswa'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $kelas['tahun_ajaran'] ?> (<?= ucfirst($kelas['semester']) ?>)
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="<?= BASE_URL ?>/modules/admin/kelas/assign-mahasiswa.php?id=<?= $kelas['id'] ?>" 
                                        class="text-green-600 hover:text-green-800" title="Assign Mahasiswa">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/modules/admin/kelas/edit.php?id=<?= $kelas['id'] ?>" 
                                        class="text-blue-600 hover:text-blue-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $kelas['id'] ?>, '<?= $kelas['nama_kelas'] ?>')" 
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
                                    <i class="fas fa-chalkboard text-4xl mb-3"></i>
                                    <p>Tidak ada data kelas</p>
                                    <?php if ($filterMK || $filterDosen || $search): ?>
                                    <p class="text-sm mt-2">Coba dengan filter lain atau <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" class="text-blue-600 hover:text-blue-800">reset filter</a></p>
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
                    <a href="?page=<?= $page - 1 ?><?= $filterMK ? '&mata_kuliah=' . $filterMK : '' ?><?= $filterDosen ? '&dosen=' . $filterDosen : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $filterMK ? '&mata_kuliah=' . $filterMK : '' ?><?= $filterDosen ? '&dosen=' . $filterDosen : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $filterMK ? '&mata_kuliah=' . $filterMK : '' ?><?= $filterDosen ? '&dosen=' . $filterDosen : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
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
function confirmDelete(id, nama) {
    if (confirm(`Apakah Anda yakin ingin menghapus kelas "${nama}"?\n\nData mahasiswa dan jadwal terkait juga akan terhapus!`)) {
        window.location.href = '<?= BASE_URL ?>/modules/admin/kelas/delete.php?id=' + id;
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>