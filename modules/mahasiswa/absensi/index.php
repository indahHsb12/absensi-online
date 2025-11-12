<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require mahasiswa role
requireRole(ROLE_MAHASISWA);

$pageTitle = 'Absensi - Absensi Online';

// Get mahasiswa ID
$userId = getUserId();
$mahasiswaQuery = "SELECT * FROM mahasiswa WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $mahasiswaQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$mahasiswaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$mahasiswaId = $mahasiswaData['id'];

// Get settings (lokasi kampus & radius)
$settingsQuery = "SELECT setting_key, setting_value FROM settings 
                  WHERE setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi', 'toleransi_terlambat')";
$settingsResult = mysqli_query($conn, $settingsQuery);
$settings = [];
while ($row = mysqli_fetch_assoc($settingsResult)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$kampusLat = $settings['kampus_latitude'] ?? '-6.200000';
$kampusLon = $settings['kampus_longitude'] ?? '106.816666';
$radiusAbsensi = $settings['radius_absensi'] ?? 100; // meter
$toleransiTerlambat = $settings['toleransi_terlambat'] ?? 15; // menit

// Get sesi ID from URL (if any)
$sesiId = isset($_GET['sesi_id']) ? intval($_GET['sesi_id']) : null;

// Get active sessions for mahasiswa
$today = date('Y-m-d');
$sesiQuery = "SELECT s.*, k.nama_kelas, mk.nama_mk, mk.kode_mk, 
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
              AND s.id NOT IN (SELECT sesi_absensi_id FROM absensi WHERE mahasiswa_id = ?)";

if ($sesiId) {
    $sesiQuery .= " AND s.id = ?";
}

$sesiQuery .= " ORDER BY s.jam_buka ASC";

$stmt = mysqli_prepare($conn, $sesiQuery);
if ($sesiId) {
    mysqli_stmt_bind_param($stmt, 'siii', $today, $mahasiswaId, $mahasiswaId, $sesiId);
} else {
    mysqli_stmt_bind_param($stmt, 'sii', $today, $mahasiswaId, $mahasiswaId);
}
mysqli_stmt_execute($stmt);
$sesiAktif = mysqli_stmt_get_result($stmt);

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Absensi</h1>
            <p class="text-gray-600 mt-2">Lakukan absensi untuk sesi yang sedang aktif</p>
        </div>

        <!-- Info Alert -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700">
                        <strong>Catatan:</strong> Pastikan Anda berada dalam radius <?= $radiusAbsensi ?> meter dari kampus 
                        dan GPS browser Anda aktif untuk melakukan absensi.
                    </p>
                </div>
            </div>
        </div>

        <?php if (mysqli_num_rows($sesiAktif) > 0): ?>
            <!-- Sesi Aktif Cards -->
            <div class="space-y-6">
                <?php while ($sesi = mysqli_fetch_assoc($sesiAktif)): ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <!-- Card Header -->
                    <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-6 text-white">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h3 class="text-xl font-bold mb-2"><?= $sesi['nama_mk'] ?></h3>
                                <p class="text-blue-100 text-sm">
                                    Kelas: <?= $sesi['nama_kelas'] ?> | 
                                    Kode: <?= $sesi['kode_mk'] ?>
                                </p>
                                <p class="text-blue-100 text-sm mt-1">
                                    Dosen: <?= $sesi['nama_dosen'] ?>
                                </p>
                            </div>
                            <span class="px-3 py-1 bg-white text-blue-600 rounded-full text-xs font-semibold pulse">
                                Aktif
                            </span>
                        </div>
                        
                        <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <i class="far fa-calendar mr-1"></i>
                                <?= formatTanggal($sesi['tanggal']) ?>
                            </div>
                            <div>
                                <i class="far fa-clock mr-1"></i>
                                Dibuka: <?= substr($sesi['jam_buka'], 0, 5) ?>
                            </div>
                            <?php if ($sesi['ruangan']): ?>
                            <div>
                                <i class="fas fa-door-open mr-1"></i>
                                <?= $sesi['ruangan'] ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($sesi['jam_mulai']): ?>
                            <div>
                                <i class="fas fa-hourglass-start mr-1"></i>
                                <?= substr($sesi['jam_mulai'], 0, 5) ?> - <?= substr($sesi['jam_selesai'], 0, 5) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($sesi['materi']): ?>
                        <div class="mt-3 p-3 bg-white bg-opacity-20 rounded-lg">
                            <p class="text-sm"><strong>Materi:</strong> <?= $sesi['materi'] ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Card Body -->
                    <div class="p-6">
                        <!-- Location Status -->
                        <div id="location-status-<?= $sesi['id'] ?>" class="mb-6">
                            <div class="bg-gray-100 rounded-lg p-4 text-center">
                                <div class="spinner mx-auto mb-3"></div>
                                <p class="text-gray-600">Mengecek lokasi Anda...</p>
                            </div>
                        </div>
                        
                        <!-- Absensi Form -->
                        <form id="form-absensi-<?= $sesi['id'] ?>" class="hidden">
                            <input type="hidden" name="sesi_id" value="<?= $sesi['id'] ?>">
                            <input type="hidden" name="mahasiswa_id" value="<?= $mahasiswaId ?>">
                            <input type="hidden" name="latitude" id="latitude-<?= $sesi['id'] ?>">
                            <input type="hidden" name="longitude" id="longitude-<?= $sesi['id'] ?>">
                            <input type="hidden" name="jarak" id="jarak-<?= $sesi['id'] ?>">
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Keterangan (Opsional)
                                </label>
                                <textarea name="keterangan" rows="3" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Tambahkan keterangan jika diperlukan..."></textarea>
                            </div>
                            
                            <button type="submit" 
                                class="w-full bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white py-3 rounded-lg font-semibold transition transform hover:scale-105 shadow-lg">
                                <i class="fas fa-check-circle mr-2"></i>
                                Konfirmasi Absensi
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- No Active Session -->
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Tidak Ada Sesi Aktif</h3>
                <p class="text-gray-600 mb-6">
                    Saat ini tidak ada sesi absensi yang sedang buka untuk kelas Anda.
                </p>
                <a href="<?= BASE_URL ?>/modules/mahasiswa/index.php" 
                   class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali ke Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Geolocation Script -->
<script src="<?= BASE_URL ?>/assets/js/geolocation.js"></script>
<script>
// Settings from PHP
const KAMPUS_LAT = <?= $kampusLat ?>;
const KAMPUS_LON = <?= $kampusLon ?>;
const RADIUS_ABSENSI = <?= $radiusAbsensi ?>;

// Initialize geolocation check for each active session
document.addEventListener('DOMContentLoaded', function() {
    <?php
    // Reset sesi query
    mysqli_data_seek($sesiAktif, 0);
    while ($sesi = mysqli_fetch_assoc($sesiAktif)):
    ?>
    checkLocationForSesi(<?= $sesi['id'] ?>);
    <?php endwhile; ?>
});

async function checkLocationForSesi(sesiId) {
    const statusDiv = document.getElementById(`location-status-${sesiId}`);
    const form = document.getElementById(`form-absensi-${sesiId}`);
    
    try {
        // Request permission and get location
        const position = await geoLocation.getCurrentPosition();
        
        // Calculate distance
        const distance = geoLocation.calculateDistance(
            position.latitude,
            position.longitude,
            KAMPUS_LAT,
            KAMPUS_LON
        );
        
        // Store coordinates
        document.getElementById(`latitude-${sesiId}`).value = position.latitude;
        document.getElementById(`longitude-${sesiId}`).value = position.longitude;
        document.getElementById(`jarak-${sesiId}`).value = distance.toFixed(2);
        
        // Check if within radius
        if (distance <= RADIUS_ABSENSI) {
            // Success - within range
            statusDiv.innerHTML = `
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                        </div>
                        <div class="ml-4 flex-1">
                            <h4 class="text-sm font-semibold text-green-800">Lokasi Valid</h4>
                            <p class="text-sm text-green-700 mt-1">
                                Anda berada ${geoLocation.formatDistance(distance)} dari kampus.
                                Silakan lakukan absensi.
                            </p>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-green-700">
                        <div>Latitude: ${position.latitude.toFixed(6)}</div>
                        <div>Longitude: ${position.longitude.toFixed(6)}</div>
                    </div>
                </div>
            `;
            form.classList.remove('hidden');
        } else {
            // Error - outside range
            statusDiv.innerHTML = `
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-times-circle text-red-500 text-2xl"></i>
                        </div>
                        <div class="ml-4 flex-1">
                            <h4 class="text-sm font-semibold text-red-800">Lokasi Di Luar Jangkauan</h4>
                            <p class="text-sm text-red-700 mt-1">
                                Anda berada ${geoLocation.formatDistance(distance)} dari kampus.
                                Maksimal jarak: ${geoLocation.formatDistance(RADIUS_ABSENSI)}.
                            </p>
                            <p class="text-xs text-red-600 mt-2">
                                Silakan mendekat ke kampus untuk melakukan absensi.
                            </p>
                        </div>
                    </div>
                </div>
            `;
        }
        
    } catch (error) {
        statusDiv.innerHTML = `
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-500 text-2xl"></i>
                    </div>
                    <div class="ml-4 flex-1">
                        <h4 class="text-sm font-semibold text-yellow-800">Gagal Mengakses Lokasi</h4>
                        <p class="text-sm text-yellow-700 mt-1">${error.message}</p>
                        <button onclick="checkLocationForSesi(${sesiId})" 
                            class="mt-3 text-sm text-yellow-800 underline hover:text-yellow-900">
                            Coba Lagi
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
}

// Handle form submission
document.querySelectorAll('[id^="form-absensi-"]').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
        
        try {
            // Prepare form data
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            // Send AJAX request
            const response = await fetch('<?= BASE_URL ?>/modules/mahasiswa/absensi/submit.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Success
                app.showToast(result.message, 'success');
                
                // Redirect after 2 seconds
                setTimeout(() => {
                    window.location.href = '<?= BASE_URL ?>/modules/mahasiswa/riwayat/index.php';
                }, 2000);
            } else {
                // Error
                app.showToast(result.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
            
        } catch (error) {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat mengirim data', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
});
</script>

<?php include '../../../includes/footer.php'; ?>