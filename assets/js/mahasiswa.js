// Mahasiswa-specific JavaScript functionality

const MahasiswaApp = {
    currentLocation: null,
    locationWatchId: null,
    cameraStream: null,

    // Initialize mahasiswa functionality
    init: function() {
        this.initAttendance();
        this.initLocationServices();
        this.initCamera();
        this.initRiwayat();
        this.initJadwal();
        this.initNotifications();
    },

    // Attendance functionality
    initAttendance: function() {
        const attendanceForms = document.querySelectorAll('[id^="form-absensi-"]');
        
        attendanceForms.forEach(form => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitAttendance(form);
            });
        });

        // Auto-check location for active sessions
        this.checkAllSessionsLocation();
    },

    // Check location for all active sessions
    checkAllSessionsLocation: function() {
        const sessionContainers = document.querySelectorAll('[id^="location-status-"]');
        
        sessionContainers.forEach(container => {
            const sesiId = container.id.replace('location-status-', '');
            this.checkLocationForSesi(sesiId);
        });
    },

    // Check location for specific session
    checkLocationForSesi: async function(sesiId) {
        const statusDiv = document.getElementById(`location-status-${sesiId}`);
        const form = document.getElementById(`form-absensi-${sesiId}`);
        
        if (!statusDiv) return;

        try {
            statusDiv.innerHTML = `
                <div class="bg-gray-100 rounded-lg p-4 text-center">
                    <div class="spinner mx-auto mb-3"></div>
                    <p class="text-gray-600">Mengecek lokasi Anda...</p>
                </div>
            `;

            const position = await geoLocation.getCurrentPosition();
            this.currentLocation = position;

            const validation = await this.validateAttendanceLocation(sesiId, position);
            
            if (validation.valid) {
                this.showLocationSuccess(statusDiv, position, validation.distance);
                if (form) form.classList.remove('hidden');
            } else {
                this.showLocationError(statusDiv, validation.message);
            }

            // Store coordinates in form
            if (form) {
                const latInput = form.querySelector('input[name="latitude"]');
                const lonInput = form.querySelector('input[name="longitude"]');
                const jarakInput = form.querySelector('input[name="jarak"]');
                
                if (latInput) latInput.value = position.latitude;
                if (lonInput) lonInput.value = position.longitude;
                if (jarakInput) jarakInput.value = validation.distance;
            }

        } catch (error) {
            this.showLocationError(statusDiv, error.message);
        }
    },

    // Validate attendance location
    validateAttendanceLocation: async function(sesiId, position) {
        try {
            const response = await fetch(`${BASE_URL}/api/location`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'validate_attendance_location',
                    sesi_id: sesiId,
                    latitude: position.latitude,
                    longitude: position.longitude
                })
            });

            const data = await response.json();
            return data.data;

        } catch (error) {
            throw new Error('Gagal memvalidasi lokasi');
        }
    },

    // Show location success
    showLocationSuccess: function(container, position, distance) {
        container.innerHTML = `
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
    },

    // Show location error
    showLocationError: function(container, errorMessage) {
        container.innerHTML = `
            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-times-circle text-red-500 text-2xl"></i>
                    </div>
                    <div class="ml-4 flex-1">
                        <h4 class="text-sm font-semibold text-red-800">Gagal Mengakses Lokasi</h4>
                        <p class="text-sm text-red-700 mt-1">${errorMessage}</p>
                        <button onclick="MahasiswaApp.retryLocationCheck('${container.id.replace('location-status-', '')}')" 
                            class="mt-3 text-sm text-red-800 underline hover:text-red-900">
                            Coba Lagi
                        </button>
                    </div>
                </div>
            </div>
        `;
    },

    // Retry location check
    retryLocationCheck: function(sesiId) {
        this.checkLocationForSesi(sesiId);
    },

    // Submit attendance
    submitAttendance: async function(form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading
        app.showLoading(submitBtn);

        try {
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch(`${BASE_URL}/api/absensi`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    action: 'submit_attendance',
                    ...data
                })
            });

            const result = await response.json();

            if (result.success) {
                app.showToast(result.message, 'success');
                
                // Redirect after 2 seconds
                setTimeout(() => {
                    window.location.href = `${BASE_URL}/modules/mahasiswa/riwayat/index.php`;
                }, 2000);
            } else {
                app.showToast(result.message, 'error');
                app.hideLoading(submitBtn, originalText);
            }

        } catch (error) {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat mengirim data', 'error');
            app.hideLoading(submitBtn, originalText);
        }
    },

    // Location services
    initLocationServices: function() {
        // Start watching location if on attendance page
        if (window.location.pathname.includes('absensi')) {
            this.startLocationWatching();
        }

        // Get campus location info
        this.loadCampusLocation();
    },

    // Start watching location
    startLocationWatching: function() {
        if (!geoLocation.isSupported()) {
            console.warn('Geolocation not supported');
            return;
        }

        this.locationWatchId = geoLocation.watchPosition((position) => {
            this.currentLocation = position;
            this.updateLocationDisplay(position);
        });
    },

    // Stop watching location
    stopLocationWatching: function() {
        if (this.locationWatchId) {
            geoLocation.clearWatch(this.locationWatchId);
            this.locationWatchId = null;
        }
    },

    // Update location display
    updateLocationDisplay: function(position) {
        const locationIndicator = document.getElementById('locationIndicator');
        if (locationIndicator) {
            locationIndicator.innerHTML = `
                <i class="fas fa-map-marker-alt text-green-500 mr-2"></i>
                <span class="text-sm">Lokasi: ${position.latitude.toFixed(4)}, ${position.longitude.toFixed(4)}</span>
            `;
        }
    },

    // Load campus location information
    loadCampusLocation: function() {
        fetch(`${BASE_URL}/api/location?action=campus_location`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayCampusInfo(data.data);
                }
            })
            .catch(error => console.error('Error loading campus info:', error));
    },

    // Display campus information
    displayCampusInfo: function(campusData) {
        const campusInfo = document.getElementById('campusInfo');
        if (campusInfo) {
            campusInfo.innerHTML = `
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-university text-blue-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong>${campusData.nama_kampus}</strong><br>
                                Radius absensi: ${geoLocation.formatDistance(campusData.radius_absensi)}
                            </p>
                        </div>
                    </div>
                </div>
            `;
        }
    },

    // Camera functionality for selfie attendance
    initCamera: function() {
        const startCameraBtn = document.getElementById('startCameraBtn');
        const captureBtn = document.getElementById('captureBtn');
        const cameraPreview = document.getElementById('cameraPreview');
        
        if (startCameraBtn && cameraPreview) {
            startCameraBtn.addEventListener('click', () => {
                this.startCamera(cameraPreview);
            });
        }

        if (captureBtn) {
            captureBtn.addEventListener('click', () => {
                this.capturePhoto();
            });
        }
    },

    // Start camera
    async startCamera(videoElement) {
        try {
            this.cameraStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'user',
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: false 
            });
            
            videoElement.srcObject = this.cameraStream;
            videoElement.play();
            
            // Show capture button
            document.getElementById('captureBtn')?.classList.remove('hidden');
            
        } catch (error) {
            console.error('Error accessing camera:', error);
            app.showToast('Tidak dapat mengakses kamera', 'error');
        }
    },

    // Capture photo
    capturePhoto: function() {
        const video = document.getElementById('cameraPreview');
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        // Convert to data URL
        const photoData = canvas.toDataURL('image/jpeg');
        
        // Store photo data in hidden input
        const photoInput = document.getElementById('fotoSelfie');
        if (photoInput) {
            photoInput.value = photoData;
        }
        
        // Show preview
        this.showPhotoPreview(photoData);
        
        // Stop camera
        this.stopCamera();
        
        app.showToast('Foto berhasil diambil', 'success');
    },

    // Show photo preview
    showPhotoPreview: function(photoData) {
        const previewContainer = document.getElementById('photoPreview');
        if (previewContainer) {
            previewContainer.innerHTML = `
                <div class="text-center">
                    <img src="${photoData}" alt="Preview Foto" class="mx-auto rounded-lg shadow-md max-w-full h-48 object-cover">
                    <p class="text-sm text-gray-600 mt-2">Preview foto selfie</p>
                    <button onclick="MahasiswaApp.retakePhoto()" class="mt-2 text-sm text-blue-600 hover:text-blue-800">
                        <i class="fas fa-redo mr-1"></i>Ambil Ulang
                    </button>
                </div>
            `;
            previewContainer.classList.remove('hidden');
        }
    },

    // Retake photo
    retakePhoto: function() {
        const previewContainer = document.getElementById('photoPreview');
        const cameraContainer = document.getElementById('cameraContainer');
        
        if (previewContainer) previewContainer.classList.add('hidden');
        if (cameraContainer) cameraContainer.classList.remove('hidden');
        
        this.startCamera(document.getElementById('cameraPreview'));
    },

    // Stop camera
    stopCamera: function() {
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach(track => track.stop());
            this.cameraStream = null;
        }
    },

    // Riwayat functionality
    initRiwayat: function() {
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.applyRiwayatFilters(filterForm);
            });
        }

        // Load initial riwayat data
        if (window.location.pathname.includes('riwayat')) {
            this.loadRiwayatData();
        }
    },

    // Apply riwayat filters
    applyRiwayatFilters: function(form) {
        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData) {
            if (value) params.append(key, value);
        }
        
        window.location.href = `${BASE_URL}/modules/mahasiswa/riwayat/index.php?${params.toString()}`;
    },

    // Load riwayat data via API
    loadRiwayatData: function() {
        const params = new URLSearchParams(window.location.search);
        
        fetch(`${BASE_URL}/api/absensi?action=attendance_history&${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayRiwayatData(data.data);
                }
            })
            .catch(error => console.error('Error loading riwayat:', error));
    },

    // Display riwayat data
    displayRiwayatData: function(data) {
        // This would update the riwayat table with the fetched data
        // Implementation depends on the specific table structure
        console.log('Riwayat data loaded:', data);
    },

    // Jadwal functionality
    initJadwal: function() {
        if (window.location.pathname.includes('jadwal')) {
            this.loadJadwalData();
        }

        // Today's schedule highlight
        this.highlightTodaySchedule();
    },

    // Load jadwal data
    loadJadwalData: function() {
        fetch(`${BASE_URL}/api/jadwal?action=list`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayJadwalData(data.data);
                }
            })
            .catch(error => console.error('Error loading jadwal:', error));
    },

    // Display jadwal data
    displayJadwalData: function(data) {
        const jadwalContainer = document.getElementById('jadwalContainer');
        if (!jadwalContainer) return;

        // Group by hari
        const groupedByHari = this.groupJadwalByHari(data.jadwal);
        
        let html = '';
        const hariOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        
        hariOrder.forEach(hari => {
            if (groupedByHari[hari]) {
                html += this.renderHariSection(hari, groupedByHari[hari]);
            }
        });

        jadwalContainer.innerHTML = html;
    },

    // Group jadwal by hari
    groupJadwalByHari: function(jadwalList) {
        return jadwalList.reduce((groups, jadwal) => {
            const hari = jadwal.hari;
            if (!groups[hari]) {
                groups[hari] = [];
            }
            groups[hari].push(jadwal);
            return groups;
        }, {});
    },

    // Render hari section
    renderHariSection: function(hari, jadwalList) {
        const isToday = this.isToday(hari);
        const todayClass = isToday ? 'bg-blue-50 border-blue-200' : 'bg-gray-50';
        
        let html = `
            <div class="bg-white rounded-lg shadow-md overflow-hidden ${isToday ? 'ring-2 ring-blue-500' : ''}">
                <div class="px-6 py-4 ${todayClass} border-b">
                    <h3 class="text-lg font-semibold flex items-center">
                        ${hari}
                        ${isToday ? '<span class="ml-2 px-2 py-1 bg-blue-500 text-white text-xs rounded-full">Hari Ini</span>' : ''}
                    </h3>
                </div>
                <div class="divide-y divide-gray-200">
        `;

        jadwalList.forEach(jadwal => {
            const isCurrent = this.isCurrentSession(jadwal);
            const currentClass = isCurrent ? 'bg-green-50 border-l-4 border-green-500' : '';
            
            html += `
                <div class="p-4 hover:bg-gray-50 transition ${currentClass}">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <h4 class="font-semibold text-gray-900">${jadwal.nama_mk}</h4>
                            <p class="text-sm text-gray-600 mt-1">
                                ${jadwal.kode_mk} - ${jadwal.nama_kelas} | ${jadwal.nama_dosen}
                            </p>
                            <div class="flex items-center mt-2 text-sm text-gray-500">
                                <i class="far fa-clock mr-1"></i>
                                ${jadwal.jam_mulai} - ${jadwal.jam_selesai}
                                <span class="mx-2">•</span>
                                <i class="fas fa-door-open mr-1"></i>
                                ${jadwal.ruangan}
                            </div>
                        </div>
                        ${isCurrent ? `
                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-medium">
                                Sedang Berlangsung
                            </span>
                        ` : ''}
                    </div>
                </div>
            `;
        });

        html += `
                </div>
            </div>
        `;

        return html;
    },

    // Check if hari is today
    isToday: function(hari) {
        const hariMap = {
            'Sunday': 'Minggu',
            'Monday': 'Senin', 
            'Tuesday': 'Selasa',
            'Wednesday': 'Rabu',
            'Thursday': 'Kamis',
            'Friday': 'Jumat',
            'Saturday': 'Sabtu'
        };
        
        const todayEnglish = new Date().toLocaleDateString('en-US', { weekday: 'long' });
        return hari === hariMap[todayEnglish];
    },

    // Check if session is current
    isCurrentSession: function(jadwal) {
        const now = new Date();
        const currentTime = now.toTimeString().slice(0, 5);
        return currentTime >= jadwal.jam_mulai && currentTime <= jadwal.jam_selesai;
    },

    // Highlight today's schedule
    highlightTodaySchedule: function() {
        const today = new Date().toLocaleDateString('id-ID', { weekday: 'long' });
        const todayElement = document.querySelector(`[data-hari="${today}"]`);
        
        if (todayElement) {
            todayElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            todayElement.classList.add('ring-2', 'ring-blue-500');
        }
    },

    // Notifications functionality
    initNotifications: function() {
        this.loadNotifications();
        
        // Check for new notifications periodically
        setInterval(() => {
            this.checkNewNotifications();
        }, 30000); // Every 30 seconds
    },

    // Load notifications
    loadNotifications: function() {
        fetch(`${BASE_URL}/api/mahasiswa/notifications`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayNotifications(data.data);
                }
            })
            .catch(error => console.error('Error loading notifications:', error));
    },

    // Display notifications
    displayNotifications: function(notifications) {
        const notificationBadge = document.getElementById('notificationBadge');
        const notificationList = document.getElementById('notificationList');
        
        if (!notificationBadge || !notificationList) return;

        const unreadCount = notifications.filter(n => !n.read).length;
        
        // Update badge
        if (unreadCount > 0) {
            notificationBadge.textContent = unreadCount;
            notificationBadge.classList.remove('hidden');
        } else {
            notificationBadge.classList.add('hidden');
        }

        // Update dropdown list
        let html = '';
        notifications.slice(0, 5).forEach(notification => {
            html += `
                <div class="p-3 border-b border-gray-200 hover:bg-gray-50 ${notification.read ? '' : 'bg-blue-50'}">
                    <p class="text-sm text-gray-800">${notification.message}</p>
                    <p class="text-xs text-gray-500 mt-1">${this.formatTimeAgo(notification.created_at)}</p>
                </div>
            `;
        });

        if (notifications.length === 0) {
            html = '<div class="p-4 text-center text-gray-500">Tidak ada notifikasi</div>';
        }

        notificationList.innerHTML = html;
    },

    // Check for new notifications
    checkNewNotifications: function() {
        this.loadNotifications();
    },

    // Format time ago
    formatTimeAgo: function(timestamp) {
        const now = new Date();
        const time = new Date(timestamp);
        const diffMs = now - time;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);

        if (diffMins < 1) return 'Baru saja';
        if (diffMins < 60) return `${diffMins} menit lalu`;
        if (diffHours < 24) return `${diffHours} jam lalu`;
        if (diffDays < 7) return `${diffDays} hari lalu`;
        
        return time.toLocaleDateString('id-ID');
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    MahasiswaApp.init();
});

// Cleanup when leaving page
window.addEventListener('beforeunload', function() {
    MahasiswaApp.stopCamera();
    MahasiswaApp.stopLocationWatching();
});

// Mahasiswa utility functions
const MahasiswaUtils = {
    // Get today's schedule
    getTodaySchedule: function() {
        return fetch(`${BASE_URL}/api/jadwal?action=today`)
            .then(response => response.json());
    },

    // Get attendance statistics
    getAttendanceStats: function() {
        return fetch(`${BASE_URL}/api/mahasiswa/stats`)
            .then(response => response.json());
    },

    // Mark notification as read
    markNotificationAsRead: function(notificationId) {
        return fetch(`${BASE_URL}/api/mahasiswa/notifications/${notificationId}/read`, {
            method: 'PUT',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json());
    },

    // Request attendance permission (izin/sakit)
    requestAttendancePermission: function(sesiId, type, reason) {
        return fetch(`${BASE_URL}/api/mahasiswa/permission`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                sesi_id: sesiId,
                type: type,
                reason: reason
            })
        })
        .then(response => response.json());
    }
};