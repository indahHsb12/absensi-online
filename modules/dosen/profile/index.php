<?php
require_once '../../../config/config.php';
require_once '../../../config/constants.php';
require_once '../../../helpers/functions.php';
require_once '../../../helpers/session.php';
require_once '../../../helpers/validation.php';

requireAuth();
$pageTitle = 'Profile - Absensi Online';

$userId = getUserId();
$errors = [];
$success = false;

// Get user data
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$userData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $email = clean($_POST['email']);
        $namaLengkap = clean($_POST['nama_lengkap']);
        
        // Validation
        if (!validateEmail($email)) {
            $errors[] = 'Format email tidak valid';
        }
        
        if (!validateRequired($namaLengkap)) {
            $errors[] = 'Nama lengkap harus diisi';
        }
        
        // Check email uniqueness
        $checkEmail = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $checkEmail);
        mysqli_stmt_bind_param($stmt, 'si', $email, $userId);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $errors[] = 'Email sudah digunakan';
        }
        
        if (empty($errors)) {
            $updateQuery = "UPDATE users SET email = ?, nama_lengkap = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'ssi', $email, $namaLengkap, $userId);
            
            if (mysqli_stmt_execute($stmt)) {
                // Update session
                $_SESSION['email'] = $email;
                $_SESSION['nama_lengkap'] = $namaLengkap;
                
                $success = true;
                setFlash(FLASH_SUCCESS, 'Profile berhasil diupdate!');
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $errors[] = 'Gagal mengupdate profile';
            }
        }
    }
    
    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (!password_verify($currentPassword, $userData['password'])) {
            $errors[] = 'Password lama tidak sesuai';
        }
        
        if (!validateMinLength($newPassword, 6)) {
            $errors[] = 'Password baru minimal 6 karakter';
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }
        
        if (empty($errors)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, 'si', $hashedPassword, $userId);
            
            if (mysqli_stmt_execute($stmt)) {
                setFlash(FLASH_SUCCESS, 'Password berhasil diubah!');
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $errors[] = 'Gagal mengubah password';
            }
        }
    }
    
    if ($action === 'upload_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['avatar'];
            $validationErrors = validateImage($file);
            
            if (empty($validationErrors)) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newFilename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $uploadPath = ROOT_PATH . '/uploads/avatars/' . $newFilename;
                
                // Create directory if not exists
                if (!is_dir(ROOT_PATH . '/uploads/avatars/')) {
                    mkdir(ROOT_PATH . '/uploads/avatars/', 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Delete old avatar if not default
                    if ($userData['avatar'] !== 'default-avatar.png' && file_exists(ROOT_PATH . '/uploads/avatars/' . $userData['avatar'])) {
                        unlink(ROOT_PATH . '/uploads/avatars/' . $userData['avatar']);
                    }
                    
                    $updateQuery = "UPDATE users SET avatar = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $updateQuery);
                    mysqli_stmt_bind_param($stmt, 'si', $newFilename, $userId);
                    mysqli_stmt_execute($stmt);
                    
                    $_SESSION['avatar'] = $newFilename;
                    
                    setFlash(FLASH_SUCCESS, 'Foto profile berhasil diupdate!');
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit;
                } else {
                    $errors[] = 'Gagal mengupload foto';
                }
            } else {
                $errors = array_merge($errors, $validationErrors);
            }
        }
    }
}

include '../../../includes/header.php';
include '../../../includes/navbar.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Profile Saya</h1>
            <p class="text-gray-600 mt-2">Kelola informasi profile Anda</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
            <div class="flex">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <div class="ml-3">
                    <ul class="text-sm text-red-700 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($flash = getFlash()): ?>
        <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 alert-auto-hide">
            <div class="flex">
                <i class="fas fa-check-circle text-green-500"></i>
                <p class="ml-3 text-green-700"><?= $flash['message'] ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Avatar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Foto Profile</h3>
                    
                    <div class="text-center">
                        <img src="<?= BASE_URL ?>/uploads/avatars/<?= $userData['avatar'] ?>" 
                             alt="Avatar" 
                             id="avatar-preview"
                             class="w-32 h-32 rounded-full mx-auto mb-4 border-4 border-gray-200 object-cover"
                             onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload_avatar">
                            <input type="file" name="avatar" id="avatar" accept="image/*" class="hidden" onchange="previewAndSubmit(this)">
                            <label for="avatar" class="cursor-pointer inline-block bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                <i class="fas fa-camera mr-2"></i>Ganti Foto
                            </label>
                        </form>
                        
                        <p class="text-xs text-gray-500 mt-3">
                            Format: JPG, PNG<br>
                            Maksimal: 2MB
                        </p>
                    </div>
                </div>

                <!-- User Info -->
                <div class="bg-white rounded-xl shadow-md p-6 mt-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Informasi Akun</h3>
                    <div class="space-y-3 text-sm">
                        <div>
                            <p class="text-gray-600">Username</p>
                            <p class="font-semibold text-gray-900"><?= $userData['username'] ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Role</p>
                            <p class="font-semibold text-gray-900 capitalize"><?= getUserRole() ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Status</p>
                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">
                                <?= ucfirst($userData['status']) ?>
                            </span>
                        </div>
                        <div>
                            <p class="text-gray-600">Terdaftar</p>
                            <p class="text-gray-900"><?= date('d M Y', strtotime($userData['created_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Forms -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Update Profile -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Update Profile</h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" name="email" required 
                                value="<?= $userData['email'] ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" required 
                                value="<?= $userData['nama_lengkap'] ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-semibold transition">
                            <i class="fas fa-save mr-2"></i>Simpan Perubahan
                        </button>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Ganti Password</h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password Lama</label>
                            <input type="password" name="current_password" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru</label>
                            <input type="password" name="new_password" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <button type="submit" 
                            class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg font-semibold transition">
                            <i class="fas fa-key mr-2"></i>Ganti Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewAndSubmit(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatar-preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
        
        // Auto submit form
        input.form.submit();
    }
}
</script>

<?php include '../../../includes/footer.php'; ?>