<?php
// Navbar sudah dipanggil dari halaman yang sudah include helpers
// Jadi kita bisa langsung gunakan fungsi session
$currentRole = getUserRole();
$userName = getUserName();
$userAvatar = getUserAvatar();
?>

<!-- Alpine.js for dropdown - Load BEFORE navbar -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<nav class="bg-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo & Brand -->
            <div class="flex items-center">
                <div class="flex-shrink-0 flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <span class="ml-3 text-xl font-bold text-gray-800">Absensi Online</span>
                </div>
                
                <!-- Navigation Links -->
                <div class="hidden md:ml-10 md:flex md:space-x-4">
                    <?php if ($currentRole === ROLE_ADMIN): ?>
                        <a href="<?= BASE_URL ?>/modules/admin/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Dashboard
                        </a>
                        <a href="<?= BASE_URL ?>/modules/admin/users/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Users
                        </a>
                        <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Mata Kuliah
                        </a>
                        <a href="<?= BASE_URL ?>/modules/admin/kelas/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Kelas
                        </a>
                        <a href="<?= BASE_URL ?>/modules/admin/laporan/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Laporan
                        </a>
                    <?php elseif ($currentRole === ROLE_DOSEN): ?>
                        <a href="<?= BASE_URL ?>/modules/dosen/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Dashboard
                        </a>
                        <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Sesi Absensi
                        </a>
                        <a href="<?= BASE_URL ?>/modules/dosen/rekap/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Rekap
                        </a>
                    <?php elseif ($currentRole === ROLE_MAHASISWA): ?>
                        <a href="<?= BASE_URL ?>/modules/mahasiswa/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Dashboard
                        </a>
                        <a href="<?= BASE_URL ?>/modules/mahasiswa/absensi/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Absensi
                        </a>
                        <a href="<?= BASE_URL ?>/modules/mahasiswa/riwayat/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Riwayat
                        </a>
                        <a href="<?= BASE_URL ?>/modules/mahasiswa/jadwal/index.php" 
                           class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-blue-600 hover:bg-blue-50">
                            Jadwal
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- User Menu -->
            <div class="flex items-center">
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button @click="open = !open" type="button" class="flex items-center space-x-3 focus:outline-none">
                        <img src="<?= BASE_URL ?>/uploads/avatars/<?= $userAvatar ?>" 
                             alt="Avatar" 
                             class="w-10 h-10 rounded-full border-2 border-gray-300"
                             onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
                        <div class="hidden md:block text-left">
                            <p class="text-sm font-medium text-gray-700"><?= $userName ?></p>
                            <p class="text-xs text-gray-500 capitalize"><?= $currentRole ?></p>
                        </div>
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div x-show="open" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-50">
                        <a href="<?= BASE_URL ?>/modules/<?= $currentRole ?>/profile/index.php" 
                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-2"></i> Profile
                        </a>
                        <hr class="my-1">
                        <a href="<?= BASE_URL ?>/modules/auth/logout.php" 
                           class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu Button -->
    <div class="md:hidden px-4 pb-3" x-data="{ mobileOpen: false }">
        <button @click="mobileOpen = !mobileOpen" type="button" class="w-full text-left px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-100">
            <i class="fas fa-bars mr-2"></i> Menu
        </button>
        
        <div x-show="mobileOpen" x-cloak class="mt-2 space-y-1">
            <?php if ($currentRole === ROLE_ADMIN): ?>
                <a href="<?= BASE_URL ?>/modules/admin/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                <a href="<?= BASE_URL ?>/modules/admin/users/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Users</a>
                <a href="<?= BASE_URL ?>/modules/admin/mata-kuliah/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Mata Kuliah</a>
            <?php elseif ($currentRole === ROLE_DOSEN): ?>
                <a href="<?= BASE_URL ?>/modules/dosen/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                <a href="<?= BASE_URL ?>/modules/dosen/sesi-absensi/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Sesi Absensi</a>
            <?php elseif ($currentRole === ROLE_MAHASISWA): ?>
                <a href="<?= BASE_URL ?>/modules/mahasiswa/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                <a href="<?= BASE_URL ?>/modules/mahasiswa/absensi/index.php" class="block px-3 py-2 rounded-md text-sm text-gray-700 hover:bg-gray-100">Absensi</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<style>
/* Fix untuk mencegah berkedip pada Alpine.js */
[x-cloak] { 
    display: none !important; 
}
</style>