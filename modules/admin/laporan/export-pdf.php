<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';

requireRole(ROLE_ADMIN);

$startDate = isset($_GET['start_date']) ? clean($_GET['start_date']) : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? clean($_GET['end_date']) : date('Y-m-d');
$filterKelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : null;
$filterMataKuliah = isset($_GET['mata_kuliah']) ? intval($_GET['mata_kuliah']) : null;

function generatePDFData($startDate, $endDate, $kelasId = null, $mataKuliahId = null) {
    global $conn;
    $query = "SELECT s.tanggal, k.nama_kelas, mk.nama_mk, u.nama_lengkap as nama_dosen,
              (SELECT COUNT(*) FROM kelas_mahasiswa WHERE kelas_id = k.id) as total_mahasiswa,
              (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id) as jumlah_absensi,
              (SELECT COUNT(*) FROM absensi WHERE sesi_absensi_id = s.id AND status_absensi = 'hadir') as hadir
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
    
    $query .= " ORDER BY s.tanggal DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Laporan Absensi</title>
<style>body{font-family:Arial,sans-serif}table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{border:1px solid #ddd;padding:8px;font-size:12px}th{background-color:#4a5568;color:white}
.header{text-align:center;margin-bottom:20px}</style></head><body>
<div class="header"><h2>Laporan Absensi</h2>
<p>Periode: <?= formatTanggal($startDate) ?> - <?= formatTanggal($endDate) ?></p>
<p>Tanggal Export: <?= date('d/m/Y H:i:s') ?></p></div>
<table><thead><tr><th>No</th><th>Tanggal</th><th>Mata Kuliah</th><th>Kelas</th>
<th>Dosen</th><th>Mahasiswa</th><th>Hadir</th><th>%</th></tr></thead><tbody>
<?php $result = generatePDFData($startDate, $endDate, $filterKelas, $filterMataKuliah);
$no = 1; $totalMhs = 0; $totalAbsen = 0;
while ($row = mysqli_fetch_assoc($result)):
    $totalMahasiswa = $row['total_mahasiswa'];
    $jumlahAbsensi = $row['jumlah_absensi'];
    $persentase = $totalMahasiswa > 0 ? round(($jumlahAbsensi / $totalMahasiswa) * 100, 1) : 0;
    $totalMhs += $totalMahasiswa; $totalAbsen += $jumlahAbsensi; ?>
<tr><td><?= $no++ ?></td><td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
<td><?= $row['nama_mk'] ?></td><td><?= $row['nama_kelas'] ?></td>
<td><?= $row['nama_dosen'] ?></td><td><?= $totalMahasiswa ?></td>
<td><?= $row['hadir'] ?></td><td><?= $persentase ?>%</td></tr>
<?php endwhile; ?>
<tr style="font-weight:bold;background-color:#e2e8f0"><td colspan="5">TOTAL</td>
<td><?= $totalMhs ?></td><td><?= $totalAbsen ?></td>
<td><?= $totalMhs > 0 ? round(($totalAbsen / $totalMhs) * 100, 1) : 0 ?>%</td></tr>
</tbody></table></body></html>
<?php
$logAction = 'export_pdf';
$logDesc = 'Admin export PDF - Periode: ' . $startDate . ' hingga ' . $endDate;
$logQuery = "INSERT INTO logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
$logStmt = mysqli_prepare($conn, $logQuery);
$userId = getUserId(); $ip = $_SERVER['REMOTE_ADDR']; $ua = $_SERVER['HTTP_USER_AGENT'];
mysqli_stmt_bind_param($logStmt, 'issss', $userId, $logAction, $logDesc, $ip, $ua);
mysqli_stmt_execute($logStmt);
?>