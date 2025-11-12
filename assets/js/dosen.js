// Dosen-specific JavaScript functionality

const DosenApp = {
    currentSesi: null,
    qrCodeScanner: null,

    // Initialize dosen functionality
    init: function() {
        this.initSesiManagement();
        this.initQRCode();
        this.initAttendanceTracking();
        this.initRekap();
        this.initRealTimeUpdates();
    },

    // Session management functionality
    initSesiManagement: function() {
        // Auto-refresh active sessions
        const activeSesiContainer = document.getElementById('activeSesiContainer');
        if (activeSesiContainer) {
            this.startSessionAutoRefresh();
        }

        // Session creation form handling
        const sesiForm = document.getElementById('sesiForm');
        if (sesiForm) {
            this.initSesiForm(sesiForm);
        }

        // Session closing
        document.querySelectorAll('.close-sesi-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const sesiId = e.target.dataset.sesiId;
                this.closeSesi(sesiId);
            });
        });
    },

    // Initialize session form
    initSesiForm: function(form) {
        const kelasSelect = form.querySelector('#kelas_id');
        const jadwalSelect = form.querySelector('#jadwal_id');
        const jamBukaInput = form.querySelector('#jam_buka');

        if (kelasSelect && jadwalSelect) {
            kelasSelect.addEventListener('change', () => {
                this.loadJadwalForKelas(kelasSelect.value, jadwalSelect);
            });
        }

        if (jadwalSelect && jamBukaInput) {
            jadwalSelect.addEventListener('change', () => {
                const selectedOption = jadwalSelect.options[jadwalSelect.selectedIndex];
                const jamMulai = selectedOption.dataset.jam;
                if (jamMulai) {
                    jamBukaInput.value = jamMulai;
                }
            });
        }

        // Form submission
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.createSesi(form);
        });
    },

    // Load jadwal for selected kelas
    loadJadwalForKelas: function(kelasId, jadwalSelect) {
        if (!kelasId) {
            jadwalSelect.innerHTML = '<option value="">-- Pilih Jadwal --</option>';
            return;
        }

        fetch(`${BASE_URL}/api/dosen/jadwal?kelas_id=${kelasId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.populateJadwalSelect(jadwalSelect, data.data);
                } else {
                    app.showToast('Gagal memuat jadwal', 'error');
                }
            })
            .catch(error => {
                console.error('Error loading jadwal:', error);
                app.showToast('Terjadi kesalahan saat memuat jadwal', 'error');
            });
    },

    // Populate jadwal select options
    populateJadwalSelect: function(select, jadwalList) {
        select.innerHTML = '<option value="">-- Pilih Jadwal atau Kosongkan --</option>';
        
        jadwalList.forEach(jadwal => {
            const option = document.createElement('option');
            option.value = jadwal.id;
            option.textContent = `${jadwal.hari} | ${jadwal.jam_mulai} - ${jadwal.jam_selesai} | ${jadwal.ruangan}`;
            option.dataset.jam = jadwal.jam_mulai;
            select.appendChild(option);
        });
    },

    // Create new session
    createSesi: function(form) {
        const formData = new FormData(form);
        
        app.showLoading(form.querySelector('button[type="submit"]'));

        fetch(`${BASE_URL}/api/dosen/sesi`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast('Sesi absensi berhasil dibuat', 'success');
                setTimeout(() => {
                    window.location.href = `${BASE_URL}/modules/dosen/sesi-absensi/detail.php?id=${data.data.sesi_id}`;
                }, 1500);
            } else {
                app.showToast(data.message, 'error');
                app.hideLoading(form.querySelector('button[type="submit"]'), 'Buat Sesi');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat membuat sesi', 'error');
            app.hideLoading(form.querySelector('button[type="submit"]'), 'Buat Sesi');
        });
    },

    // Close session
    closeSesi: function(sesiId) {
        if (!confirm('Apakah Anda yakin ingin menutup sesi ini? Mahasiswa tidak akan bisa absen lagi.')) {
            return;
        }

        fetch(`${BASE_URL}/api/dosen/sesi/${sesiId}/close`, {
            method: 'PUT',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast('Sesi berhasil ditutup', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                app.showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat menutup sesi', 'error');
        });
    },

    // QR Code functionality
    initQRCode: function() {
        const generateQRBtn = document.getElementById('generateQRBtn');
        const qrCodeContainer = document.getElementById('qrCodeContainer');
        
        if (generateQRBtn && qrCodeContainer) {
            generateQRBtn.addEventListener('click', () => {
                this.generateQRCode();
            });
        }

        // QR Code scanner for manual attendance
        const startScannerBtn = document.getElementById('startScannerBtn');
        if (startScannerBtn) {
            startScannerBtn.addEventListener('click', () => {
                this.startQRScanner();
            });
        }
    },

    // Generate QR Code for current session
    generateQRCode: function() {
        const sesiId = document.getElementById('sesiId')?.value;
        if (!sesiId) {
            app.showToast('Sesi ID tidak ditemukan', 'error');
            return;
        }

        fetch(`${BASE_URL}/api/dosen/sesi/${sesiId}/qr-code`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayQRCode(data.data.qr_code);
                } else {
                    app.showToast(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error generating QR code:', error);
                app.showToast('Terjadi kesalahan saat membuat QR code', 'error');
            });
    },

    // Display QR Code
    displayQRCode: function(qrCodeData) {
        const container = document.getElementById('qrCodeContainer');
        if (!container) return;

        container.innerHTML = `
            <div class="text-center p-4 bg-white rounded-lg shadow">
                <img src="${qrCodeData}" alt="QR Code" class="mx-auto mb-4">
                <p class="text-sm text-gray-600">Scan QR code untuk absensi</p>
                <p class="text-xs text-gray-500 mt-2">Berlaku hingga sesi ditutup</p>
            </div>
        `;
    },

    // Start QR Code scanner
    startQRScanner: function() {
        // This would use a QR code scanning library
        // For example: using html5-qrcode library
        console.log('Starting QR code scanner...');
        
        // Implementation would depend on the chosen QR code library
        app.showToast('Fitur scanner akan segera tersedia', 'info');
    },

    // Attendance tracking functionality
    initAttendanceTracking: function() {
        const sesiDetail = document.getElementById('sesiDetail');
        if (sesiDetail) {
            this.startAttendanceTracking();
        }

        // Manual attendance entry
        const manualAttendanceForm = document.getElementById('manualAttendanceForm');
        if (manualAttendanceForm) {
            manualAttendanceForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.addManualAttendance(manualAttendanceForm);
            });
        }
    },

    // Start real-time attendance tracking
    startAttendanceTracking: function() {
        const sesiId = document.getElementById('sesiId')?.value;
        if (!sesiId) return;

        // Update attendance count every 10 seconds
        setInterval(() => {
            this.updateAttendanceCount(sesiId);
        }, 10000);

        // Initial update
        this.updateAttendanceCount(sesiId);
    },

    // Update attendance count
    updateAttendanceCount: function(sesiId) {
        fetch(`${BASE_URL}/api/dosen/sesi/${sesiId}/attendance-stats`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateAttendanceDisplay(data.data);
                }
            })
            .catch(error => console.error('Error updating attendance:', error));
    },

    // Update attendance display
    updateAttendanceDisplay: function(stats) {
        // Update various stat elements
        const elements = {
            'total-mahasiswa': stats.total_mahasiswa,
            'sudah-absen': stats.sudah_absen,
            'belum-absen': stats.belum_absen,
            'persentase': stats.persentase_kehadiran + '%'
        };

        Object.keys(elements).forEach(key => {
            const element = document.getElementById(`stat-${key}`);
            if (element) {
                element.textContent = elements[key];
            }
        });

        // Update status badges in table if needed
        this.updateAttendanceTable(stats.attendance_list);
    },

    // Update attendance table
    updateAttendanceTable: function(attendanceList) {
        // This would update the attendance table with real-time data
        // Implementation depends on the table structure
    },

    // Add manual attendance
    addManualAttendance: function(form) {
        const formData = new FormData(form);
        
        fetch(`${BASE_URL}/api/dosen/attendance/manual`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast('Absensi manual berhasil dicatat', 'success');
                form.reset();
                this.updateAttendanceCount(formData.get('sesi_id'));
            } else {
                app.showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat mencatat absensi', 'error');
        });
    },

    // Rekap functionality
    initRekap: function() {
        const rekapForm = document.getElementById('rekapForm');
        if (rekapForm) {
            rekapForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.generateRekap(rekapForm);
            });
        }

        // Export rekap
        const exportRekapBtn = document.getElementById('exportRekapBtn');
        if (exportRekapBtn) {
            exportRekapBtn.addEventListener('click', () => {
                this.exportRekap();
            });
        }
    },

    // Generate rekap report
    generateRekap: function(form) {
        const formData = new FormData(form);
        const resultsContainer = document.getElementById('rekapResults');
        
        if (!resultsContainer) return;

        app.showLoading(form.querySelector('button[type="submit"]'));

        // Convert form data to URL params
        const params = new URLSearchParams();
        for (let [key, value] of formData) {
            params.append(key, value);
        }

        fetch(`${BASE_URL}/api/dosen/rekap?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayRekapResults(data.data);
                } else {
                    app.showToast(data.message, 'error');
                }
                app.hideLoading(form.querySelector('button[type="submit"]'), 'Generate Rekap');
            })
            .catch(error => {
                console.error('Error:', error);
                app.showToast('Terjadi kesalahan saat generate rekap', 'error');
                app.hideLoading(form.querySelector('button[type="submit"]'), 'Generate Rekap');
            });
    },

    // Display rekap results
    displayRekapResults: function(data) {
        const container = document.getElementById('rekapResults');
        if (!container) return;

        // Create rekap table
        let html = `
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex justify-between items-center">
                    <h3 class="text-lg font-semibold">Hasil Rekap Absensi</h3>
                    <button onclick="DosenApp.exportRekap()" class="bg-blue-600 text-white px-4 py-2 rounded text-sm">
                        <i class="fas fa-download mr-2"></i>Export
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-4 py-2 text-left">NIM</th>
                                <th class="px-4 py-2 text-left">Nama</th>
                                <th class="px-4 py-2 text-center">Hadir</th>
                                <th class="px-4 py-2 text-center">Terlambat</th>
                                <th class="px-4 py-2 text-center">Izin</th>
                                <th class="px-4 py-2 text-center">Sakit</th>
                                <th class="px-4 py-2 text-center">Alpha</th>
                                <th class="px-4 py-2 text-center">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        data.rekap.forEach(item => {
            const totalSesi = item.hadir + item.terlambat + item.izin + item.sakit + item.alpha;
            const persentase = totalSesi > 0 ? Math.round((item.hadir / totalSesi) * 100) : 0;
            
            html += `
                <tr class="border-t">
                    <td class="px-4 py-2">${item.nim}</td>
                    <td class="px-4 py-2">${item.nama}</td>
                    <td class="px-4 py-2 text-center text-green-600 font-semibold">${item.hadir}</td>
                    <td class="px-4 py-2 text-center text-yellow-600">${item.terlambat}</td>
                    <td class="px-4 py-2 text-center text-blue-600">${item.izin}</td>
                    <td class="px-4 py-2 text-center text-purple-600">${item.sakit}</td>
                    <td class="px-4 py-2 text-center text-red-600">${item.alpha}</td>
                    <td class="px-4 py-2 text-center font-semibold ${persentase >= 75 ? 'text-green-600' : 'text-red-600'}">
                        ${persentase}%
                    </td>
                </tr>
            `;
        });

        html += `
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        container.innerHTML = html;
    },

    // Export rekap
    exportRekap: function() {
        const form = document.getElementById('rekapForm');
        if (!form) return;

        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData) {
            params.append(key, value);
        }

        const url = `${BASE_URL}/modules/dosen/rekap/export-excel.php?${params.toString()}`;
        window.open(url, '_blank');
    },

    // Real-time updates for active sessions
    initRealTimeUpdates: function() {
        this.startSessionAutoRefresh();
    },

    // Auto-refresh active sessions
    startSessionAutoRefresh: function() {
        // Refresh every 30 seconds if on sessions page
        if (window.location.pathname.includes('sesi-absensi')) {
            setInterval(() => {
                this.refreshActiveSessions();
            }, 30000);
        }
    },

    // Refresh active sessions list
    refreshActiveSessions: function() {
        fetch(`${BASE_URL}/api/dosen/sesi/active`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateActiveSessionsDisplay(data.data);
                }
            })
            .catch(error => console.error('Error refreshing sessions:', error));
    },

    // Update active sessions display
    updateActiveSessionsDisplay: function(sessions) {
        // Implementation depends on the page structure
        // This would update the sessions list with fresh data
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    DosenApp.init();
});

// Dosen utility functions
const DosenUtils = {
    // Quick session creation
    quickCreateSesi: function(kelasId, jadwalId = null) {
        const formData = new FormData();
        formData.append('kelas_id', kelasId);
        formData.append('jadwal_id', jadwalId || '');
        formData.append('tanggal', new Date().toISOString().split('T')[0]);
        formData.append('jam_buka', new Date().toTimeString().slice(0, 5));

        return fetch(`${BASE_URL}/api/dosen/sesi/quick`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json());
    },

    // Get session statistics
    getSessionStats: function(sesiId) {
        return fetch(`${BASE_URL}/api/dosen/sesi/${sesiId}/stats`)
            .then(response => response.json());
    },

    // Send session reminder
    sendSessionReminder: function(sesiId) {
        return fetch(`${BASE_URL}/api/dosen/sesi/${sesiId}/remind`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json());
    }
};