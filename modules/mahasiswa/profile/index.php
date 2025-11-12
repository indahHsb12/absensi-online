<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

// Require mahasiswa role
requireRole(ROLE_MAHASISWA);

$pageTitle = 'Profile Mahasiswa - Absensi Online';

// Get user data
$userId = getUserId();
$query = "SELECT u.*, m.nim, m.alamat, m.no_telp, m.jenis_kelamin, m.tanggal_lahir 
          FROM users u 
          JOIN mahasiswa m ON u.id = m.user_id 
          WHERE u.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$userData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $namaLengkap = clean($_POST['nama_lengkap'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $nim = clean($_POST['nim'] ?? '');
        $alamat = clean($_POST['alamat'] ?? '');
        $noTelp = clean($_POST['no_telp'] ?? '');
        $jenisKelamin = clean($_POST['jenis_kelamin'] ?? '');
        $tanggalLahir = clean($_POST['tanggal_lahir'] ?? '');
        
        // Validasi
        if (!validateRequired($namaLengkap) || !validateRequired($email)) {
            $error = 'Nama lengkap dan email harus diisi';
        } elseif (!validateEmail($email)) {
            $error = 'Email tidak valid';
        } else {
            // Update user data
            $updateQuery = "UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'ssi', $namaLengkap, $email, $userId);
            
            if (mysqli_stmt_execute($stmt)) {
                // Update mahasiswa data
                $updateMahasiswaQuery = "UPDATE mahasiswa SET nim = ?, alamat = ?, no_telp = ?, jenis_kelamin = ?, tanggal_lahir = ? WHERE user_id = ?";
                $stmt2 = mysqli_prepare($conn, $updateMahasiswaQuery);
                mysqli_stmt_bind_param($stmt2, 'sssssi', $nim, $alamat, $noTelp, $jenisKelamin, $tanggalLahir, $userId);
                
                if (mysqli_stmt_execute($stmt2)) {
                    // Update session
                    $_SESSION['nama_lengkap'] = $namaLengkap;
                    $_SESSION['email'] = $email;
                    
                    $success = 'Profile berhasil diperbarui';
                    setFlash('success', $success);
                    
                    // Refresh data
                    $query = "SELECT u.*, m.nim, m.alamat, m.no_telp, m.jenis_kelamin, m.tanggal_lahir 
                              FROM users u 
                              JOIN mahasiswa m ON u.id = m.user_id 
                              WHERE u.id = ?";
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, 'i', $userId);
                    mysqli_stmt_execute($stmt);
                    $userData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                } else {
                    $error = 'Gagal memperbarui data mahasiswa';
                }
                mysqli_stmt_close($stmt2);
            } else {
                $error = 'Gagal memperbarui data user';
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    elseif ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!validateRequired($currentPassword) || !validateRequired($newPassword)) {
            $error = 'Password saat ini dan password baru harus diisi';
        } elseif (!validateMinLength($newPassword, 6)) {
            $error = 'Password baru minimal 6 karakter';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Konfirmasi password tidak sama';
        } else {
            // Verify current password
            $checkQuery = "SELECT password FROM users WHERE id = ?";
            $stmt = mysqli_prepare($conn, $checkQuery);
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($currentPassword, $user['password'])) {
                // Update password
                $updateQuery = "UPDATE users SET password = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $updateQuery);
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                mysqli_stmt_bind_param($stmt, 'si', $hashedPassword, $userId);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Password berhasil diubah';
                    setFlash('success', $success);
                } else {
                    $error = 'Gagal mengubah password';
                }
            } else {
                $error = 'Password saat ini salah';
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    elseif ($action === 'update_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatarErrors = validateImage($_FILES['avatar']);
            
            if (empty($avatarErrors)) {
                $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $filename = generateUniqueFilename($extension);
                $uploadPath = ROOT_PATH . '/uploads/avatars/' . $filename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadPath)) {
                    // Delete old avatar if exists and not default
                    if ($userData['avatar'] && $userData['avatar'] !== 'default-avatar.png') {
                        $oldPath = ROOT_PATH . '/uploads/avatars/' . $userData['avatar'];
                        if (file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                    
                    // Update database
                    $updateQuery = "UPDATE users SET avatar = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $updateQuery);
                    mysqli_stmt_bind_param($stmt, 'si', $filename, $userId);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $_SESSION['avatar'] = $filename;
                        $success = 'Foto profil berhasil diubah';
                        setFlash('success', $success);
                        
                        // Refresh data
                        $userData['avatar'] = $filename;
                    } else {
                        $error = 'Gagal menyimpan foto profil';
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $error = 'Gagal mengupload foto';
                }
            } else {
                $error = implode('<br>', $avatarErrors);
            }
        } else {
            $error = 'Pilih file foto yang valid';
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Profile Mahasiswa</h1>
            <p class="text-gray-600 mt-2">Kelola informasi profil Anda</p>
        </div>

        <!-- Flash Messages -->
        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                <p class="text-sm"><?= $success ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <p class="text-sm"><?= $error ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-md p-6">
                    <!-- Avatar Section -->
                    <div class="text-center mb-6">
                        <div class="relative inline-block">
                            <img src="<?= BASE_URL ?>/uploads/avatars/<?= $userData['avatar'] ?? 'default-avatar.png' ?>" 
                                 alt="Avatar" 
                                 class="w-32 h-32 rounded-full mx-auto border-4 border-gray-200"
                                 onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
                            <form id="avatarForm" method="POST" enctype="multipart/form-data" class="mt-4">
                                <input type="hidden" name="action" value="update_avatar">
                                <label for="avatar" class="cursor-pointer bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                                    <i class="fas fa-camera mr-2"></i>Ubah Foto
                                </label>
                                <input type="file" id="avatar" name="avatar" accept="image/*" class="hidden" onchange="document.getElementById('avatarForm').submit()">
                            </form>
                        </div>
                    </div>
                    
                    <!-- Quick Info -->
                    <div class="space-y-3">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-user-tag mr-2 w-5"></i>
                            <span class="capitalize"><?= getUserRole() ?></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-id-card mr-2 w-5"></i>
                            <span>NIM: <?= $userData['nim'] ?></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-calendar-alt mr-2 w-5"></i>
                            <span>Bergabung: <?= date('d M Y', strtotime($userData['created_at'])) ?></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-clock mr-2 w-5"></i>
                            <span>Terakhir login: <?= date('d M Y H:i', strtotime($userData['last_login'] ?? $userData['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Profile Information -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-user-edit mr-2 text-blue-600"></i>
                        Informasi Profil
                    </h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Nama Lengkap -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    value="<?= $userData['nama_lengkap'] ?>">
                            </div>
                            
                            <!-- Email -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" name="email" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    value="<?= $userData['email'] ?>">
                            </div>
                            
                            <!-- NIM -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">NIM</label>
                                <input type="text" name="nim"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    value="<?= $userData['nim'] ?>">
                            </div>
                            
                            <!-- No. Telepon -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">No. Telepon</label>
                                <input type="tel" name="no_telp"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    value="<?= $userData['no_telp'] ?>">
                            </div>
                            
                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L" <?= $userData['jenis_kelamin'] == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= $userData['jenis_kelamin'] == 'P' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            
                            <!-- Tanggal Lahir -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    value="<?= $userData['tanggal_lahir'] ?>">
                            </div>
                        </div>
                        
                        <!-- Alamat -->
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
                            <textarea name="alamat" rows="3"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?= $userData['alamat'] ?></textarea>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="mt-6">
                            <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-save mr-2"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-lock mr-2 text-red-600"></i>
                        Ubah Password
                    </h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_password">
                        
                        <div class="space-y-4">
                            <!-- Current Password -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Password Saat Ini</label>
                                <input type="password" name="current_password" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    placeholder="Masukkan password saat ini">
                            </div>
                            
                            <!-- New Password -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru</label>
                                <input type="password" name="new_password" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    placeholder="Masukkan password baru (min. 6 karakter)">
                            </div>
                            
                            <!-- Confirm Password -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password Baru</label>
                                <input type="password" name="confirm_password" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                    placeholder="Ulangi password baru">
                            </div>
                            
                            <!-- Submit Button -->
                            <div>
                                <button type="submit" 
                                    class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-semibold transition">
                                    <i class="fas fa-key mr-2"></i>Ubah Password
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Kelas yang Diikuti -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-chalkboard mr-2 text-green-600"></i>
                        Kelas yang Diikuti
                    </h3>
                    
                    <?php
                    $kelasQuery = "SELECT k.nama_kelas, mk.nama_mk, mk.kode_mk, u.nama_lengkap as nama_dosen
                                  FROM kelas_mahasiswa km
                                  JOIN kelas k ON km.kelas_id = k.id
                                  JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
                                  JOIN dosen d ON k.dosen_id = d.id
                                  JOIN users u ON d.user_id = u.id
                                  WHERE km.mahasiswa_id = ?
                                  ORDER BY mk.nama_mk";
                    $stmt = mysqli_prepare($conn, $kelasQuery);
                    $mahasiswaId = $userData['id']; // Note: ini user_id, perlu disesuaikan
                    mysqli_stmt_bind_param($stmt, 'i', $mahasiswaId);
                    mysqli_stmt_execute($stmt);
                    $kelasResult = mysqli_stmt_get_result($stmt);
                    ?>
                    
                    <?php if (mysqli_num_rows($kelasResult) > 0): ?>
                        <div class="space-y-3">
                            <?php while ($kelas = mysqli_fetch_assoc($kelasResult)): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <h4 class="font-semibold text-gray-900"><?= $kelas['nama_mk'] ?></h4>
                                <div class="text-sm text-gray-600 mt-1">
                                    <p>Kelas: <?= $kelas['nama_kelas'] ?> | Kode: <?= $kelas['kode_mk'] ?></p>
                                    <p>Dosen: <?= $kelas['nama_dosen'] ?></p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">Belum mengikuti kelas apapun</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>