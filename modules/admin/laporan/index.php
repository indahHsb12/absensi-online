<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Laporan - Admin';

// Date filters
$startDate = isset($_GET['start_date']) ? clean($_GET['start_date']) : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? clean($_GET['end_date']) : date('Y-m-d');
$filterKelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : null;
$filterMataKuliah = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;

// Get kelas list
$kelasList = mysqli_query($conn, "SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

// Get mata kuliah list
$mataKuliahList = mysqli_query($conn, "SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC");

// Generate report data
$reportData = [];
$totalStats = [
    'total_sesi' => 0,
    'total_absensi' => 0,
    'rata_kehadiran' => 0,
    'total_mahasiswa' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['start_date']) || isset($_GET['export']))) {
    $reportData = generateLaporanData($startDate, $endDate, $filterKelas, $filterMataKuliah);
    $totalStats = calculateTotalStats($reportData);
}

function generateLaporanData($startDate, $endDate, $kelasId = null, $mataKuliahId = null) {
    global $conn;
    
    $query = "SELECT 
                s.id as sesi_id,
                s.tanggal,
                s.materi,
                k.nama_kelas,
                mk.kode_mk,
                mk.nama_mk,
                u.nama_lengkap as nama_dosen,
                (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = k.id) as total_mahasiswa,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id) as jumlah_absensi,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'hadir') as hadir,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'terlambat') as terlambat,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'izin') as izin,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'sakit') as sakit,
                (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'alpha') as alpha
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              JOIN dosen d ON s.dosen_id = d.id
              JOIN users u ON d.user_id = u.id
              WHERE s.tanggal BETWEEN ? AND ?";
    
    $params = [$startDate, $endDate];
    $types = 'ss';
    
    if ($kelasId) {
        $query .= " AND s.kelas_id = ?";
        $params[] = $kelasId;
        $types .= 'i';
    }
    
    if ($mataKuliahId) {
        $query .= " AND k.mata_kuliah_id = ?";
        $params[] = $mataKuliahId;
        $types .= 'i';
    }
    
    $query .= " ORDER BY s.tanggal DESC, mk.nama_mk ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $totalMahasiswa = $row['total_mahasiswa'];
        $jumlahAbsensi = $row['jumlah_absensi'];
        $persentase = $totalMahasiswa > 0 ? round(($jumlahAbsensi / $totalMahasiswa) * 100, 1) : 0;
        
        $data[] = [
            'sesi_id' => $row['sesi_id'],
            'tanggal' => $row['tanggal'],
            'materi' => $row['materi'],
            'nama_kelas' => $row['nama_kelas'],
            'kode_mk' => $row['kode_mk'],
            'nama_mk' => $row['nama_mk'],
            'nama_dosen' => $row['nama_dosen'],
            'total_mahasiswa' => $totalMahasiswa,
            'jumlah_absensi' => $jumlahAbsensi,
            'hadir' => $row['hadir'],
            'terlambat' => $row['terlambat'],
            'izin' => $row['izin'],
            'sakit' => $row['sakit'],
            'alpha' => $row['alpha'],
            'persentase' => $persentase
        ];
    }
    
    return $data;
}

function calculateTotalStats($reportData) {
    $stats = [
        'total_sesi' => count($reportData),
        'total_absensi' => 0,
        'total_mahasiswa' => 0,
        'total_hadir' => 0,
        'total_terlambat' => 0,
        'total_izin' => 0,
        'total_sakit' => 0,
        'total_alpha' => 0
    ];
    
    foreach ($reportData as $data) {
        $stats['total_absensi'] += $data['jumlah_absensi'];
        $stats['total_mahasiswa'] += $data['total_mahasiswa'];
        $stats['total_hadir'] += $data['hadir'];
        $stats['total_terlambat'] += $data['terlambat'];
        $stats['total_izin'] += $data['izin'];
        $stats['total_sakit'] += $data['sakit'];
        $stats['total_alpha'] += $data['alpha'];
    }
    
    $stats['rata_kehadiran'] = $stats['total_mahasiswa'] > 0 
        ? round(($stats['total_absensi'] / $stats['total_mahasiswa']) * 100, 1) 
        : 0;
    
    return $stats;
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
include '../../../includes/sidebar.php';
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Laporan Absensi</h1>
            <p class="text-gray-600 mt-2">Analisis dan statistik kehadiran mahasiswa</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Start Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="<?= $startDate ?>" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="<?= $endDate ?>" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Kelas Filter -->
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

                <!-- Mata Kuliah Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mata Kuliah</label>
                    <select name="mata_kuliah" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Mata Kuliah</option>
                        <?php 
                        mysqli_data_seek($mataKuliahList, 0);
                        while ($mk = mysqli_fetch_assoc($mataKuliahList)): 
                        ?>
                        <option value="<?= $mk['id'] ?>" <?= $filterMataKuliah == $mk['id'] ? 'selected' : '' ?>>
                            <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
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

        <!-- Export Buttons -->
        <?php if (!empty($reportData)): ?>
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <div class="flex flex-wrap gap-4 justify-between items-center">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Ekspor Laporan</h3>
                    <p class="text-gray-600 text-sm">Download laporan dalam berbagai format</p>
                </div>
                <div class="flex gap-3">
                    <a href="export-excel.php?<?= http_build_query($_GET) ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition">
                        <i class="fas fa-file-excel mr-2"></i>Excel
                    </a>
                    <a href="export-pdf.php?<?= http_build_query($_GET) ?>" 
                       class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg font-medium transition">
                        <i class="fas fa-file-pdf mr-2"></i>PDF
                    </a>
                    <button onclick="window.print()" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-medium transition">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <?php if (!empty($reportData)): ?>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6 text-center">
                <p class="text-sm text-gray-600">Total Sesi</p>
                <p class="text-3xl font-bold text-blue-600"><?= $totalStats['total_sesi'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6 text-center">
                <p class="text-sm text-gray-600">Total Absensi</p>
                <p class="text-3xl font-bold text-green-600"><?= $totalStats['total_absensi'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6 text-center">
                <p class="text-sm text-gray-600">Rata-rata Kehadiran</p>
                <p class="text-3xl font-bold text-purple-600"><?= $totalStats['rata_kehadiran'] ?>%</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6 text-center">
                <p class="text-sm text-gray-600">Total Mahasiswa</p>
                <p class="text-3xl font-bold text-orange-600"><?= $totalStats['total_mahasiswa'] ?></p>
            </div>
        </div>

        <!-- Detailed Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Hadir</p>
                <p class="text-2xl font-bold text-green-600"><?= $totalStats['total_hadir'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Terlambat</p>
                <p class="text-2xl font-bold text-yellow-600"><?= $totalStats['total_terlambat'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Izin</p>
                <p class="text-2xl font-bold text-blue-600"><?= $totalStats['total_izin'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Sakit</p>
                <p class="text-2xl font-bold text-purple-600"><?= $totalStats['total_sakit'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Alpha</p>
                <p class="text-2xl font-bold text-red-600"><?= $totalStats['total_alpha'] ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Report Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    Detail Laporan (<?= count($reportData) ?> sesi)
                </h3>
            </div>

            <?php if (!empty($reportData)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Mahasiswa</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Hadir</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Persentase</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($reportData as $data): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?= formatTanggal($data['tanggal']) ?>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-medium text-gray-900"><?= $data['nama_mk'] ?></div>
                                <div class="text-gray-500 text-xs"><?= $data['kode_mk'] ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?= $data['nama_kelas'] ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?= $data['nama_dosen'] ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-center text-gray-600">
                                <?= $data['total_mahasiswa'] ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-center">
                                <span class="font-semibold text-green-600"><?= $data['hadir'] ?></span>
                                <div class="text-xs text-gray-500">
                                    T:<?= $data['terlambat'] ?> I:<?= $data['izin'] ?> S:<?= $data['sakit'] ?> A:<?= $data['alpha'] ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-center">
                                <?php if ($data['persentase'] >= 80): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">
                                        Baik
                                    </span>
                                <?php elseif ($data['persentase'] >= 60): ?>
                                    <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs font-medium">
                                        Cukup
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-medium">
                                        Kurang
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-center font-semibold 
                                <?= $data['persentase'] >= 80 ? 'text-green-600' : 
                                   ($data['persentase'] >= 60 ? 'text-yellow-600' : 'text-red-600') ?>">
                                <?= $data['persentase'] ?>%
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="px-6 py-12 text-center text-gray-500">
                <i class="fas fa-chart-bar text-4xl mb-3"></i>
                <p>Tidak ada data laporan untuk periode yang dipilih</p>
                <p class="text-sm mt-2">Silakan pilih filter yang berbeda</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Summary -->
        <?php if (!empty($reportData)): ?>
        <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-500"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">Ringkasan Laporan</h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p>Periode: <?= formatTanggal($startDate) ?> - <?= formatTanggal($endDate) ?></p>
                        <p>Total <?= $totalStats['total_sesi'] ?> sesi dengan rata-rata kehadiran <?= $totalStats['rata_kehadiran'] ?>%</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    
    .sidebar, .bg-gray-50 {
        display: none !important;
    }
    
    .lg\:ml-64 {
        margin-left: 0 !important;
    }
    
    body {
        background: white !important;
    }
    
    .bg-white {
        background: white !important;
        box-shadow: none !important;
    }
}
</style>

<?php include '../../../includes/footer.php'; ?>