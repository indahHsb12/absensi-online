<?php
require_once '../../config/config.php';
require_once '../../config/constants.php';
require_once '../../helpers/functions.php';
require_once '../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

$pageTitle = 'Dashboard Admin - Absensi Online';

// Get statistics
// Total Users
$totalUsersQuery = "SELECT COUNT(*) as total FROM users WHERE status = 'aktif'";
$totalUsersResult = mysqli_query($conn, $totalUsersQuery);
$totalUsers = mysqli_fetch_assoc($totalUsersResult)['total'];

// Total Mahasiswa
$totalMahasiswaQuery = "SELECT COUNT(*) as total FROM mahasiswa m 
                        JOIN users u ON m.user_id = u.id 
                        WHERE u.status = 'aktif'";
$totalMahasiswaResult = mysqli_query($conn, $totalMahasiswaQuery);
$totalMahasiswa = mysqli_fetch_assoc($totalMahasiswaResult)['total'];

// Total Dosen
$totalDosenQuery = "SELECT COUNT(*) as total FROM dosen d 
                    JOIN users u ON d.user_id = u.id 
                    WHERE u.status = 'aktif'";
$totalDosenResult = mysqli_query($conn, $totalDosenQuery);
$totalDosen = mysqli_fetch_assoc($totalDosenResult)['total'];

// Total Mata Kuliah
$totalMataKuliahQuery = "SELECT COUNT(*) as total FROM mata_kuliah";
$totalMataKuliahResult = mysqli_query($conn, $totalMataKuliahQuery);
$totalMataKuliah = mysqli_fetch_assoc($totalMataKuliahResult)['total'];

// Total Kelas
$totalKelasQuery = "SELECT COUNT(*) as total FROM kelas";
$totalKelasResult = mysqli_query($conn, $totalKelasQuery);
$totalKelas = mysqli_fetch_assoc($totalKelasResult)['total'];

// Absensi hari ini
$today = date('Y-m-d');
$absensiHariIniQuery = "SELECT COUNT(*) as total FROM absensi a
                        JOIN sesi_absensi s ON a.sesi_absensi_id = s.id
                        WHERE DATE(s.tanggal) = '$today'";
$absensiHariIniResult = mysqli_query($conn, $absensiHariIniQuery);
$absensiHariIni = mysqli_fetch_assoc($absensiHariIniResult)['total'];

// Sesi aktif hari ini
$sesiAktifQuery = "SELECT COUNT(*) as total FROM sesi_absensi 
                   WHERE DATE(tanggal) = '$today' AND status_sesi = 'buka'";
$sesiAktifResult = mysqli_query($conn, $sesiAktifQuery);
$sesiAktif = mysqli_fetch_assoc($sesiAktifResult)['total'];

// Recent activities (logs)
$recentLogsQuery = "SELECT l.*, u.nama_lengkap, u.username 
                    FROM logs l
                    LEFT JOIN users u ON l.user_id = u.id
                    ORDER BY l.created_at DESC
                    LIMIT 10";
$recentLogs = mysqli_query($conn, $recentLogsQuery);

// Absensi statistics for chart (last 7 days)
$chartQuery = "SELECT DATE(s.tanggal) as tanggal, COUNT(a.id) as total
               FROM sesi_absensi s
               LEFT JOIN absensi a ON s.id = a.sesi_absensi_id
               WHERE s.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
               GROUP BY DATE(s.tanggal)
               ORDER BY s.tanggal ASC";
$chartData = mysqli_query($conn, $chartQuery);

$dates = [];
$totals = [];
while ($row = mysqli_fetch_assoc($chartData)) {
    $dates[] = date('d M', strtotime($row['tanggal']));
    $totals[] = $row['total'];
}

include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php'; // TAMBAHKAN INI
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8"> <!-- TAMBAHKAN lg:ml-64 -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard Admin</h1>
            <p class="text-gray-600 mt-2">Selamat datang, <?= getUserName() ?>!</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Users -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Users</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalUsers ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-gray-600">Mahasiswa: <?= $totalMahasiswa ?> | Dosen: <?= $totalDosen ?></span>
                </div>
            </div>

            <!-- Total Mata Kuliah -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Mata Kuliah</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalMataKuliah ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-book text-green-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" 
                       class="text-sm text-green-600 hover:text-green-700">
                        Kelola Mata Kuliah →
                    </a>
                </div>
            </div>

            <!-- Total Kelas -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Total Kelas</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $totalKelas ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chalkboard text-purple-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
                       class="text-sm text-purple-600 hover:text-purple-700">
                        Kelola Kelas →
                    </a>
                </div>
            </div>

            <!-- Absensi Hari Ini -->
            <div class="bg-white rounded-xl shadow-md p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Absensi Hari Ini</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $absensiHariIni ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-orange-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-gray-600">Sesi Aktif: <?= $sesiAktif ?></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Chart: Absensi 7 Hari Terakhir -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-chart-line mr-2 text-blue-600"></i>
                    Statistik Absensi 7 Hari Terakhir
                </h3>
                <div style="position: relative; height: 300px;">
                    <canvas id="absensiChart"></canvas>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-bolt mr-2 text-yellow-600"></i>
                    Quick Actions
                </h3>
                <div class="space-y-3">
                    <a href="<?= BASE_URL ?>/modules/admin/users/create.php" 
                       class="block w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-user-plus mr-2"></i> Tambah User
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/create.php" 
                       class="block w-full bg-green-50 hover:bg-green-100 text-green-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-book-medical mr-2"></i> Tambah Mata Kuliah
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/kelas/create.php" 
                       class="block w-full bg-purple-50 hover:bg-purple-100 text-purple-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-plus-circle mr-2"></i> Buat Kelas Baru
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/laporan/index.php" 
                       class="block w-full bg-orange-50 hover:bg-orange-100 text-orange-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-file-export mr-2"></i> Export Laporan
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/settings/index.php" 
                       class="block w-full bg-gray-50 hover:bg-gray-100 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition">
                        <i class="fas fa-cog mr-2"></i> Pengaturan Sistem
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="mt-6 bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-history mr-2 text-gray-600"></i>
                Aktivitas Terbaru
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aktivitas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Deskripsi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">IP Address</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($log = mysqli_fetch_assoc($recentLogs)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm">
                                <div class="font-medium text-gray-900"><?= $log['nama_lengkap'] ?? 'System' ?></div>
                                <div class="text-gray-500 text-xs"><?= $log['username'] ?? '-' ?></div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-medium">
                                    <?= $log['action'] ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= $log['description'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-500"><?= $log['ip_address'] ?></td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Wait for DOM and Chart.js to be ready
document.addEventListener('DOMContentLoaded', function() {
    // Chart Configuration
    const ctx = document.getElementById('absensiChart');
    
    if (ctx) {
        const absensiChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($dates) ?>,
                datasets: [{
                    label: 'Jumlah Absensi',
                    data: <?= json_encode($totals) ?>,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    },
                    tooltip: {
                        enabled: true,
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        },
                        grid: {
                            display: true
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>