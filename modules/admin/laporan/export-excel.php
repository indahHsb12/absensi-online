<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

// Require admin role
requireRole(ROLE_ADMIN);

// Get filters from URL
$startDate = isset($_GET['start_date']) ? clean($_GET['start_date']) : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? clean($_GET['end_date']) : date('Y-m-d');
$filterKelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : null;
$filterMataKuliah = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;

// Generate report data
function generateExcelData($startDate, $endDate, $kelasId = null, $mataKuliahId = null) {
    global $conn;
    
    $query = "SELECT 
                s.tanggal,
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
    return mysqli_stmt_get_result($stmt);
}

// Generate Excel file
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_absensi_' . date('Y-m-d') . '.xls"');

// Excel content
echo "<html>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<style>";
echo "td { border: 1px solid #ddd; padding: 8px; }";
echo "th { border: 1px solid #ddd; padding: 8px; background-color: #f2f2f2; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h2>Laporan Absensi</h2>";
echo "<p>Periode: " . formatTanggal($startDate) . " - " . formatTanggal($endDate) . "</p>";
echo "<p>Tanggal Export: " . date('d/m/Y H:i:s') . "</p>";

echo "<table>";
echo "<tr>";
echo "<th>No</th>";
echo "<th>Tanggal</th>";
echo "<th>Mata Kuliah</th>";
echo "<th>Kode MK</th>";
echo "<th>Kelas</th>";
echo "<th>Dosen</th>";
echo "<th>Total Mahasiswa</th>";
echo "<th>Hadir</th>";
echo "<th>Terlambat</th>";
echo "<th>Izin</th>";
echo "<th>Sakit</th>";
echo "<th>Alpha</th>";
echo "<th>Total Absensi</th>";
echo "<th>Persentase</th>";
echo "</tr>";

$result = generateExcelData($startDate, $endDate, $filterKelas, $filterMataKuliah);
$no = 1;
$totalStats = [
    'total_mahasiswa' => 0,
    'total_hadir' => 0,
    'total_terlambat' => 0,
    'total_izin' => 0,
    'total_sakit' => 0,
    'total_alpha' => 0,
    'total_absensi' => 0
];

while ($row = mysqli_fetch_assoc($result)) {
    $totalMahasiswa = $row['total_mahasiswa'];
    $jumlahAbsensi = $row['jumlah_absensi'];
    $persentase = $totalMahasiswa > 0 ? round(($jumlahAbsensi / $totalMahasiswa) * 100, 1) : 0;
    
    // Accumulate totals
    $totalStats['total_mahasiswa'] += $totalMahasiswa;
    $totalStats['total_hadir'] += $row['hadir'];
    $totalStats['total_terlambat'] += $row['terlambat'];
    $totalStats['total_izin'] += $row['izin'];
    $totalStats['total_sakit'] += $row['sakit'];
    $totalStats['total_alpha'] += $row['alpha'];
    $totalStats['total_absensi'] += $jumlahAbsensi;
    
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . formatTanggal($row['tanggal']) . "</td>";
    echo "<td>" . $row['nama_mk'] . "</td>";
    echo "<td>" . $row['kode_mk'] . "</td>";
    echo "<td>" . $row['nama_kelas'] . "</td>";
    echo "<td>" . $row['nama_dosen'] . "</td>";
    echo "<td>" . $totalMahasiswa . "</td>";
    echo "<td>" . $row['hadir'] . "</td>";
    echo "<td>" . $row['terlambat'] . "</td>";
    echo "<td>" . $row['izin'] . "</td>";
    echo "<td>" . $row['sakit'] . "</td>";
    echo "<td>" . $row['alpha'] . "</td>";
    echo "<td>" . $jumlahAbsensi . "</td>";
    echo "<td>" . $persentase . "%</td>";
    echo "</tr>";
}

// Total row
$totalPersentase = $totalStats['total_mahasiswa'] > 0 
    ? round(($totalStats['total_absensi'] / $totalStats['total_mahasiswa']) * 100, 1) 
    : 0;

echo "<tr style='font-weight: bold; background-color: #e6f3ff;'>";
echo "<td colspan='6'>TOTAL</td>";
echo "<td>" . $totalStats['total_mahasiswa'] . "</td>";
echo "<td>" . $totalStats['total_hadir'] . "</td>";
echo "<td>" . $totalStats['total_terlambat'] . "</td>";
echo "<td>" . $totalStats['total_izin'] . "</td>";
echo "<td>" . $totalStats['total_sakit'] . "</td>";
echo "<td>" . $totalStats['total_alpha'] . "</td>";
echo "<td>" . $totalStats['total_absensi'] . "</td>";
echo "<td>" . $totalPersentase . "%</td>";
echo "</tr>";

echo "</table>";

echo "</body>";
echo "</html>";

// Log export activity
$logAction = 'export_excel';
$logDesc = 'Admin mengekspor laporan Excel - Periode: ' . $startDate . ' hingga ' . $endDate;
$ipAddress = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'];
$userId = getUserId();

$logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)";
$logStmt = mysqli_prepare($conn, $logQuery);
mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ipAddress, $userAgent);
mysqli_stmt_execute($logStmt);
?>