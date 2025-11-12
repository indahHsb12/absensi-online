// Geolocation Handler

const geoLocation = {
    // Check if geolocation is supported
    isSupported: function() {
        return 'geolocation' in navigator;
    },
    
    // Get current position
    getCurrentPosition: function() {
        return new Promise((resolve, reject) => {
            if (!this.isSupported()) {
                reject(new Error('Geolocation tidak didukung oleh browser Anda'));
                return;
            }
            
            const options = {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            };
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    resolve({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                        accuracy: position.coords.accuracy
                    });
                },
                (error) => {
                    let errorMessage = 'Gagal mendapatkan lokasi';
                    
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage = 'Izin akses lokasi ditolak. Silakan aktifkan izin lokasi di browser Anda.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage = 'Informasi lokasi tidak tersedia';
                            break;
                        case error.TIMEOUT:
                            errorMessage = 'Waktu permintaan lokasi habis';
                            break;
                    }
                    
                    reject(new Error(errorMessage));
                },
                options
            );
        });
    },
    
    // Calculate distance between two coordinates using Haversine formula
    calculateDistance: function(lat1, lon1, lat2, lon2) {
        const R = 6371000; // Earth radius in meters
        const dLat = this.toRad(lat2 - lat1);
        const dLon = this.toRad(lon2 - lon1);
        
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(this.toRad(lat1)) * Math.cos(this.toRad(lat2)) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        const distance = R * c;
        
        return distance; // return in meters
    },
    
    // Convert degrees to radians
    toRad: function(degrees) {
        return degrees * (Math.PI / 180);
    },
    
    // Format distance for display
    formatDistance: function(meters) {
        if (meters < 1000) {
            return Math.round(meters) + ' meter';
        } else {
            return (meters / 1000).toFixed(2) + ' km';
        }
    },
    
    // Check if location is within radius
    isWithinRadius: function(userLat, userLon, campusLat, campusLon, radius) {
        const distance = this.calculateDistance(userLat, userLon, campusLat, campusLon);
        return {
            withinRadius: distance <= radius,
            distance: distance
        };
    },
    
    // Watch position (continuous tracking)
    watchPosition: function(callback) {
        if (!this.isSupported()) {
            console.error('Geolocation tidak didukung');
            return null;
        }
        
        const options = {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        };
        
        return navigator.geolocation.watchPosition(
            (position) => {
                callback({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy
                });
            },
            (error) => {
                console.error('Error watching position:', error);
            },
            options
        );
    },
    
    // Clear watch
    clearWatch: function(watchId) {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
        }
    },
    
    // Request permission (for browsers that require explicit permission)
    requestPermission: function() {
        return new Promise((resolve, reject) => {
            if (!this.isSupported()) {
                reject(new Error('Geolocation tidak didukung'));
                return;
            }
            
            navigator.permissions.query({ name: 'geolocation' })
                .then((permissionStatus) => {
                    if (permissionStatus.state === 'granted') {
                        resolve(true);
                    } else if (permissionStatus.state === 'prompt') {
                        // Will prompt user
                        this.getCurrentPosition()
                            .then(() => resolve(true))
                            .catch((error) => reject(error));
                    } else {
                        reject(new Error('Izin lokasi ditolak'));
                    }
                })
                .catch(() => {
                    // Fallback for browsers that don't support permissions API
                    this.getCurrentPosition()
                        .then(() => resolve(true))
                        .catch((error) => reject(error));
                });
        });
    }
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = geoLocation;
}

console.log('Geolocation JS loaded successfully');