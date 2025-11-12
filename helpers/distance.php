<?php
/**
 * Distance calculation helper functions
 * Menggunakan Haversine formula untuk menghitung jarak antara dua koordinat
 */

/**
 * Calculate distance between two coordinates using Haversine formula
 * 
 * @param float $lat1 Latitude titik pertama
 * @param float $lon1 Longitude titik pertama
 * @param float $lat2 Latitude titik kedua
 * @param float $lon2 Longitude titik kedua
 * @param string $unit Unit yang diinginkan (m=meter, k=kilometer, n=nautical miles)
 * @return float Jarak dalam unit yang diminta
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2, $unit = 'm') {
    // Validate coordinates
    if (!validateCoordinates($lat1, $lon1) || !validateCoordinates($lat2, $lon2)) {
        throw new InvalidArgumentException('Invalid coordinates provided');
    }
    
    $earthRadius = [
        'm' => 6371000,        // meters
        'k' => 6371,           // kilometers
        'n' => 3440,           // nautical miles
        'mi' => 3959           // miles
    ];
    
    $radius = $earthRadius[$unit] ?? $earthRadius['m'];
    
    // Convert degrees to radians
    $latFrom = deg2rad($lat1);
    $lonFrom = deg2rad($lon1);
    $latTo = deg2rad($lat2);
    $lonTo = deg2rad($lon2);
    
    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;
    
    // Haversine formula
    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos($latFrom) * cos($latTo) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $radius * $c;
    
    return round($distance, 2);
}

/**
 * Validate coordinates
 * 
 * @param float $latitude Latitude to validate
 * @param float $longitude Longitude to validate
 * @return bool True if coordinates are valid
 */
function validateCoordinates($latitude, $longitude) {
    $lat = floatval($latitude);
    $lon = floatval($longitude);
    
    if ($lat < -90 || $lat > 90) {
        return false;
    }
    
    if ($lon < -180 || $lon > 180) {
        return false;
    }
    
    return true;
}

/**
 * Check if location is within allowed radius
 * 
 * @param float $userLat User latitude
 * @param float $userLon User longitude
 * @param float $targetLat Target latitude
 * @param float $targetLon Target longitude
 * @param float $radius Allowed radius in meters
 * @return array ['within_radius' => bool, 'distance' => float, 'message' => string]
 */
function isWithinRadius($userLat, $userLon, $targetLat, $targetLon, $radius) {
    try {
        $distance = calculateDistance($userLat, $userLon, $targetLat, $targetLon, 'm');
        
        $withinRadius = $distance <= $radius;
        
        $message = $withinRadius 
            ? "Lokasi valid. Jarak: " . formatDistance($distance)
            : "Lokasi di luar radius. Jarak: " . formatDistance($distance) . " dari " . formatDistance($radius) . " yang diizinkan";
        
        return [
            'within_radius' => $withinRadius,
            'distance' => $distance,
            'message' => $message
        ];
        
    } catch (Exception $e) {
        return [
            'within_radius' => false,
            'distance' => 0,
            'message' => 'Error calculating distance: ' . $e->getMessage()
        ];
    }
}

/**
 * Format distance for display
 * 
 * @param float $distance Distance in meters
 * @param int $decimals Number of decimal places
 * @return string Formatted distance string
 */
function formatDistance($distance, $decimals = 0) {
    if ($distance < 1000) {
        return round($distance, $decimals) . ' meter';
    } else if ($distance < 100000) {
        return round($distance / 1000, 2) . ' km';
    } else {
        return round($distance / 1000, 1) . ' km';
    }
}

/**
 * Get campus location from settings
 * 
 * @return array Campus location data
 */
function getCampusLocation() {
    global $conn;
    
    $query = "SELECT setting_key, setting_value FROM settings 
              WHERE setting_key IN ('kampus_latitude', 'kampus_longitude', 'radius_absensi', 'nama_kampus')";
    $result = mysqli_query($conn, $query);
    
    $settings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    return [
        'latitude' => floatval($settings['kampus_latitude'] ?? '-6.200000'),
        'longitude' => floatval($settings['kampus_longitude'] ?? '106.816666'),
        'radius' => floatval($settings['radius_absensi'] ?? 100),
        'nama_kampus' => $settings['nama_kampus'] ?? 'Universitas Example'
    ];
}

/**
 * Calculate distance to campus
 * 
 * @param float $userLat User latitude
 * @param float $userLon User longitude
 * @return array Distance information
 */
function calculateDistanceToCampus($userLat, $userLon) {
    $campus = getCampusLocation();
    
    $distance = calculateDistance($userLat, $userLon, $campus['latitude'], $campus['longitude'], 'm');
    $withinRadius = $distance <= $campus['radius'];
    
    return [
        'distance' => $distance,
        'within_radius' => $withinRadius,
        'campus_location' => $campus,
        'formatted_distance' => formatDistance($distance)
    ];
}

/**
 * Get multiple distances for locations
 * 
 * @param array $locations Array of locations [['lat' => x, 'lon' => y], ...]
 * @param float $targetLat Target latitude
 * @param float $targetLon Target longitude
 * @param string $unit Unit for distance
 * @return array Distances for each location
 */
function getMultipleDistances($locations, $targetLat, $targetLon, $unit = 'm') {
    $distances = [];
    
    foreach ($locations as $index => $location) {
        try {
            $distance = calculateDistance(
                $location['lat'], 
                $location['lon'], 
                $targetLat, 
                $targetLon, 
                $unit
            );
            
            $distances[] = [
                'index' => $index,
                'distance' => $distance,
                'formatted_distance' => formatDistance($distance),
                'location' => $location
            ];
            
        } catch (Exception $e) {
            $distances[] = [
                'index' => $index,
                'distance' => null,
                'formatted_distance' => 'Invalid coordinates',
                'error' => $e->getMessage(),
                'location' => $location
            ];
        }
    }
    
    // Sort by distance
    usort($distances, function($a, $b) {
        if ($a['distance'] === null) return 1;
        if ($b['distance'] === null) return -1;
        return $a['distance'] <=> $b['distance'];
    });
    
    return $distances;
}

/**
 * Calculate travel time estimate (rough estimation)
 * 
 * @param float $distance Distance in meters
 * @param string $mode Transportation mode ('walking', 'driving', 'cycling')
 * @return array Travel time estimate
 */
function estimateTravelTime($distance, $mode = 'walking') {
    $speeds = [
        'walking' => 1.4,      // m/s (5 km/h)
        'cycling' => 4.2,      // m/s (15 km/h)
        'driving' => 13.9      // m/s (50 km/h)
    ];
    
    $speed = $speeds[$mode] ?? $speeds['walking'];
    $timeSeconds = $distance / $speed;
    
    if ($timeSeconds < 60) {
        $formattedTime = round($timeSeconds) . ' detik';
    } else if ($timeSeconds < 3600) {
        $formattedTime = round($timeSeconds / 60) . ' menit';
    } else {
        $hours = floor($timeSeconds / 3600);
        $minutes = round(($timeSeconds % 3600) / 60);
        $formattedTime = $hours . ' jam ' . $minutes . ' menit';
    }
    
    return [
        'seconds' => round($timeSeconds),
        'formatted' => $formattedTime,
        'mode' => $mode,
        'speed' => $speed * 3.6 // Convert to km/h
    ];
}
?>