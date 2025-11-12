<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Manajemen Users - Absensi Online';

// Filters
$filterRole = isset($_GET['role']) ? clean($_GET['role']) : null;
$filterStatus = isset($_GET['status']) ? clean($_GET['status']) : null;
$search = isset($_GET['search']) ? clean($_GET['search']) : null;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$usersQuery = "SELECT u.*, r.nama_role FROM users u 
               JOIN roles r ON u.role_id = r.id 
               WHERE 1=1";

$params = [];
$types = '';

if ($filterRole) {
    $usersQuery .= " AND r.nama_role = ?";
    $params[] = $filterRole;
    $types .= 's';
}

if ($filterStatus) {
    $usersQuery .= " AND u.status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($search) {
    $usersQuery .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$usersQuery .= " ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $usersQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$usersResult = mysqli_stmt_get_result($stmt);

// Count total
$countQuery = "SELECT COUNT(*) as total FROM users u 
               JOIN roles r ON u.role_id = r.id 
               WHERE 1=1";
$countParams = [];
$countTypes = '';

if ($filterRole) {
    $countQuery .= " AND r.nama_role = ?";
    $countParams[] = $filterRole;
    $countTypes .= 's';
}

if ($filterStatus) {
    $countQuery .= " AND u.status = ?";
    $countParams[] = $filterStatus;
    $countTypes .= 's';
}

if ($search) {
    $countQuery .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $searchParam = "%$search%";
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
    $countTypes .= 'sss';
}

$stmtCount = mysqli_prepare($conn, $countQuery);
if (!empty($countParams)) {
    mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
}
mysqli_stmt_execute($stmtCount);
$totalRecords = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalRecords / $limit);

// Get statistics
$statsQuery = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN r.nama_role = 'admin' THEN 1 ELSE 0 END) as admin,
    SUM(CASE WHEN r.nama_role = 'dosen' THEN 1 ELSE 0 END) as dosen,
    SUM(CASE WHEN r.nama_role = 'mahasiswa' THEN 1 ELSE 0 END) as mahasiswa,
    SUM(CASE WHEN u.status = 'aktif' THEN 1 ELSE 0 END) as aktif
    FROM users u JOIN roles r ON u.role_id = r.id";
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
                <h1 class="text-3xl font-bold text-gray-900">Manajemen Users</h1>
                <p class="text-gray-600 mt-2">Kelola data pengguna sistem</p>
            </div>
            <a href="<?= BASE_URL ?>/modules/admin/users/create.php" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition">
                <i class="fas fa-plus mr-2"></i>Tambah User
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

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Total Users</p>
                <p class="text-2xl font-bold text-gray-900"><?= $stats['total'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Admin</p>
                <p class="text-2xl font-bold text-purple-600"><?= $stats['admin'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Dosen</p>
                <p class="text-2xl font-bold text-blue-600"><?= $stats['dosen'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Mahasiswa</p>
                <p class="text-2xl font-bold text-green-600"><?= $stats['mahasiswa'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-600">Aktif</p>
                <p class="text-2xl font-bold text-orange-600"><?= $stats['aktif'] ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Search -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
                    <input type="text" name="search" value="<?= $search ?>" 
                        placeholder="Nama, username, atau email..."
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Filter Role -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                    <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Role</option>
                        <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="dosen" <?= $filterRole === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                        <option value="mahasiswa" <?= $filterRole === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                    </select>
                </div>

                <!-- Filter Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                    </select>
                </div>

                <!-- Submit Button (full row) -->
                <div class="md:col-span-4 flex items-center space-x-2">
                    <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                        <i class="fas fa-search mr-2"></i>Cari
                    </button>
                    <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                       class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Username</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Lengkap</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dibuat</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($usersResult) > 0): ?>
                            <?php 
                            $no = $offset + 1;
                            while ($user = mysqli_fetch_assoc($usersResult)): 
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="flex items-center">
                                        <img src="<?= BASE_URL ?>/uploads/avatars/<?= $user['avatar'] ?>" 
                                             alt="Avatar" 
                                             class="w-8 h-8 rounded-full mr-3"
                                             onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
                                        <span class="font-medium text-gray-900"><?= $user['username'] ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= $user['nama_lengkap'] ?></td>
                                <td class="px-6 py-4 text-sm text-gray-600"><?= $user['email'] ?></td>
                                <td class="px-6 py-4 text-sm">
                                    <?php
                                    $roleColors = [
                                        'admin' => 'purple',
                                        'dosen' => 'blue',
                                        'mahasiswa' => 'green'
                                    ];
                                    $color = $roleColors[$user['nama_role']] ?? 'gray';
                                    ?>
                                    <span class="px-2 py-1 bg-<?= $color ?>-100 text-<?= $color ?>-800 rounded text-xs font-medium">
                                        <?= ucfirst($user['nama_role']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php if ($user['status'] === 'aktif'): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">
                                            Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-medium">
                                            Non-Aktif
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="<?= BASE_URL ?>/modules/admin/users/edit.php?id=<?= $user['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user['id'] != getUserId()): ?>
                                        <button onclick="confirmDelete(<?= $user['id'] ?>, '<?= $user['username'] ?>')" 
                                            class="text-red-600 hover:text-red-800" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-users text-4xl mb-3"></i>
                                    <p>Tidak ada data user</p>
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
                    <a href="?page=<?= $page - 1 ?><?= $filterRole ? '&role=' . $filterRole : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $filterRole ? '&role=' . $filterRole : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $filterRole ? '&role=' . $filterRole : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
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
function confirmDelete(userId, username) {
    if (confirm(`Apakah Anda yakin ingin menghapus user "${username}"?\n\nData yang terkait akan ikut terhapus!`)) {
        window.location.href = '<?= BASE_URL ?>/modules/admin/users/delete.php?id=' + userId;
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>