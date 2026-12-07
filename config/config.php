<?php
declare(strict_types=1);

/**
 * BD CNG & Rickshaw Fare and Route Estimator
 * Application Configuration
 */

// Set Dhaka Timezone (UTC+6)
date_default_timezone_set('Asia/Dhaka');

$autoloadFile = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadFile)) {
    require_once $autoloadFile;
}

// Load environment variables if .env file exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_contains($trimmed, '=')) {
            [$key, $val] = explode('=', $trimmed, 2);
            $key = trim($key);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $val;
                putenv("$key=$val");
            }
        }
    }
}

$envGet = static function (string $key, mixed $default = null): mixed {
    if (array_key_exists($key, $_ENV) && $_ENV[$key] !== null) {
        return $_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== null) {
        return $_SERVER[$key];
    }
    $val = getenv($key);
    return $val !== false ? $val : $default;
};

$parseBool = static function (mixed $value, bool $default): bool {
    if ($value === null || $value === '') {
        return $default;
    }
    if (is_bool($value)) {
        return $value;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $parsed ?? $default;
};

// Return unified configuration array
return [
    'app' => [
        'name' => 'BharaKoto? BD CNG & Rickshaw Fare Estimator',
        'env' => $envGet('APP_ENV', 'development'),
        'debug' => $parseBool($envGet('APP_DEBUG'), true),
        'demo_mode' => $parseBool($envGet('DEMO_MODE'), true),
        'timezone' => 'Asia/Dhaka',
        'default_center' => [
            'lat' => 23.8103,
            'lng' => 90.4125,
            'zoom' => 13,
            'city' => 'Dhaka'
        ]
    ],
    'mongodb' => [
        'uri' => $envGet('MONGODB_URI', 'mongodb://127.0.0.1:27017'),
        'database' => $envGet('MONGODB_DB', $envGet('DB_NAME', 'bd_fare_estimator')),
    ],
    'security' => [
        'allowed_origin' => $envGet('ALLOWED_ORIGIN', ''),
    ],
    // Legacy MySQL config (used only by database/migrate_mysql_to_mongodb.php)
    'db' => [
        'host' => $envGet('DB_HOST', '127.0.0.1'),
        'port' => (int)$envGet('DB_PORT', 3306),
        'database' => $envGet('DB_NAME', 'bd_fare_estimator'),
        'username' => $envGet('DB_USER', 'root'),
        'password' => $envGet('DB_PASS', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],
    'apis' => [
        // OpenRouteService: https://openrouteservice.org/
        // If empty or DEMO_MODE, smart simulated Dhaka routing is used
        'ors_key' => $envGet('ORS_API_KEY', 'DEMO_MODE'),

        // Barikoi Places API: https://barikoi.com/
        'barikoi_key' => $envGet('BARIKOI_API_KEY', ''),

        // OpenWeatherMap API: https://openweathermap.org/
        'openweather_key' => $envGet('OPENWEATHER_API_KEY', ''),
        'weather_dhaka_coords' => [
            'lat' => 23.8103,
            'lon' => 90.4125,
        ],

        // CARTO Basemaps API: https://carto.com/basemaps/
        'carto_key' => $envGet('CARTO_API_KEY', 'cb1_519h_1_c1d2124a1fd5cd6e4ca3528d'),
    ]
];
