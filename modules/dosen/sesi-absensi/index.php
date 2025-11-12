<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require dosen role
requireRole(ROLE_DOSEN);

$pageTitle = 'Sesi Absensi - Absensi Online';

// Get dosen ID
$userId = getUserId();
$dosenQuery = "SELECT * FROM dosen WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $dosenQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosenId = $dosenData['id'];

// Filters
$filterKelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : null;
$filterStatus = isset($_GET['status']) ? clean($_GET['status']) : null;
$filterTanggal = isset($_GET['tanggal']) ? clean($_GET['tanggal']) : null;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$sesiQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk, mk.kode_mk,
              (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id) as jumlah_absensi,
              (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = s.kelas_id) as total_mahasiswa
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              WHERE s.dosen_id = ?";

$params = [$dosenId];
$types = 'i';

if ($filterKelas) {
    $sesiQuery .= " AND s.kelas_id = ?";
    $params[] = $filterKelas;
    $types .= 'i';
}

if ($filterStatus) {
    $sesiQuery .= " AND s.status_sesi = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($filterTanggal) {
    $sesiQuery .= " AND DATE(s.tanggal) = ?";
    $params[] = $filterTanggal;
    $types .= 's';
}

$sesiQuery .= " ORDER BY s.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $sesiQuery);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$sesiResult = mysqli_stmt_get_result($stmt);

// Count total
$countQuery = "SELECT COUNT(*) as total FROM sesi_absensi s WHERE s.dosen_id = ?";
$countParams = [$dosenId];
$countTypes = 'i';

if ($filterKelas) {
    $countQuery .= " AND s.kelas_id = ?";
    $countParams[] = $filterKelas;
    $countTypes .= 'i';
}

if ($filterStatus) {
    $countQuery .= " AND s.status_sesi = ?";
    $countParams[] = $filterStatus;
    $countTypes .= 's';
}

if ($filterTanggal) {
    $countQuery .= " AND DATE(s.tanggal) = ?";
    $countParams[] = $filterTanggal;
    $countTypes .= 's';
}

$stmtCount = mysqli_prepare($conn, $countQuery);
mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
mysqli_stmt_execute($stmtCount);
$totalRecords = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalRecords / $limit);

// Get kelas list for filter
$kelasQuery = "SELECT id, nama_kelas, mata_kuliah_id FROM kelas WHERE dosen_id = ? ORDER BY nama_kelas ASC";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_stmt_get_result($stmt);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Sesi Absensi</h1>
                <p class="text-gray-600 mt-2">Kelola sesi absensi untuk kelas Anda</p>
            </div>
            <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition">
                <i class="fas fa-plus mr-2"></i>Buat Sesi Baru
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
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

                <!-- Filter Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        <option value="buka" <?= $filterStatus == 'buka' ? 'selected' : '' ?>>Buka</option>
                        <option value="tutup" <?= $filterStatus == 'tutup' ? 'selected' : '' ?>>Tutup</option>
                    </select>
                </div>

                <!-- Filter Tanggal -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= $filterTanggal ?>" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Submit Button -->
                <div class="flex items-end">
                    <button type="submit" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Stats Cards -->
        <?php
        $statsQuery = "SELECT 
            COUNT(*) as total_sesi,
            SUM(CASE WHEN status_sesi = 'buka' THEN 1 ELSE 0 END) as sesi_aktif,
            SUM(CASE WHEN status_sesi = 'tutup' THEN 1 ELSE 0 END) as sesi_tutup,
            (SELECT COUNT(*) FROM absensi a 
             JOIN sesi_absensi s ON a.sesi_absensi_id = s.id 
             WHERE s.dosen_id = ?) as total_absensi
            FROM sesi_absensi WHERE dosen_id = ?";
        $stmt = mysqli_prepare($conn, $statsQuery);
        mysqli_stmt_bind_param($stmt, 'ii', $dosenId, $dosenId);
        mysqli_stmt_execute($stmt);
        $stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        ?>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Sesi</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['total_sesi'] ?></p>
                    </div>
                    <i class="fas fa-calendar-alt text-3xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Sesi Aktif</p>
                        <p class="text-2xl font-bold text-green-600"><?= $stats['sesi_aktif'] ?></p>
                    </div>
                    <i class="fas fa-door-open text-3xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Sesi Tutup</p>
                        <p class="text-2xl font-bold text-gray-600"><?= $stats['sesi_tutup'] ?></p>
                    </div>
                    <i class="fas fa-door-closed text-3xl text-gray-400"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Absensi</p>
                        <p class="text-2xl font-bold text-purple-600"><?= $stats['total_absensi'] ?></p>
                    </div>
                    <i class="fas fa-user-check text-3xl text-purple-500"></i>
                </div>
            </div>
        </div>

        <!-- Sesi List -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Materi</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Absensi</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($sesiResult) > 0): ?>
                            <?php while ($sesi = mysqli_fetch_assoc($sesiResult)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?= formatTanggal($sesi['tanggal']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-medium text-gray-900"><?= $sesi['nama_mk'] ?></div>
                                    <div class="text-gray-500 text-xs"><?= $sesi['kode_mk'] ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $sesi['nama_kelas'] ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <div><?= substr($sesi['jam_buka'], 0, 5) ?></div>
                                    <?php if ($sesi['jam_tutup']): ?>
                                        <div class="text-xs text-gray-500">- <?= substr($sesi['jam_tutup'], 0, 5) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= $sesi['materi'] ? substr($sesi['materi'], 0, 30) . '...' : '-' ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <div class="font-semibold text-gray-900">
                                        <?= $sesi['jumlah_absensi'] ?> / <?= $sesi['total_mahasiswa'] ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?= $sesi['total_mahasiswa'] > 0 ? round(($sesi['jumlah_absensi'] / $sesi['total_mahasiswa']) * 100) : 0 ?>%
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <?php if ($sesi['status_sesi'] === 'buka'): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold inline-flex items-center">
                                            <span class="w-2 h-2 bg-green-500 rounded-full mr-2 pulse"></span>
                                            Buka
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                            Tutup
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/detail.php?id=<?= $sesi['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($sesi['status_sesi'] === 'buka'): ?>
                                            <button onclick="closeSesi(<?= $sesi['id'] ?>)" 
                                                class="text-red-600 hover:text-red-800" title="Tutup Sesi">
                                                <i class="fas fa-door-closed"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p>Belum ada sesi absensi</p>
                                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php" 
                                       class="inline-block mt-4 text-blue-600 hover:text-blue-800">
                                        Buat Sesi Pertama →
                                    </a>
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
                    <a href="?page=<?= $page - 1 ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $filterTanggal ? '&tanggal=' . $filterTanggal : '' ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $filterTanggal ? '&tanggal=' . $filterTanggal : '' ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $filterKelas ? '&kelas=' . $filterKelas : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?><?= $filterTanggal ? '&tanggal=' . $filterTanggal : '' ?>" 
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
function closeSesi(sesiId) {
    if (confirm('Apakah Anda yakin ingin menutup sesi ini? Mahasiswa tidak akan bisa absen lagi.')) {
        window.location.href = '<?= BASE_URL ?>/modules/dosen/sesi-absensi/close.php?id=' + sesiId;
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>