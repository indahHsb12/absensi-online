<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require mahasiswa role
requireRole(ROLE_MAHASISWA);

$pageTitle = 'Jadwal Kuliah - Absensi Online';

// Get mahasiswa ID
$userId = getUserId();
$mahasiswaQuery = "SELECT * FROM mahasiswa WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$mahasiswaId = $mahasiswaData['id'];

// Get jadwal for all days
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$jadwalPerHari = [];

foreach ($hariList as $hari) {
    $jadwalQuery = "SELECT j.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, mk.sks,
                    u.nama_lengkap as nama_dosen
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
    $result = mysqli_stmt_get_result($stmt);
    
    $jadwalPerHari[$hari] = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $jadwalPerHari[$hari][] = $row;
    }
}

// Get current day
$currentDay = date('l');
$hariIndo = [
    'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
];
$hariIni = $hariIndo[$currentDay];

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Jadwal Kuliah</h1>
            <p class="text-gray-600 mt-2">Jadwal perkuliahan Anda per minggu</p>
        </div>

        <!-- Day Tabs -->
        <div class="bg-white rounded-xl shadow-md mb-6 overflow-hidden">
            <div class="flex overflow-x-auto">
                <?php foreach ($hariList as $hari): ?>
                <button onclick="showDay('<?= $hari ?>')" 
                    id="tab-<?= $hari ?>"
                    class="flex-1 px-6 py-4 text-center font-medium transition border-b-2 whitespace-nowrap
                           <?= $hari === $hariIni ? 'border-blue-600 text-blue-600 bg-blue-50' : 'border-transparent text-gray-600 hover:bg-gray-50' ?>">
                    <?= $hari ?>
                    <?php if ($hari === $hariIni): ?>
                        <span class="ml-2 px-2 py-1 bg-blue-600 text-white text-xs rounded-full">Hari Ini</span>
                    <?php endif; ?>
                    <div class="text-xs text-gray-500 mt-1">
                        <?= count($jadwalPerHari[$hari]) ?> kelas
                    </div>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Jadwal Content -->
        <?php foreach ($hariList as $hari): ?>
        <div id="content-<?= $hari ?>" 
             class="jadwal-content <?= $hari !== $hariIni ? 'hidden' : '' ?>">
            
            <?php if (count($jadwalPerHari[$hari]) > 0): ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php foreach ($jadwalPerHari[$hari] as $jadwal): ?>
                    <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition">
                        <!-- Time Badge -->
                        <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-6 py-4 text-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-2xl font-bold">
                                        <?= substr($jadwal['jam_mulai'], 0, 5) ?> - <?= substr($jadwal['jam_selesai'], 0, 5) ?>
                                    </div>
                                    <div class="text-sm text-blue-100 mt-1">
                                        <i class="fas fa-door-open mr-1"></i>
                                        <?= $jadwal['ruangan'] ?>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-blue-100">SKS</div>
                                    <div class="text-2xl font-bold"><?= $jadwal['sks'] ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Content -->
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-2">
                                <?= $jadwal['nama_mk'] ?>
                            </h3>
                            <div class="space-y-2 text-sm text-gray-600">
                                <div class="flex items-center">
                                    <i class="fas fa-tag w-5 text-gray-400"></i>
                                    <span>Kode: <?= $jadwal['kode_mk'] ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-users w-5 text-gray-400"></i>
                                    <span>Kelas: <?= $jadwal['nama_kelas'] ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-chalkboard-teacher w-5 text-gray-400"></i>
                                    <span><?= $jadwal['nama_dosen'] ?></span>
                                </div>
                            </div>
                            
                            <!-- Duration -->
                            <?php
                            $jamMulai = strtotime($jadwal['jam_mulai']);
                            $jamSelesai = strtotime($jadwal['jam_selesai']);
                            $durasi = ($jamSelesai - $jamMulai) / 60; // in minutes
                            ?>
                            <div class="mt-4 pt-4 border-t border-gray-200">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-600">
                                        <i class="far fa-clock mr-1"></i>
                                        Durasi: <?= $durasi ?> menit
                                    </span>
                                    <?php if ($hari === $hariIni): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                            Hari Ini
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-md p-12 text-center">
                    <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-900 mb-2">Tidak Ada Jadwal</h3>
                    <p class="text-gray-600">Tidak ada jadwal kuliah untuk hari <?= $hari ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <!-- Summary Card -->
        <div class="mt-8 bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl shadow-lg p-6 text-white">
            <h3 class="text-xl font-bold mb-4">
                <i class="fas fa-chart-pie mr-2"></i>
                Ringkasan Jadwal Mingguan
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <?php
                $totalKelas = 0;
                $totalSKS = 0;
                $totalJam = 0;
                
                foreach ($jadwalPerHari as $jadwals) {
                    foreach ($jadwals as $j) {
                        $totalKelas++;
                        $totalSKS += $j['sks'];
                        $jamMulai = strtotime($j['jam_mulai']);
                        $jamSelesai = strtotime($j['jam_selesai']);
                        $totalJam += ($jamSelesai - $jamMulai) / 3600;
                    }
                }
                ?>
                <div class="bg-white bg-opacity-20 rounded-lg p-4 text-center">
                    <div class="text-3xl font-bold"><?= $totalKelas ?></div>
                    <div class="text-sm text-blue-100 mt-1">Total Kelas</div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-4 text-center">
                    <div class="text-3xl font-bold"><?= $totalSKS ?></div>
                    <div class="text-sm text-blue-100 mt-1">Total SKS</div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-4 text-center">
                    <div class="text-3xl font-bold"><?= number_format($totalJam, 1) ?></div>
                    <div class="text-sm text-blue-100 mt-1">Total Jam</div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-4 text-center">
                    <div class="text-3xl font-bold"><?= count(array_filter($jadwalPerHari, function($j) { return count($j) > 0; })) ?></div>
                    <div class="text-sm text-blue-100 mt-1">Hari Aktif</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showDay(hari) {
    // Hide all content
    document.querySelectorAll('.jadwal-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Remove active state from all tabs
    document.querySelectorAll('[id^="tab-"]').forEach(tab => {
        tab.classList.remove('border-blue-600', 'text-blue-600', 'bg-blue-50');
        tab.classList.add('border-transparent', 'text-gray-600');
    });
    
    // Show selected content
    document.getElementById('content-' + hari).classList.remove('hidden');
    
    // Activate selected tab
    const activeTab = document.getElementById('tab-' + hari);
    activeTab.classList.remove('border-transparent', 'text-gray-600');
    activeTab.classList.add('border-blue-600', 'text-blue-600', 'bg-blue-50');
}
</script>

<?php include '../../../includes/footer.php'; ?>