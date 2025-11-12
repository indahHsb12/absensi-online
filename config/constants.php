<?php
// Application Constants

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_DOSEN', 'dosen');
define('ROLE_MAHASISWA', 'mahasiswa');

// Status
define('STATUS_AKTIF', 'aktif');
define('STATUS_NONAKTIF', 'nonaktif');

// Absensi Status
define('ABSENSI_HADIR', 'hadir');
define('ABSENSI_TERLAMBAT', 'terlambat');
define('ABSENSI_IZIN', 'izin');
define('ABSENSI_SAKIT', 'sakit');
define('ABSENSI_ALPHA', 'alpha');

// Sesi Status
define('SESI_BUKA', 'buka');
define('SESI_TUTUP', 'tutup');

// Upload Settings
define('MAX_FILE_SIZE', 2097152); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Pagination
define('ITEMS_PER_PAGE', 10);

// Flash Message Types
define('FLASH_SUCCESS', 'success');
define('FLASH_ERROR', 'error');
define('FLASH_WARNING', 'warning');
define('FLASH_INFO', 'info');
?>