<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/FareEstimatorService.php';
require_once __DIR__ . '/../../src/Security.php';
require_once __DIR__ . '/../../src/RateLimiter.php';

Security::sendApiHeaders('GET, POST, OPTIONS');

// Rate limiting: 30 requests per minute per IP
RateLimiter::enforce('estimate', 30, 60);

try {
    // Parse input from JSON body or POST form data
    $input = [];
    $rawBody = file_get_contents('php://input');
    if (!empty($rawBody)) {
        $jsonDecoded = json_decode($rawBody, true);
        if (is_array($jsonDecoded)) {
            $input = $jsonDecoded;
        }
    }
    if (empty($input)) {
        $input = $_POST;
    }

    $originLat = filter_var($input['origin_lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $originLng = filter_var($input['origin_lng'] ?? null, FILTER_VALIDATE_FLOAT);
    $destLat   = filter_var($input['dest_lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $destLng   = filter_var($input['dest_lng'] ?? null, FILTER_VALIDATE_FLOAT);
    $vehicle   = trim((string)($input['vehicle_type'] ?? 'pedal_rickshaw'));

    $overridePeak = array_key_exists('is_peak_hour', $input)
        ? filter_var($input['is_peak_hour'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
        : null;
    $overrideRain = array_key_exists('is_raining', $input)
        ? filter_var($input['is_raining'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
        : null;

    if ($originLat === false || $originLng === false || $destLat === false || $destLng === false
        || $originLat < -90 || $originLat > 90 || $destLat < -90 || $destLat > 90
        || $originLng < -180 || $originLng > 180 || $destLng < -180 || $destLng > 180) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Valid origin (lat, lng) and destination (lat, lng) coordinates are required.'
        ]);
        exit;
    }

    $validVehicles = ['pedal_rickshaw', 'battery_rickshaw', 'cng', 'leguna'];
    if (!in_array($vehicle, $validVehicles, true)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => "Invalid vehicle_type. Must be one of: " . implode(', ', $validVehicles)
        ]);
        exit;
    }

    $service = new FareEstimatorService();
    $result = $service->estimate(
        $originLat,
        $originLng,
        $destLat,
        $destLng,
        $vehicle,
        $overridePeak,
        $overrideRain
    );

    echo json_encode([
        'status' => 'success',
        'data' => $result
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);
    error_log('Estimate API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode([
        'status' => 'error',
        'message' => Security::jsonErrorMessage($e)
    ]);
}
