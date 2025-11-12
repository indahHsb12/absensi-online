<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require mahasiswa role
requireRole(ROLE_MAHASISWA);

$pageTitle = 'Riwayat Absensi - Absensi Online';

// Get mahasiswa ID
$userId = getUserId();
$mahasiswaQuery = "SELECT * FROM mahasiswa WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$mahasiswaId = $mahasiswaData['id'];

// Filters
$filterMataKuliah = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;
$filterStatus = isset($_GET['status']) ? clean($_GET['status']) : null;
$filterBulan = isset($_GET['bulan']) ? clean($_GET['bulan']) : date('Y-m');

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build query
$riwayatQuery = "SELECT a.*, s.tanggal, s.jam_buka, s.materi,
                 k.nama_kelas, mk.id as mk_id, mk.nama_mk, mk.kode_mk,
                 u.nama_lengkap as nama_dosen
                 FROM absensi a
                 JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
                 JOIN kelas k ON s.kelas_id = k.id
                 JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                 JOIN dosen d ON s.dosen_id = d.id
                 JOIN users u ON d.user_id = u.id
                 WHERE a.mahasiswa_id = ?";

$params = [$mahasiswaId];
$types = 'i';

if ($filterMataKuliah) {
    $riwayatQuery .= " AND mk.id = ?";
    $params[] = $filterMataKuliah;
    $types .= 'i';
}

if ($filterStatus) {
    $riwayatQuery .= " AND a.status_absensi = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($filterBulan) {
    $riwayatQuery .= " AND DATE_FORMAT(s.tanggal, '%Y-%m') = ?";
    $params[] = $filterBulan;
    $types .= 's';
}

$riwayatQuery .= " ORDER BY a.waktu_absensi DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $riwayatQuery);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$riwayatResult = mysqli_stmt_get_result($stmt);

// Count total records
$countQuery = "SELECT COUNT(*) as total FROM absensi a
               JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
               JOIN kelas k ON s.kelas_id = k.id
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE a.mahasiswa_id = ?";

$countParams = [$mahasiswaId];
$countTypes = 'i';

if ($filterMataKuliah) {
    $countQuery .= " AND mk.id = ?";
    $countParams[] = $filterMataKuliah;
    $countTypes .= 'i';
}

if ($filterStatus) {
    $countQuery .= " AND a.status_absensi = ?";
    $countParams[] = $filterStatus;
    $countTypes .= 's';
}

if ($filterBulan) {
    $countQuery .= " AND DATE_FORMAT(s.tanggal, '%Y-%m') = ?";
    $countParams[] = $filterBulan;
    $countTypes .= 's';
}

$stmtCount = mysqli_prepare($conn, $countQuery);
mysqli_stmt_bind_param($stmtCount, $countTypes, ...$countParams);
mysqli_stmt_execute($stmtCount);
$totalRecords = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalRecords / $limit);

// Get mata kuliah list for filter
$mataKuliahQuery = "SELECT DISTINCT mk.id, mk.nama_mk, mk.kode_mk
                    FROM mata_kuliah mk
                    JOIN kelas k ON mk.id = k.mata_kuliah_id
                    JOIN kelas_mahasiswa km ON k.id = km.kelas_id
                    WHERE km.mahasiswa_id = ?
                    ORDER BY mk.nama_mk ASC";
$stmt = mysqli_prepare($conn, $mataKuliahQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$mataKuliahList = mysqli_stmt_get_result($stmt);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Riwayat Absensi</h1>
            <p class="text-gray-600 mt-2">Lihat histori kehadiran Anda</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Filter Mata Kuliah -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mata Kuliah</label>
                    <select name="mata_kuliah" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua</option>
                        <?php while ($mk = mysqli_fetch_assoc($mataKuliahList)): ?>
                        <option value="<?= $mk['id'] ?>" <?= $filterMataKuliah == $mk['id'] ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Filter Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua</option>
                        <option value="hadir" <?= $filterStatus == 'hadir' ? 'selected' : '' ?>>Hadir</option>
                        <option value="terlambat" <?= $filterStatus == 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
                        <option value="izin" <?= $filterStatus == 'izin' ? 'selected' : '' ?>>Izin</option>
                        <option value="sakit" <?= $filterStatus == 'sakit' ? 'selected' : '' ?>>Sakit</option>
                    </select>
                </div>

                <!-- Filter Bulan -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bulan</label>
                    <input type="month" name="bulan" value="<?= $filterBulan ?>" 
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

        <!-- Summary Stats -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <?php
            // Calculate summary
            $summaryQuery = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status_absensi = 'hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status_absensi = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                SUM(CASE WHEN status_absensi = 'izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status_absensi = 'sakit' THEN 1 ELSE 0 END) as sakit
                FROM absensi WHERE mahasiswa_id = ?";
            $stmt = mysqli_prepare($conn, $summaryQuery);
            mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
            mysqli_stmt_execute($stmt);
            $summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            ?>
            
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Total</p>
                <p class="text-2xl font-bold text-gray-900"><?= $summary['total'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Hadir</p>
                <p class="text-2xl font-bold text-green-600"><?= $summary['hadir'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Terlambat</p>
                <p class="text-2xl font-bold text-yellow-600"><?= $summary['terlambat'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Izin</p>
                <p class="text-2xl font-bold text-blue-600"><?= $summary['izin'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Sakit</p>
                <p class="text-2xl font-bold text-purple-600"><?= $summary['sakit'] ?></p>
            </div>
        </div>

        <!-- Riwayat Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu Absensi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jarak</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($riwayatResult) > 0): ?>
                            <?php 
                            $no = $offset + 1;
                            while ($riwayat = mysqli_fetch_assoc($riwayatResult)): 
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= formatTanggal($riwayat['tanggal']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-medium text-gray-900"><?= $riwayat['nama_mk'] ?></div>
                                    <div class="text-gray-500 text-xs"><?= $riwayat['kode_mk'] ?> - <?= $riwayat['nama_kelas'] ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600"><?= $riwayat['nama_dosen'] ?></td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= date('H:i', strtotime($riwayat['waktu_absensi'])) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= round($riwayat['jarak_dari_kampus']) ?> m
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="status-badge status-<?= $riwayat['status_absensi'] ?>">
                                        <?= ucfirst($riwayat['status_absensi']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <button onclick="showDetail(<?= $riwayat['id'] ?>)" 
                                        class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p>Belum ada riwayat absensi</p>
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
                    <a href="?page=<?= $page - 1 ?><?= $filterMataKuliah ? '&mata_kuliah=' . $filterMataKuliah : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?>&bulan=<?= $filterBulan ?>" 
                       class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded"><?= $i ?></span>
                        <?php elseif ($i == 1 || $i == $totalPages || abs($i - $page) <= 2): ?>
                            <a href="?page=<?= $i ?><?= $filterMataKuliah ? '&mata_kuliah=' . $filterMataKuliah : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?>&bulan=<?= $filterBulan ?>" 
                               class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php elseif (abs($i - $page) == 3): ?>
                            <span class="px-3 py-1">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $filterMataKuliah ? '&mata_kuliah=' . $filterMataKuliah : '' ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?>&bulan=<?= $filterBulan ?>" 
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
function showDetail(absensiId) {
    // TODO: Implement modal to show detail
    alert('Detail untuk absensi ID: ' + absensiId);
}
</script>

<?php include '../../../includes/footer.php'; ?>