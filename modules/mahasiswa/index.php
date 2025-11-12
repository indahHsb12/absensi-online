<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';
require_once '../../helpers/validation.php';

// Require mahasiswa role
requireRole(ROLE_MAHASISWA);

$pageTitle = 'Dashboard Mahasiswa - Absensi Online';

// Get mahasiswa ID
$userId = getUserId();
$mahasiswaQuery = "SELECT * FROM mahasiswa WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$mahasiswaId = $mahasiswaData['id'];

// Get statistics
// Total Kelas yang diikuti
$totalKelasQuery = "SELECT COUNT(*) as total FROM kelas_mahasiswa WHERE mahasiswa_id = ?";
$stmt = mysqli_prepare($conn, $totalKelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$totalKelas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Total Absensi
$totalAbsensiQuery = "SELECT COUNT(*) as total FROM absensi WHERE mahasiswa_id = ?";
$stmt = mysqli_prepare($conn, $totalAbsensiQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$totalAbsensi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Absensi Hadir
$absensiHadirQuery = "SELECT COUNT(*) as total FROM absensi 
                      WHERE mahasiswa_id = ? AND status_absensi = 'hadir'";
$stmt = mysqli_prepare($conn, $absensiHadirQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$absensiHadir = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Persentase Kehadiran
$persentaseKehadiran = $totalAbsensi > 0 ? round(($absensiHadir / $totalAbsensi) * 100, 1) : 0;

// Sesi absensi aktif hari ini
$today = date('Y-m-d');
$sesiAktifQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, 
                   j.ruangan, j.jam_mulai, j.jam_selesai,
                   u.nama_lengkap as nama_dosen
                   FROM sesi_absensi s
                   JOIN kelas k ON s.kelas_id = k.id
                   JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                   LEFT JOIN jadwal j ON s.jadwal_id = j.id
                   JOIN dosen d ON s.dosen_id = d.id
                   JOIN users u ON d.user_id = u.id
                   WHERE s.status_sesi = 'buka' 
                   AND DATE(s.tanggal) = ?
                   AND s.kelas_id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)
                   AND s.id NOT IN (SELECT sesi_absensi_id FROM absensi WHERE mahasiswa_id = ?)
                   ORDER BY s.jam_buka ASC";
$stmt = mysqli_prepare($conn, $sesiAktifQuery);
mysqli_stmt_bind_param($stmt, 'sii', $today, $mahasiswaId, $mahasiswaId);
mysqli_stmt_execute($stmt);
$sesiAktif = mysqli_stmt_get_result($stmt);

// Jadwal hari ini
$hariIni = date('l');
$hariIndo = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
];
$hari = $hariIndo[$hariIni];

$jadwalQuery = "SELECT j.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
                FROM jadwal j
                JOIN kelas k ON j.kelas_id = k.id
                JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                JOIN dosen d ON k.dosen_id = d.id
                JOIN users u ON d.user_id = u.id
                WHERE j.hari = ? 
                AND j.kelas_id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = ?)
                ORDER BY j.jam_mulai ASC";
$stmt = mysqli_prepare($conn, $jadwalQuery);
mysqli_stmt_bind_param($stmt, 'si', $hari, $mahasiswaId);
mysqli_stmt_execute($stmt);
$jadwalHariIni = mysqli_stmt_get_result($stmt);

// Riwayat absensi terakhir
$riwayatQuery = "SELECT a.*, s.tanggal, s.jam_buka, 
                 k.nama_kelas, mk.nama_mk, mk.kode_mk,
                 u.nama_lengkap as nama_dosen
                 FROM absensi a
                 JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
                 JOIN kelas k ON s.kelas_id = k.id
                 JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                 JOIN dosen d ON s.dosen_id = d.id
                 JOIN users u ON d.user_id = u.id
                 WHERE a.mahasiswa_id = ?
                 ORDER BY a.waktu_absensi DESC
                 LIMIT 5";
$stmt = mysqli_prepare($conn, $riwayatQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$riwayatAbsensi = mysqli_stmt_get_result($stmt);

// Statistik per mata kuliah
$statistikQuery = "SELECT mk.nama_mk, mk.kode_mk,
                   COUNT(DISTINCT s.id) as total_sesi,
                   COUNT(DISTINCT a.id) as total_hadir,
                   ROUND((COUNT(DISTINCT a.id) / COUNT(DISTINCT s.id)) * 100, 1) as persentase
                   FROM kelas_mahasiswa km
                   JOIN kelas k ON km.kelas_id = k.id
                   JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                   LEFT JOIN sesi_absensi s ON k.id = s.kelas_id
                   LEFT JOIN absensi a ON s.id = a.sesi_absensi_id AND a.mahasiswa_id = km.mahasiswa_id
                   WHERE km.mahasiswa_id = ?
                   GROUP BY mk.id, mk.nama_mk, mk.kode_mk
                   ORDER BY mk.nama_mk ASC";
$stmt = mysqli_prepare($conn, $statistikQuery);
mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
mysqli_stmt_execute($stmt);
$statistikMK = mysqli_stmt_get_result($stmt);

include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard Mahasiswa</h1>
            <p class="text-gray-600 mt-2">Selamat datang, <?= getUserName() ?>!</p>
            <p class="text-sm text-gray-500">
                NIM: <?= $mahasiswaData['nim'] ?> | 
                <?= $mahasiswaData['jurusan'] ?> | 
                Angkatan <?= $mahasiswaData['angkatan'] ?>
            </p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Kelas</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalKelas ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-book-reader text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Absensi -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Absensi</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalAbsensi ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clipboard-check text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Kehadiran -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Kehadiran</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $absensiHadir ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-user-check text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Persentase -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Persentase</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $persentaseKehadiran ?>%</h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-pie text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sesi Absensi Aktif -->
        <?php if (mysqli_num_rows($sesiAktif) > 0): ?>
        <div class="mb-6 bg-gradient-to-r from-green-500 to-emerald-600 rounded-xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-xl font-bold">
                        <i class="fas fa-clock mr-2"></i>
                        Sesi Absensi Aktif
                    </h3>
                    <p class="text-green-100 text-sm mt-1">Segera lakukan absensi sebelum sesi ditutup!</p>
                </div>
                <span class="px-3 py-1 bg-white text-green-600 rounded-full text-sm font-semibold pulse">
                    <?= mysqli_num_rows($sesiAktif) ?> Sesi
                </span>
            </div>
            
            <div class="space-y-3">
                <?php while ($sesi = mysqli_fetch_assoc($sesiAktif)): ?>
                <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-4 border border-white border-opacity-30">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h4 class="font-semibold text-lg"><?= $sesi['nama_mk'] ?></h4>
                            <p class="text-green-100 text-sm mt-1">
                                Kelas: <?= $sesi['nama_kelas'] ?> | 
                                Kode: <?= $sesi['kode_mk'] ?> | 
                                Dosen: <?= $sesi['nama_dosen'] ?>
                            </p>
                            <div class="flex items-center mt-2 text-sm">
                                <i class="far fa-clock mr-1"></i>
                                Dibuka: <?= substr($sesi['jam_buka'], 0, 5) ?>
                                <?php if ($sesi['ruangan']): ?>
                                    <span class="mx-2">|</span>
                                    <i class="fas fa-door-open mr-1"></i>
                                    <?= $sesi['ruangan'] ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/modules/mahasiswa/absensi/index.php?sesi_id=<?= $sesi['id'] ?>" 
                           class="ml-4 bg-white text-green-600 hover:bg-green-50 px-6 py-3 rounded-lg font-semibold transition shadow-lg">
                            <i class="fas fa-clipboard-check mr-2"></i>
                            Absen Sekarang
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Jadwal Hari Ini -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-calendar-day mr-2 text-blue-600"></i>
                    Jadwal Hari Ini (<?= $hari ?>)
                </h3>
                
                <?php if (mysqli_num_rows($jadwalHariIni) > 0): ?>
                    <div class="space-y-3">
                        <?php while ($jadwal = mysqli_fetch_assoc($jadwalHariIni)): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-900"><?= $jadwal['nama_mk'] ?></h4>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Kelas: <?= $jadwal['nama_kelas'] ?> | 
                                        Kode: <?= $jadwal['kode_mk'] ?>
                                    </p>
                                    <p class="text-sm text-gray-500 mt-1">
                                        Dosen: <?= $jadwal['nama_dosen'] ?>
                                    </p>
                                    <div class="flex items-center mt-2 text-sm text-gray-500">
                                        <i class="far fa-clock mr-1"></i>
                                        <?= substr($jadwal['jam_mulai'], 0, 5) ?> - <?= substr($jadwal['jam_selesai'], 0, 5) ?>
                                        <span class="mx-2">|</span>
                                        <i class="fas fa-door-open mr-1"></i>
                                        <?= $jadwal['ruangan'] ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-calendar-times text-4xl mb-3"></i>
                        <p>Tidak ada jadwal untuk hari ini</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Menu -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-th-large mr-2 text-purple-600"></i>
                    Menu Cepat
                </h3>
                <div class="space-y-3">
                    <a href="<?= BASE_URL ?>/modules/mahasiswa/absensi/index.php" 
                       class="block w-full bg-green-50 hover:bg-green-100 text-green-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-clipboard-check mr-2"></i> Absensi
                    </a>
                    <a href="<?= BASE_URL ?>/modules/mahasiswa/riwayat/index.php" 
                       class="block w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-history mr-2"></i> Riwayat Absensi
                    </a>
                    <a href="<?= BASE_URL ?>/modules/mahasiswa/jadwal/index.php" 
                       class="block w-full bg-purple-50 hover:bg-purple-100 text-purple-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-calendar-alt mr-2"></i> Jadwal Kuliah
                    </a>
                    <a href="<?= BASE_URL ?>/modules/mahasiswa/profile/index.php" 
                       class="block w-full bg-gray-50 hover:bg-gray-100 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-user-circle mr-2"></i> Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistik Per Mata Kuliah -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-chart-bar mr-2 text-blue-600"></i>
                Statistik Kehadiran Per Mata Kuliah
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Total Sesi</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Hadir</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Persentase</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($stat = mysqli_fetch_assoc($statistikMK)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= $stat['nama_mk'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= $stat['kode_mk'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 text-center"><?= $stat['total_sesi'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 text-center"><?= $stat['total_hadir'] ?></td>
                            <td class="px-4 py-3 text-sm font-semibold text-center">
                                <?php
                                $persen = $stat['persentase'] ?? 0;
                                $color = $persen >= 75 ? 'text-green-600' : ($persen >= 50 ? 'text-yellow-600' : 'text-red-600');
                                ?>
                                <span class="<?= $color ?>"><?= $persen ?>%</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <?php
                                    $bgColor = $persen >= 75 ? 'bg-green-500' : ($persen >= 50 ? 'bg-yellow-500' : 'bg-red-500');
                                    ?>
                                    <div class="<?= $bgColor ?> h-2 rounded-full" style="width: <?= $persen ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Riwayat Absensi Terakhir -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-history mr-2 text-gray-600"></i>
                    Riwayat Absensi Terakhir
                </h3>
                <a href="<?= BASE_URL ?>/modules/mahasiswa/riwayat/index.php" 
                   class="text-sm text-blue-600 hover:text-blue-800">
                    Lihat Semua →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($riwayat = mysqli_fetch_assoc($riwayatAbsensi)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm">
                                <div class="font-medium text-gray-900"><?= $riwayat['nama_mk'] ?></div>
                                <div class="text-gray-500 text-xs"><?= $riwayat['nama_dosen'] ?></div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?= formatTanggal($riwayat['tanggal']) ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?= date('H:i', strtotime($riwayat['waktu_absensi'])) ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="status-badge status-<?= $riwayat['status_absensi'] ?>">
                                    <?= ucfirst($riwayat['status_absensi']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>