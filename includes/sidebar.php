<?php
// Sidebar navigation based on user role
if (!isset($conn)) {
    require_once '../config/config.php';
    require_once '../helpers/session.php';
}

$currentRole = getUserRole();
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar -->
<div class="sidebar bg-gradient-to-b from-blue-800 to-purple-900 text-white w-64 min-h-screen py-6 px-4 fixed left-0 top-0 overflow-y-auto z-40 transition-transform duration-300 lg:translate-x-0 -translate-x-full" id="sidebar">
    <!-- Close Button (Mobile) -->
    <button class="lg:hidden absolute top-4 right-4 text-white" onclick="toggleSidebar()">
        <i class="fas fa-times text-xl"></i>
    </button>

    <!-- Logo -->
    <div class="text-center mb-8">
        <div class="w-16 h-16 bg-white rounded-2xl mx-auto mb-3 flex items-center justify-center">
            <i class="fas fa-check-circle text-3xl text-blue-600"></i>
        </div>
        <h2 class="text-xl font-bold">Absensi Online</h2>
        <p class="text-blue-200 text-sm mt-1">Sistem Presensi Digital</p>
    </div>

    <!-- User Info -->
    <div class="bg-white bg-opacity-10 rounded-xl p-4 mb-6">
        <div class="flex items-center space-x-3">
            <img src="<?= BASE_URL ?>/uploads/avatars/<?= getUserAvatar() ?>" 
                 alt="Avatar" 
                 class="w-12 h-12 rounded-full border-2 border-white border-opacity-20"
                 onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm truncate"><?= getUserName() ?></p>
                <p class="text-blue-200 text-xs capitalize"><?= $currentRole ?></p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="space-y-2">
        <?php if ($currentRole === ROLE_ADMIN): ?>
            <!-- Admin Navigation -->
            <a href="<?= BASE_URL ?>/modules/admin/index.php" 
               class="sidebar-item <?= $currentPage === 'index.php' ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>

            <div class="sidebar-group">
                <div class="sidebar-group-header">
                    <i class="fas fa-users"></i>
                    <span>Manajemen User</span>
                </div>
                <div class="sidebar-group-content">
                    <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                       class="sidebar-subitem <?= strpos($currentPage, 'users') !== false ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-list"></i>
                        <span>Daftar User</span>
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/users/create.php" 
                       class="sidebar-subitem <?= $currentPage === 'create.php' ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-user-plus"></i>
                        <span>Tambah User</span>
                    </a>
                </div>
            </div>

            <div class="sidebar-group">
                <div class="sidebar-group-header">
                    <i class="fas fa-book"></i>
                    <span>Akademik</span>
                </div>
                <div class="sidebar-group-content">
                    <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" 
                       class="sidebar-subitem <?= strpos($currentPage, 'mata-kuliah') !== false ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-book-open"></i>
                        <span>Mata Kuliah</span>
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
                       class="sidebar-subitem <?= strpos($currentPage, 'kelas') !== false ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-chalkboard"></i>
                        <span>Kelas</span>
                    </a>
                    <a href="<?= BASE_URL ?>/modules/admin/jadwal/index.php" 
                       class="sidebar-subitem <?= strpos($currentPage, 'jadwal') !== false ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Jadwal</span>
                    </a>
                </div>
            </div>

            <a href="<?= BASE_URL ?>/modules/admin/laporan/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'laporan') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Laporan</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/admin/settings/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'settings') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span>Pengaturan</span>
            </a>

        <?php elseif ($currentRole === ROLE_DOSEN): ?>
            <!-- Dosen Navigation -->
            <a href="<?= BASE_URL ?>/modules/dosen/index.php" 
               class="sidebar-item <?= $currentPage === 'index.php' ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>

            <div class="sidebar-group">
                <div class="sidebar-group-header">
                    <i class="fas fa-door-open"></i>
                    <span>Sesi Absensi</span>
                </div>
                <div class="sidebar-group-content">
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" 
                       class="sidebar-subitem <?= strpos($currentPage, 'sesi-absensi') !== false && $currentPage !== 'create.php' ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-list"></i>
                        <span>Daftar Sesi</span>
                    </a>
                    <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/create.php" 
                       class="sidebar-subitem <?= $currentPage === 'create.php' ? 'sidebar-subitem-active' : '' ?>">
                        <i class="fas fa-plus-circle"></i>
                        <span>Buat Sesi</span>
                    </a>
                </div>
            </div>

            <a href="<?= BASE_URL ?>/modules/dosen/rekap/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'rekap') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Rekap Absensi</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/dosen/profile/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'profile') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Profile</span>
            </a>

        <?php elseif ($currentRole === ROLE_MAHASISWA): ?>
            <!-- Mahasiswa Navigation -->
            <a href="<?= BASE_URL ?>/modules/mahasiswa/index.php" 
               class="sidebar-item <?= $currentPage === 'index.php' ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/mahasiswa/absensi/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'absensi') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-check-circle"></i>
                <span>Absensi</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/mahasiswa/riwayat/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'riwayat') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-history"></i>
                <span>Riwayat</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/mahasiswa/jadwal/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'jadwal') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-calendar"></i>
                <span>Jadwal</span>
            </a>

            <a href="<?= BASE_URL ?>/modules/mahasiswa/profile/index.php" 
               class="sidebar-item <?= strpos($currentPage, 'profile') !== false ? 'sidebar-item-active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Profile</span>
            </a>
        <?php endif; ?>
    </nav>

    <!-- Bottom Section -->
    <div class="absolute bottom-6 left-4 right-4">
        <!-- Help/Support -->
        <a href="#" class="sidebar-item mb-2">
            <i class="fas fa-question-circle"></i>
            <span>Bantuan</span>
        </a>

        <!-- Logout -->
        <a href="<?= BASE_URL ?>/modules/auth/logout.php" 
           class="sidebar-item sidebar-item-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>

        <!-- Version -->
        <div class="text-center text-blue-300 text-xs mt-4">
            v1.0.0
        </div>
    </div>
</div>

<!-- Sidebar Overlay (Mobile) -->
<div class="fixed inset-0 bg-black bg-opacity-50 z-30 lg:hidden hidden" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<style>
.sidebar {
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);
}

.sidebar-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
    transition: all 0.3s ease;
    color: #E5E7EB;
    text-decoration: none;
}

.sidebar-item:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    transform: translateX(4px);
}

.sidebar-item-active {
    background: rgba(255, 255, 255, 0.15);
    color: white;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.sidebar-item i {
    width: 1.5rem;
    margin-right: 0.75rem;
    text-align: center;
}

.sidebar-item-logout {
    color: #FCA5A5;
    border: 1px solid rgba(252, 165, 165, 0.2);
}

.sidebar-item-logout:hover {
    background: rgba(252, 165, 165, 0.1);
    color: #FECACA;
}

/* Sidebar Groups */
.sidebar-group {
    margin-bottom: 0.5rem;
}

.sidebar-group-header {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    color: #93C5FD;
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.sidebar-group-header i {
    width: 1.5rem;
    margin-right: 0.75rem;
    text-align: center;
}

.sidebar-group-content {
    margin-left: 1rem;
    border-left: 2px solid rgba(255, 255, 255, 0.1);
    padding-left: 0.5rem;
}

.sidebar-subitem {
    display: flex;
    align-items: center;
    padding: 0.5rem 0.75rem;
    border-radius: 0.375rem;
    transition: all 0.2s ease;
    color: #D1D5DB;
    text-decoration: none;
    font-size: 0.875rem;
}

.sidebar-subitem:hover {
    background: rgba(255, 255, 255, 0.05);
    color: white;
}

.sidebar-subitem-active {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    font-weight: 500;
}

.sidebar-subitem i {
    width: 1.25rem;
    margin-right: 0.5rem;
    text-align: center;
    font-size: 0.75rem;
}

/* Mobile responsive */
@media (max-width: 1023px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar-open {
        transform: translateX(0);
    }
}
</style>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    sidebar.classList.toggle('-translate-x-full');
    sidebar.classList.toggle('lg:translate-x-0');
    overlay.classList.toggle('hidden');
}

// Close sidebar when clicking on a link (mobile)
document.querySelectorAll('.sidebar-item, .sidebar-subitem').forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth < 1024) {
            toggleSidebar();
        }
    });
});

// Auto-close sidebar on mobile when resizing to desktop
window.addEventListener('resize', () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (window.innerWidth >= 1024) {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('lg:translate-x-0');
        overlay.classList.add('hidden');
    }
});
</script>