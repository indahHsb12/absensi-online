<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require dosen role
requireRole(ROLE_DOSEN);

$pageTitle = 'Detail Sesi Absensi - Absensi Online';

// Get dosen ID
$userId = getUserId();
$dosenQuery = "SELECT * FROM dosen WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $dosenQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$dosenData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosenId = $dosenData['id'];

// Get sesi ID
$sesiId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get sesi data
$sesiQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, mk.sks,
              j.ruangan, j.jam_mulai as jadwal_jam_mulai, j.jam_selesai as jadwal_jam_selesai
              FROM sesi_absensi s
              JOIN kelas k ON s.kelas_id = k.id
              JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
              LEFT JOIN jadwal j ON s.jadwal_id = j.id
              WHERE s.id = ? AND s.dosen_id = ?";
$stmt = mysqli_prepare($conn, $sesiQuery);
mysqli_stmt_bind_param($stmt, 'ii', $sesiId, $dosenId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    redirect('/modules/dosen/sesi-absensi/index.php');
}

$sesi = mysqli_fetch_assoc($result);

// Get mahasiswa list with absensi status
$mahasiswaQuery = "SELECT m.*, u.nama_lengkap, u.email,
                   a.id as absensi_id, a.waktu_absensi, a.latitude, a.longitude, 
                   a.jarak_dari_kampus, a.status_absensi, a.keterangan
                   FROM kelas_mahasiswa km
                   JOIN mahasiswa m ON km.mahasiswa_id = m.id
                   JOIN users u ON m.user_id = u.id
                   LEFT JOIN absensi a ON m.id = a.mahasiswa_id AND a.sesi_absensi_id = ?
                   WHERE km.kelas_id = ?
                   ORDER BY u.nama_lengkap ASC";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'ii', $sesiId, $sesi['kelas_id']);
mysqli_stmt_execute($stmt);
$mahasiswaList = mysqli_stmt_get_result($stmt);

// Calculate statistics
$totalMahasiswa = 0;
$sudahAbsen = 0;
$belumAbsen = 0;
$statusCount = [
    'hadir' => 0,
    'terlambat' => 0,
    'izin' => 0,
    'sakit' => 0,
    'alpha' => 0
];

mysqli_data_seek($mahasiswaList, 0);
while ($mhs = mysqli_fetch_assoc($mahasiswaList)) {
    $totalMahasiswa++;
    if ($mhs['absensi_id']) {
        $sudahAbsen++;
        $statusCount[$mhs['status_absensi']]++;
    } else {
        $belumAbsen++;
    }
}

$persentaseKehadiran = $totalMahasiswa > 0 ? round(($sudahAbsen / $totalMahasiswa) * 100, 1) : 0;

// Reset pointer
mysqli_data_seek($mahasiswaList, 0);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/dosen/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" class="hover:text-blue-600">Sesi Absensi</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Detail Sesi</span>
        </div>

        <!-- Page Header -->
        <div class="mb-8 flex items-start justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900"><?= $sesi['nama_mk'] ?></h1>
                <p class="text-gray-600 mt-2">
                    <?= $sesi['kode_mk'] ?> - <?= $sesi['nama_kelas'] ?> | 
                    <?= formatTanggal($sesi['tanggal']) ?>
                </p>
            </div>
            <div class="flex items-center space-x-3">
                <?php if ($sesi['status_sesi'] === 'buka'): ?>
                    <button onclick="location.reload()" 
                        class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium transition">
                        <i class="fas fa-sync-alt mr-2"></i>Refresh
                    </button>
                    <button onclick="confirmCloseSesi()" 
                        class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold transition">
                        <i class="fas fa-door-closed mr-2"></i>Tutup Sesi
                    </button>
                <?php else: ?>
                    <span class="px-4 py-2 bg-gray-100 text-gray-800 rounded-lg font-semibold">
                        Sesi Ditutup
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sesi Info Card -->
        <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl shadow-lg p-6 text-white mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div>
                    <p class="text-blue-100 text-sm mb-1">Waktu Buka</p>
                    <p class="text-2xl font-bold"><?= substr($sesi['jam_buka'], 0, 5) ?></p>
                    <?php if ($sesi['jam_tutup']): ?>
                        <p class="text-blue-100 text-xs mt-1">Ditutup: <?= substr($sesi['jam_tutup'], 0, 5) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="text-blue-100 text-sm mb-1">Ruangan</p>
                    <p class="text-xl font-semibold"><?= $sesi['ruangan'] ?? '-' ?></p>
                </div>
                <div>
                    <p class="text-blue-100 text-sm mb-1">SKS</p>
                    <p class="text-2xl font-bold"><?= $sesi['sks'] ?></p>
                </div>
                <div>
                    <p class="text-blue-100 text-sm mb-1">Status</p>
                    <?php if ($sesi['status_sesi'] === 'buka'): ?>
                        <span class="inline-flex items-center px-3 py-1 bg-green-500 text-white rounded-full text-sm font-semibold">
                            <span class="w-2 h-2 bg-white rounded-full mr-2 pulse"></span>
                            Aktif
                        </span>
                    <?php else: ?>
                        <span class="px-3 py-1 bg-gray-500 text-white rounded-full text-sm font-semibold">
                            Ditutup
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($sesi['materi']): ?>
            <div class="mt-4 pt-4 border-t border-white border-opacity-20">
                <p class="text-blue-100 text-sm mb-1">Materi:</p>
                <p class="text-white"><?= $sesi['materi'] ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Total</p>
                <p class="text-3xl font-bold text-gray-900"><?= $totalMahasiswa ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Sudah Absen</p>
                <p class="text-3xl font-bold text-blue-600"><?= $sudahAbsen ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Hadir</p>
                <p class="text-3xl font-bold text-green-600"><?= $statusCount['hadir'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Terlambat</p>
                <p class="text-3xl font-bold text-yellow-600"><?= $statusCount['terlambat'] ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Belum Absen</p>
                <p class="text-3xl font-bold text-red-600"><?= $belumAbsen ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-sm text-gray-600">Persentase</p>
                <p class="text-3xl font-bold text-purple-600"><?= $persentaseKehadiran ?>%</p>
            </div>
        </div>

        <!-- Mahasiswa List -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-users mr-2 text-blue-600"></i>
                    Daftar Mahasiswa
                </h3>
                <button onclick="window.print()" class="text-sm text-blue-600 hover:text-blue-800 no-print">
                    <i class="fas fa-print mr-1"></i>Cetak
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NIM</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu Absensi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jarak</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php 
                        $no = 1;
                        while ($mhs = mysqli_fetch_assoc($mahasiswaList)): 
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= $mhs['nim'] ?></td>
                            <td class="px-6 py-4 text-sm">
                                <div class="font-medium text-gray-900"><?= $mhs['nama_lengkap'] ?></div>
                                <div class="text-gray-500 text-xs"><?= $mhs['email'] ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php if ($mhs['waktu_absensi']): ?>
                                    <?= date('H:i:s', strtotime($mhs['waktu_absensi'])) ?>
                                <?php else: ?>
                                    <span class="text-red-500">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php if ($mhs['jarak_dari_kampus']): ?>
                                    <?= round($mhs['jarak_dari_kampus']) ?> m
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if ($mhs['status_absensi']): ?>
                                    <span class="status-badge status-<?= $mhs['status_absensi'] ?>">
                                        <?= ucfirst($mhs['status_absensi']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs font-medium">
                                        Belum Absen
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm no-print">
                                <?php if ($mhs['absensi_id']): ?>
                                    <button onclick="showDetail(<?= $mhs['absensi_id'] ?>)" 
                                        class="text-blue-600 hover:text-blue-800" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal (Placeholder) -->
<div id="detailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-900">Detail Absensi</h3>
            <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="modalContent"></div>
    </div>
</div>

<script>
function confirmCloseSesi() {
    if (confirm('Apakah Anda yakin ingin menutup sesi ini?\n\nMahasiswa tidak akan bisa melakukan absensi lagi setelah sesi ditutup.')) {
        window.location.href = '<?= BASE_URL ?>/modules/dosen/sesi-absensi/close.php?id=<?= $sesiId ?>';
    }
}

function showDetail(absensiId) {
    // TODO: Implement AJAX to fetch detail
    alert('Detail absensi ID: ' + absensiId);
}

function closeModal() {
    document.getElementById('detailModal').classList.add('hidden');
}

// Auto refresh every 30 seconds if session is active (DISABLED to prevent loop)
// Uncomment jika ingin auto-refresh, tapi pastikan tidak ada error di page
<?php if ($sesi['status_sesi'] === 'buka'): ?>
// setTimeout(() => {
//     location.reload();
// }, 30000);

// Alternative: Manual refresh button
console.log('Auto-refresh disabled. Use manual refresh button.');
<?php endif; ?>
</script>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    
    body {
        background: white;
    }
}
</style>

<?php include '../../../includes/footer.php'; ?>