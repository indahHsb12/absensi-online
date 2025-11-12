<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';
require_once '../../helpers/validation.php';

// Require dosen role
requireRole(ROLE_DOSEN);

$pageTitle = 'Dashboard Dosen - Absensi Online';

// Get dosen ID
$userId = getUserId();
$dosenQuery = "SELECT * FROM dosen WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $dosenQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosenId = $dosenData['id'];

// Get statistics
// Total Kelas yang diampu
$totalKelasQuery = "SELECT COUNT(*) as total FROM kelas WHERE dosen_id = ?";
$stmt = mysqli_prepare($conn, $totalKelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$totalKelas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Sesi absensi hari ini
$today = date('Y-m-d');
$sesiHariIniQuery = "SELECT COUNT(*) as total FROM sesi_absensi 
                     WHERE dosen_id = ? AND DATE(tanggal) = ?";
$stmt = mysqli_prepare($conn, $sesiHariIniQuery);
mysqli_stmt_bind_param($stmt, 'is', $dosenId, $today);
mysqli_stmt_execute($stmt);
$sesiHariIni = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Sesi aktif (buka)
$sesiAktifQuery = "SELECT COUNT(*) as total FROM sesi_absensi 
                   WHERE dosen_id = ? AND status_sesi = 'buka'";
$stmt = mysqli_prepare($conn, $sesiAktifQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$sesiAktif = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Total mahasiswa yang diabsen hari ini
$mahasiswaAbsenQuery = "SELECT COUNT(DISTINCT a.mahasiswa_id) as total 
                        FROM absensi a
                        JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
                        WHERE s.dosen_id = ? AND DATE(s.tanggal) = ?";
$stmt = mysqli_prepare($conn, $mahasiswaAbsenQuery);
mysqli_stmt_bind_param($stmt, 'is', $dosenId, $today);
mysqli_stmt_execute($stmt);
$mahasiswaAbsen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Kelas yang diampu
$kelasQuery = "SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks,
               (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = k.id) as jumlah_mahasiswa
               FROM kelas k
               JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
               WHERE k.dosen_id = ?
               ORDER BY mk.nama_mk ASC";
$stmt = mysqli_prepare($conn, $kelasQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_stmt_get_result($stmt);

// Jadwal hari ini
$hariIni = date('l'); // English day name
$hariIndo = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];
$hari = $hariIndo[$hariIni];

$jadwalQuery = "SELECT j.*, k.nama_kelas, mk.nama_mk, mk.kode_mk
                FROM jadwal j
                JOIN kelas k ON j.kelas_id = k.id
                JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                WHERE k.dosen_id = ? AND j.hari = ?
                ORDER BY j.jam_mulai ASC";
$stmt = mysqli_prepare($conn, $jadwalQuery);
mysqli_stmt_bind_param($stmt, 'is', $dosenId, $hari);
mysqli_stmt_execute($stmt);
$jadwalHariIni = mysqli_stmt_get_result($stmt);

// Recent sesi absensi
$recentSesiQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk,
                    (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id) as jumlah_absensi,
                    (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = s.kelas_id) as total_mahasiswa
                    FROM sesi_absensi s
                    JOIN kelas k ON s.kelas_id = k.id
                    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                    WHERE s.dosen_id = ?
                    ORDER BY s.created_at DESC
                    LIMIT 5";
$stmt = mysqli_prepare($conn, $recentSesiQuery);
mysqli_stmt_bind_param($stmt, 'i', $dosenId);
mysqli_stmt_execute($stmt);
$recentSesi = mysqli_stmt_get_result($stmt);

include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard Dosen</h1>
            <p class="text-gray-600 mt-2">Selamat datang, <?= getUserName() ?>!</p>
            <p class="text-sm text-gray-500">NIP: <?= $dosenData['nip'] ?></p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Kelas Diampu</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalKelas ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chalkboard-teacher text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Sesi Hari Ini -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Sesi Hari Ini</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $sesiHariIni ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-check text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Sesi Aktif -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Sesi Aktif</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $sesiAktif ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-door-open text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Mahasiswa Absen Hari Ini -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Mahasiswa Absen</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $mahasiswaAbsen ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-user-check text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Jadwal Hari Ini -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-calendar-day mr-2 text-blue-600"></i>
                        Jadwal Hari Ini (<?= $hari ?>)
                    </h3>
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php" 
                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        <i class="fas fa-plus mr-1"></i> Buat Sesi
                    </a>
                </div>
                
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
                                    <div class="flex items-center mt-2 text-sm text-gray-500">
                                        <i class="far fa-clock mr-1"></i>
                                        <?= substr($jadwal['jam_mulai'], 0, 5) ?> - <?= substr($jadwal['jam_selesai'], 0, 5) ?>
                                        <span class="mx-2">|</span>
                                        <i class="fas fa-door-open mr-1"></i>
                                        <?= $jadwal['ruangan'] ?>
                                    </div>
                                </div>
                                <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php?kelas_id=<?= $jadwal['kelas_id'] ?>" 
                                   class="ml-4 bg-green-50 hover:bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm">
                                    Buka Sesi
                                </a>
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
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" 
                       class="block w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-list mr-2"></i> Daftar Sesi Absensi
                    </a>
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php" 
                       class="block w-full bg-green-50 hover:bg-green-100 text-green-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-plus-circle mr-2"></i> Buat Sesi Baru
                    </a>
                    <a href="<?= BASE_URL ?>/modules/dosen/rekap/index.php" 
                       class="block w-full bg-purple-50 hover:bg-purple-100 text-purple-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-chart-bar mr-2"></i> Rekap Absensi
                    </a>
                    <a href="<?= BASE_URL ?>/modules/dosen/profile/index.php" 
                       class="block w-full bg-gray-50 hover:bg-gray-100 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-user-circle mr-2"></i> Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Kelas yang Diampu -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-chalkboard mr-2 text-blue-600"></i>
                Kelas yang Diampu
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php while ($kelas = mysqli_fetch_assoc($kelasList)): ?>
                <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition">
                    <h4 class="font-semibold text-gray-900"><?= $kelas['nama_mk'] ?></h4>
                    <p class="text-sm text-gray-600 mt-1">
                        Kelas: <?= $kelas['nama_kelas'] ?> | 
                        Kode: <?= $kelas['kode_mk'] ?>
                    </p>
                    <div class="mt-3 flex items-center justify-between">
                        <span class="text-xs text-gray-500">
                            <i class="fas fa-users mr-1"></i>
                            <?= $kelas['jumlah_mahasiswa'] ?> Mahasiswa
                        </span>
                        <span class="text-xs text-gray-500">
                            <i class="fas fa-book mr-1"></i>
                            <?= $kelas['sks'] ?> SKS
                        </span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Recent Sesi Absensi -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-history mr-2 text-gray-600"></i>
                Sesi Absensi Terbaru
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Absensi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($sesi = mysqli_fetch_assoc($recentSesi)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= $sesi['nama_mk'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= $sesi['nama_kelas'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= formatTanggal($sesi['tanggal']) ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?= substr($sesi['jam_buka'], 0, 5) ?>
                                <?= $sesi['jam_tutup'] ? ' - ' . substr($sesi['jam_tutup'], 0, 5) : '' ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?= $sesi['jumlah_absensi'] ?> / <?= $sesi['total_mahasiswa'] ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <?php if ($sesi['status_sesi'] === 'buka'): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">
                                        <i class="fas fa-circle text-green-500 mr-1" style="font-size: 6px;"></i>
                                        Buka
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs font-medium">
                                        Tutup
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/detail.php?id=<?= $sesi['id'] ?>" 
                                   class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-eye"></i>
                                </a>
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