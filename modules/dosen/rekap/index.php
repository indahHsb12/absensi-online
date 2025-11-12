<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require dosen role
requireRole(ROLE_DOSEN);

$pageTitle = 'Rekap Absensi - Absensi Online';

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
$filterMataKuliah = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;
$filterBulan = isset($_GET['bulan']) ? clean($_GET['bulan']) : date('Y-m');

// Get kelas yang diampu
$kelasQuery = "SELECT k.id, k.nama_kelas, mk.id as mk_id, mk.nama_mk, mk.kode_mk
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE k.dosen_id = ?
               ORDER BY mk.nama_mk, k.nama_kelas";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_stmt_get_result($stmt);

// Get rekap data
if ($filterKelas) {
    $rekapQuery = "SELECT 
                    m.id as mahasiswa_id,
                    m.nim,
                    u.nama_lengkap,
                    COUNT(a.id) as total_absensi,
                    SUM(CASE WHEN a.status_absensi = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN a.status_absensi = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                    SUM(CASE WHEN a.status_absensi = 'izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN a.status_absensi = 'sakit' THEN 1 ELSE 0 END) as sakit,
                    SUM(CASE WHEN a.status_absensi = 'alpha' THEN 1 ELSE 0 END) as alpha,
                    COUNT(DISTINCT s.id) as total_sesi
                  FROM kelas_mahasiswa km
                  JOIN mahasiswa m ON km.mahasiswa_id = m.id
                  JOIN users u ON m.user_id = u.id
                  LEFT JOIN sesi_absensi s ON km.kelas_id = s.kelas_id 
                    AND DATE_FORMAT(s.tanggal, '%Y-%m') = ?
                  LEFT JOIN absensi a ON s.id = a.sesi_absensi_id AND a.mahasiswa_id = m.id
                  WHERE km.kelas_id = ?
                  GROUP BY m.id, m.nim, u.nama_lengkap
                  ORDER BY u.nama_lengkap";
    
    $stmt = mysqli_prepare($conn, $rekapQuery);
    mysqli_stmt_bind_param($stmt, 'si', $filterBulan, $filterKelas);
    mysqli_stmt_execute($stmt);
    $rekapData = mysqli_stmt_get_result($stmt);
} else {
    $rekapData = [];
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Rekap Absensi</h1>
            <p class="text-gray-600 mt-2">Lihat rekap kehadiran mahasiswa</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Filter Kelas -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Kelas</label>
                    <select name="kelas" required 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                        onchange="this.form.submit()">
                        <option value="">Pilih Kelas</option>
                        <?php while ($kelas = mysqli_fetch_assoc($kelasList)): ?>
                        <option value="<?= $kelas['id'] ?>" <?= $filterKelas == $kelas['id'] ? 'selected' : '' ?>>
                            <?= $kelas['nama_kelas'] ?> - <?= $kelas['nama_mk'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Filter Bulan -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bulan</label>
                    <input type="month" name="bulan" value="<?= $filterBulan ?>" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                        onchange="this.form.submit()">
                </div>

                <!-- Export Buttons -->
                <?php if ($filterKelas): ?>
                <div class="flex items-end space-x-2">
                    <a href="<?= BASE_URL ?>/modules/dosen/rekap/export-excel.php?kelas=<?= $filterKelas ?>&bulan=<?= $filterBulan ?>" 
                       class="flex-1 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium text-center">
                        <i class="fas fa-file-excel mr-2"></i>Excel
                    </a>
                    <a href="<?= BASE_URL ?>/modules/dosen/rekap/export-pdf.php?kelas=<?= $filterKelas ?>&bulan=<?= $filterBulan ?>" 
                       class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium text-center">
                        <i class="fas fa-file-pdf mr-2"></i>PDF
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($filterKelas): ?>
            <!-- Rekap Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NIM</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Mahasiswa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hadir</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Terlambat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Izin</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sakit</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alpha</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Persentase</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (mysqli_num_rows($rekapData) > 0): ?>
                                <?php 
                                $no = 1;
                                while ($rekap = mysqli_fetch_assoc($rekapData)): 
                                    $totalKehadiran = $rekap['hadir'] + $rekap['terlambat'] + $rekap['izin'] + $rekap['sakit'];
                                    $persentase = $rekap['total_sesi'] > 0 ? round(($totalKehadiran / $rekap['total_sesi']) * 100, 1) : 0;
                                ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= $rekap['nim'] ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= $rekap['nama_lengkap'] ?></td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">
                                            <?= $rekap['hadir'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs font-medium">
                                            <?= $rekap['terlambat'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-medium">
                                            <?= $rekap['izin'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded text-xs font-medium">
                                            <?= $rekap['sakit'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-medium">
                                            <?= $rekap['alpha'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center">
                                        <span class="<?= $persentase >= 75 ? 'text-green-600' : 'text-red-600' ?> font-semibold">
                                            <?= $persentase ?>%
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <a href="<?= BASE_URL ?>/modules/dosen/rekap/detail.php?mahasiswa_id=<?= $rekap['mahasiswa_id'] ?>&kelas_id=<?= $filterKelas ?>&bulan=<?= $filterBulan ?>" 
                                           class="text-blue-600 hover:text-blue-800 text-sm">
                                            <i class="fas fa-list mr-1"></i>Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-inbox text-4xl mb-3"></i>
                                        <p>Tidak ada data rekap untuk kelas dan bulan yang dipilih</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Summary Statistics -->
            <?php if (mysqli_num_rows($rekapData) > 0): ?>
            <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
                <?php
                // Reset pointer
                mysqli_data_seek($rekapData, 0);
                
                $totalMahasiswa = 0;
                $totalHadir = 0;
                $totalTerlambat = 0;
                $totalSesi = 0;
                
                while ($rekap = mysqli_fetch_assoc($rekapData)) {
                    $totalMahasiswa++;
                    $totalHadir += $rekap['hadir'];
                    $totalTerlambat += $rekap['terlambat'];
                    $totalSesi = max($totalSesi, $rekap['total_sesi']);
                }
                
                $rataRataKehadiran = $totalMahasiswa > 0 ? round((($totalHadir + $totalTerlambat) / ($totalMahasiswa * $totalSesi)) * 100, 1) : 0;
                ?>
                
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-sm text-gray-600">Total Mahasiswa</p>
                    <p class="text-2xl font-bold text-gray-900"><?= $totalMahasiswa ?></p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-sm text-gray-600">Total Sesi</p>
                    <p class="text-2xl font-bold text-blue-600"><?= $totalSesi ?></p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-sm text-gray-600">Rata-rata Kehadiran</p>
                    <p class="text-2xl font-bold <?= $rataRataKehadiran >= 75 ? 'text-green-600' : 'text-yellow-600' ?>">
                        <?= $rataRataKehadiran ?>%
                    </p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-sm text-gray-600">Keterangan</p>
                    <p class="text-xs <?= $rataRataKehadiran >= 75 ? 'text-green-600' : 'text-yellow-600' ?>">
                        <?= $rataRataKehadiran >= 75 ? 'Baik' : 'Perlu Perhatian' ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Empty State -->
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <i class="fas fa-chart-bar text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Pilih Kelas</h3>
                <p class="text-gray-600 mb-6">
                    Silakan pilih kelas terlebih dahulu untuk melihat rekap absensi.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>