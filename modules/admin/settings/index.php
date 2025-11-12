<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Pengaturan Sistem - Admin';

$errors = [];
$success = false;

// Get current settings
$settingsQuery = "SELECT * FROM settings";
$settingsResult = mysqli_query($conn, $settingsQuery);
$currentSettings = [];
while ($row = mysqli_fetch_assoc($settingsResult)) {
    $currentSettings[$row['setting_key']] = $row['setting_value'];
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kampusLat = clean($_POST['kampus_latitude']);
    $kampusLon = clean($_POST['kampus_longitude']);
    $radiusAbsensi = intval($_POST['radius_absensi']);
    $namaKampus = clean($_POST['nama_kampus']);
    $toleransiTerlambat = intval($_POST['toleransi_terlambat']);
    
    // Validation
    if (!validateCoordinates($kampusLat, $kampusLon)) {
        $errors[] = 'Koordinat GPS tidak valid';
    }
    
    if ($radiusAbsensi < 10 || $radiusAbsensi > 5000) {
        $errors[] = 'Radius absensi harus antara 10-5000 meter';
    }
    
    if (!validateRequired($namaKampus)) {
        $errors[] = 'Nama kampus harus diisi';
    }
    
    if (empty($errors)) {
        // Update settings
        $updates = [
            'kampus_latitude' => $kampusLat,
            'kampus_longitude' => $kampusLon,
            'radius_absensi' => $radiusAbsensi,
            'nama_kampus' => $namaKampus,
            'toleransi_terlambat' => $toleransiTerlambat
        ];
        
        foreach ($updates as $key => $value) {
            $updateQuery = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'ss', $value, $key);
            mysqli_stmt_execute($stmt);
        }
        
        // Log
        $logAction = 'update_settings';
        $logDesc = 'Admin mengupdate pengaturan sistem';
        $logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
        $logStmt = mysqli_prepare($conn, $logQuery);
        $userId = getUserId();
        $ip = $_SERVER['REMOTE_ADDR'];
        $ua = $_SERVER['HTTP_USER_AGENT'];
        mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
        mysqli_stmt_execute($logStmt);
        
        setFlash(FLASH_SUCCESS, 'Pengaturan berhasil disimpan!');
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
include '../../../includes/sidebar.php'; // TAMBAHKAN INI
?>

<div class="lg:ml-64 min-h-screen bg-gray-50 py-8"> <!-- TAMBAHKAN lg:ml-64 -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-4">
            <a href="<?= BASE_URL ?>/modules/admin/index.php" class="hover:text-blue-600">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-gray-900">Pengaturan Sistem</span>
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Pengaturan Sistem</h1>
            <p class="text-gray-600 mt-2">Konfigurasi lokasi kampus dan sistem absensi</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Terdapat kesalahan:</h3>
                    <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($flash = getFlash()): ?>
        <div class="bg-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-50 border-l-4 border-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-500 p-4 mb-6 alert-auto-hide">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-<?= $flash['type'] === FLASH_SUCCESS ? 'check' : 'times' ?>-circle text-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-<?= $flash['type'] === FLASH_SUCCESS ? 'green' : 'red' ?>-700"><?= $flash['message'] ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Map Preview -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-map-marker-alt text-red-500 mr-2"></i>
                        Lokasi Kampus
                    </h3>
                    
                    <!-- Map Container -->
                    <div id="map" class="w-full h-96 rounded-lg border border-gray-300 mb-4"></div>
                    
                    <!-- Instructions -->
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-500"></i>
                            </div>
                            <div class="ml-3 text-sm text-blue-700">
                                <p class="font-semibold mb-1">Cara Mendapatkan Koordinat:</p>
                                <ol class="list-decimal list-inside space-y-1">
                                    <li>Buka Google Maps di browser</li>
                                    <li>Cari lokasi kampus Anda</li>
                                    <li>Klik kanan pada lokasi → Pilih koordinat yang muncul</li>
                                    <li>Copy koordinat (format: -6.200000, 106.816666)</li>
                                    <li>Paste ke form di samping</li>
                                </ol>
                                <p class="mt-2">
                                    <a href="https://www.google.com/maps" target="_blank" class="underline hover:text-blue-800">
                                        Buka Google Maps →
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Location Button -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-crosshairs text-purple-500 mr-2"></i>
                        Deteksi Lokasi Otomatis
                    </h3>
                    <button onclick="getCurrentLocation()" 
                        class="w-full bg-purple-600 hover:bg-purple-700 text-white py-3 rounded-lg font-semibold transition">
                        <i class="fas fa-map-marked-alt mr-2"></i>
                        Gunakan Lokasi Saya Sekarang
                    </button>
                    <p class="text-xs text-gray-500 mt-3 text-center">
                        Akan menggunakan GPS browser untuk mendeteksi lokasi Anda saat ini
                    </p>
                </div>
            </div>

            <!-- Right: Settings Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Pengaturan</h3>
                    
                    <form method="POST" action="" id="settingsForm">
                        <!-- Nama Kampus -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Nama Kampus <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama_kampus" required 
                                value="<?= $currentSettings['nama_kampus'] ?? '' ?>"
                                placeholder="Universitas Example"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <!-- Latitude -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Latitude <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="kampus_latitude" id="latitude" required 
                                value="<?= $currentSettings['kampus_latitude'] ?? '' ?>"
                                placeholder="-6.200000"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <!-- Longitude -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Longitude <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="kampus_longitude" id="longitude" required 
                                value="<?= $currentSettings['kampus_longitude'] ?? '' ?>"
                                placeholder="106.816666"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <!-- Radius -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Radius Absensi (meter) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="radius_absensi" id="radius" required 
                                value="<?= $currentSettings['radius_absensi'] ?? 100 ?>"
                                min="10" max="5000"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Jarak maksimal mahasiswa dari kampus (10-5000m)</p>
                        </div>

                        <!-- Toleransi Terlambat -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Toleransi Keterlambatan (menit) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="toleransi_terlambat" required 
                                value="<?= $currentSettings['toleransi_terlambat'] ?? 15 ?>"
                                min="0" max="60"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Menit setelah jam mulai sebelum status berubah "Terlambat"</p>
                        </div>

                        <!-- Preview Button -->
                        <button type="button" onclick="previewLocation()" 
                            class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 py-2 rounded-lg font-medium mb-3 transition">
                            <i class="fas fa-eye mr-2"></i>Preview di Map
                        </button>

                        <!-- Submit Button -->
                        <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-semibold transition">
                            <i class="fas fa-save mr-2"></i>Simpan Pengaturan
                        </button>
                    </form>
                </div>

                <!-- Info Card -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                        </div>
                        <div class="ml-3 text-sm text-yellow-800">
                            <p class="font-semibold mb-1">Perhatian!</p>
                            <p>Perubahan radius akan mempengaruhi validasi absensi mahasiswa. Pastikan koordinat dan radius sudah sesuai sebelum menyimpan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/geolocation.js"></script>

<script>
let map;
let marker;
let circle;

// Initialize map
document.addEventListener('DOMContentLoaded', function() {
    // Default: Universitas Cendekia Abditama - Kelapa Dua, Tangerang
    const lat = parseFloat(document.getElementById('latitude').value) || -6.2289597;
    const lon = parseFloat(document.getElementById('longitude').value) || 106.6125293;
    const radius = parseInt(document.getElementById('radius').value) || 100;
    
    map = L.map('map').setView([lat, lon], 16);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    marker = L.marker([lat, lon], {
        draggable: true
    }).addTo(map);
    
    circle = L.circle([lat, lon], {
        color: 'blue',
        fillColor: '#3b82f6',
        fillOpacity: 0.2,
        radius: radius
    }).addTo(map);
    
    // Update coordinates when marker is dragged
    marker.on('dragend', function(e) {
        const position = marker.getLatLng();
        document.getElementById('latitude').value = position.lat.toFixed(6);
        document.getElementById('longitude').value = position.lng.toFixed(6);
        circle.setLatLng(position);
    });
    
    // Update radius when input changes
    document.getElementById('radius').addEventListener('change', function() {
        circle.setRadius(parseInt(this.value));
    });
});

// Preview location
function previewLocation() {
    const lat = parseFloat(document.getElementById('latitude').value);
    const lon = parseFloat(document.getElementById('longitude').value);
    const radius = parseInt(document.getElementById('radius').value);
    
    if (isNaN(lat) || isNaN(lon)) {
        alert('Koordinat tidak valid!');
        return;
    }
    
    map.setView([lat, lon], 16);
    marker.setLatLng([lat, lon]);
    circle.setLatLng([lat, lon]);
    circle.setRadius(radius);
}

// Get current location
async function getCurrentLocation() {
    try {
        const position = await geoLocation.getCurrentPosition();
        
        document.getElementById('latitude').value = position.latitude.toFixed(6);
        document.getElementById('longitude').value = position.longitude.toFixed(6);
        
        map.setView([position.latitude, position.longitude], 16);
        marker.setLatLng([position.latitude, position.longitude]);
        circle.setLatLng([position.latitude, position.longitude]);
        
        // Show success message
        showToast('Lokasi berhasil terdeteksi!', 'success');
    } catch (error) {
        showToast(error.message, 'error');
    }
}

// Simple toast function
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white font-medium z-50 transform transition-transform duration-300 ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 'bg-blue-500'
    }`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}
</script>

<?php include '../../../includes/footer.php'; ?>