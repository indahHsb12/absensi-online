// Admin-specific JavaScript functionality

const AdminApp = {
    // Initialize admin functionality
    init: function() {
        this.initDataTables();
        this.initCharts();
        this.initUserManagement();
        this.initSettings();
    },

    // Initialize data tables with enhanced features
    initDataTables: function() {
        // Auto-initialize tables with data-table class
        document.querySelectorAll('table').forEach(table => {
            if (table.classList.contains('data-table')) {
                this.enhanceTable(table);
            }
        });
    },

    // Enhance table with sorting and filtering
    enhanceTable: function(table) {
        const headers = table.querySelectorAll('th[data-sort]');
        
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header.cellIndex, header.dataset.sort);
            });
        });

        // Add search functionality if table has search
        const searchInput = table.closest('.table-container')?.querySelector('.table-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.filterTable(table, e.target.value);
            });
        }
    },

    // Sort table by column
    sortTable: function(table, columnIndex, dataType) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isAscending = !table.dataset.sortAscending || table.dataset.sortAscending === 'false';
        
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            let comparison = 0;
            
            switch (dataType) {
                case 'number':
                    comparison = parseFloat(aValue) - parseFloat(bValue);
                    break;
                case 'date':
                    comparison = new Date(aValue) - new Date(bValue);
                    break;
                default:
                    comparison = aValue.localeCompare(bValue);
            }
            
            return isAscending ? comparison : -comparison;
        });

        // Remove existing rows
        while (tbody.firstChild) {
            tbody.removeChild(tbody.firstChild);
        }

        // Add sorted rows
        rows.forEach(row => tbody.appendChild(row));
        
        // Update sort indicator
        table.dataset.sortAscending = isAscending;
        
        // Update header classes
        table.querySelectorAll('th').forEach(th => th.classList.remove('sort-asc', 'sort-desc'));
        const currentHeader = table.querySelectorAll('th')[columnIndex];
        currentHeader.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
    },

    // Filter table rows
    filterTable: function(table, searchTerm) {
        const rows = table.querySelectorAll('tbody tr');
        const lowerSearchTerm = searchTerm.toLowerCase();
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(lowerSearchTerm) ? '' : 'none';
        });
    },

    // Initialize charts for admin dashboard
    initCharts: function() {
        // Attendance statistics chart
        const attendanceChart = document.getElementById('attendanceChart');
        if (attendanceChart) {
            this.initAttendanceChart();
        }

        // User statistics chart
        const userChart = document.getElementById('userChart');
        if (userChart) {
            this.initUserChart();
        }
    },

    // Initialize attendance statistics chart
    initAttendanceChart: function() {
        // This would typically fetch data from API
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        
        // Example data - in real app, this would come from API
        const data = {
            labels: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            datasets: [{
                label: 'Kehadiran',
                data: [65, 59, 80, 81, 56, 55],
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }, {
                label: 'Keterlambatan',
                data: [28, 48, 40, 19, 86, 27],
                backgroundColor: 'rgba(255, 206, 86, 0.2)',
                borderColor: 'rgba(255, 206, 86, 1)',
                borderWidth: 1
            }]
        };

        new Chart(ctx, {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    },

    // Initialize user statistics chart
    initUserChart: function() {
        const ctx = document.getElementById('userChart').getContext('2d');
        
        const data = {
            labels: ['Admin', 'Dosen', 'Mahasiswa'],
            datasets: [{
                data: [5, 15, 150],
                backgroundColor: [
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(54, 162, 235, 0.8)',
                    'rgba(75, 192, 192, 0.8)'
                ]
            }]
        };

        new Chart(ctx, {
            type: 'pie',
            data: data,
            options: {
                responsive: true
            }
        });
    },

    // User management functionality
    initUserManagement: function() {
        // Bulk actions
        const bulkAction = document.getElementById('bulkAction');
        const bulkSubmit = document.getElementById('bulkSubmit');
        const userCheckboxes = document.querySelectorAll('.user-checkbox');

        if (bulkAction && bulkSubmit) {
            bulkSubmit.addEventListener('click', () => {
                const selectedUsers = Array.from(userCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value);

                if (selectedUsers.length === 0) {
                    app.showToast('Pilih user terlebih dahulu', 'warning');
                    return;
                }

                const action = bulkAction.value;
                this.handleBulkAction(action, selectedUsers);
            });
        }

        // User status toggles
        document.querySelectorAll('.user-status-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                const userId = e.target.dataset.userId;
                const newStatus = e.target.checked ? 'aktif' : 'nonaktif';
                this.updateUserStatus(userId, newStatus);
            });
        });
    },

    // Handle bulk actions for users
    handleBulkAction: function(action, userIds) {
        const actions = {
            'activate': 'Aktifkan',
            'deactivate': 'Nonaktifkan',
            'delete': 'Hapus'
        };

        const actionText = actions[action];
        if (!actionText) return;

        if (confirm(`Apakah Anda yakin ingin ${actionText.toLowerCase()} ${userIds.length} user?`)) {
            this.performBulkAction(action, userIds);
        }
    },

    // Perform bulk action via API
    performBulkAction: function(action, userIds) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('user_ids', JSON.stringify(userIds));

        fetch(`${BASE_URL}/api/admin/users/bulk-action`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                app.showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan', 'error');
        });
    },

    // Update user status
    updateUserStatus: function(userId, status) {
        fetch(`${BASE_URL}/api/admin/users/${userId}/status`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ status: status })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast(`Status user berhasil diubah menjadi ${status}`, 'success');
            } else {
                app.showToast(data.message, 'error');
                // Revert toggle
                const toggle = document.querySelector(`[data-user-id="${userId}"]`);
                if (toggle) toggle.checked = status === 'aktif';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan', 'error');
        });
    },

    // Settings management
    initSettings: function() {
        const settingsForm = document.getElementById('settingsForm');
        if (settingsForm) {
            settingsForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.saveSettings(settingsForm);
            });
        }

        // Location map initialization
        const locationMap = document.getElementById('locationMap');
        if (locationMap) {
            this.initLocationMap();
        }
    },

    // Initialize location map for campus settings
    initLocationMap: function() {
        // This would initialize a map for setting campus location
        const mapElement = document.getElementById('locationMap');
        if (!mapElement) return;

        // Example using Leaflet.js (you'd need to include Leaflet in your project)
        console.log('Initializing location map...');
        
        // In a real implementation, you would:
        // 1. Initialize map
        // 2. Add marker for current campus location
        // 3. Allow dragging marker to new location
        // 4. Update hidden input fields with new coordinates
    },

    // Save settings via API
    saveSettings: function(form) {
        const formData = new FormData(form);
        
        fetch(`${BASE_URL}/api/admin/settings`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                app.showToast('Pengaturan berhasil disimpan', 'success');
            } else {
                app.showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            app.showToast('Terjadi kesalahan saat menyimpan pengaturan', 'error');
        });
    },

    // Export data functionality
    initExport: function() {
        const exportButtons = document.querySelectorAll('.export-btn');
        
        exportButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const format = e.target.dataset.format;
                const type = e.target.dataset.type;
                this.exportData(type, format);
            });
        });
    },

    // Export data in various formats
    exportData: function(type, format) {
        const params = new URLSearchParams(window.location.search);
        params.append('format', format);
        params.append('export', 'true');

        const url = `${BASE_URL}/modules/admin/laporan/export-${format}.php?${params.toString()}`;
        
        window.open(url, '_blank');
    },

    // Real-time statistics updates
    initRealTimeStats: function() {
        // Update stats every 30 seconds
        setInterval(() => {
            this.updateDashboardStats();
        }, 30000);
    },

    // Update dashboard statistics
    updateDashboardStats: function() {
        fetch(`${BASE_URL}/api/admin/stats`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateStatsDisplay(data.data);
                }
            })
            .catch(error => console.error('Error updating stats:', error));
    },

    // Update stats display
    updateStatsDisplay: function(stats) {
        // Update various stat elements
        Object.keys(stats).forEach(statKey => {
            const element = document.getElementById(`stat-${statKey}`);
            if (element) {
                element.textContent = stats[statKey];
                
                // Add animation
                element.classList.add('stat-update');
                setTimeout(() => {
                    element.classList.remove('stat-update');
                }, 1000);
            }
        });
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    AdminApp.init();
});

// Additional admin utilities
const AdminUtils = {
    // Generate report
    generateReport: function(reportType, params = {}) {
        const url = new URL(`${BASE_URL}/api/admin/reports/${reportType}`);
        Object.keys(params).forEach(key => {
            url.searchParams.append(key, params[key]);
        });

        return fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    return data.data;
                } else {
                    throw new Error(data.message);
                }
            });
    },

    // Send notification to users
    sendNotification: function(userIds, title, message) {
        return fetch(`${BASE_URL}/api/admin/notifications`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                user_ids: userIds,
                title: title,
                message: message
            })
        })
        .then(response => response.json());
    },

    // Backup database
    backupDatabase: function() {
        return fetch(`${BASE_URL}/api/admin/backup`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json());
    },

    // System health check
    systemHealthCheck: function() {
        return fetch(`${BASE_URL}/api/admin/health`)
            .then(response => response.json());
    }
};