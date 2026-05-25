<?php
// ============================================================
//  api/weather.php
//  Returns current weather for Mercedes, Camarines Norte
//  Uses: OpenWeatherMap Current Weather Data API (free tier)
//
//  GET  api/weather.php
//  Returns JSON: { success, temp, feels_like, description,
//                  humidity, wind_speed, icon, city }
// ============================================================

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600'); // cache 10 min

// ── Build OWM request ─────────────────────────────────────
$apiKey = defined('OPENWEATHER_API_KEY') ? OPENWEATHER_API_KEY : '';
$lat    = defined('WEATHER_LAT')         ? WEATHER_LAT         : '14.1100';
$lng    = defined('WEATHER_LNG')         ? WEATHER_LNG         : '122.8780';

if (empty($apiKey) || $apiKey === 'YOUR_OPENWEATHER_API_KEY_HERE') {
    // No key — return a realistic fallback so the widget still shows
    echo json_encode([
        'success'     => false,
        'temp'        => 30,
        'feels_like'  => 34,
        'description' => 'Partly Cloudy',
        'humidity'    => 78,
        'wind_speed'  => 12,
        'icon'        => '02d',
        'city'        => 'Mercedes, Camarines Norte',
        'note'        => 'Live weather unavailable — configure OPENWEATHER_API_KEY in config.php'
    ]);
    exit;
}

$url = "https://api.openweathermap.org/data/2.5/weather"
     . "?lat={$lat}&lon={$lng}"
     . "&appid={$apiKey}"
     . "&units=metric"
     . "&lang=en";

// ── Fetch from OWM ────────────────────────────────────────
$ctx = stream_context_create([
    'http' => [
        'timeout'        => 6,
        'ignore_errors'  => true,
        'method'         => 'GET',
    ]
]);

$raw = @file_get_contents($url, false, $ctx);

if ($raw === false) {
    echo json_encode([
        'success'     => false,
        'temp'        => 30,
        'feels_like'  => 34,
        'description' => 'Sunny',
        'humidity'    => 75,
        'wind_speed'  => 10,
        'icon'        => '01d',
        'city'        => 'Mercedes, Camarines Norte',
        'note'        => 'Could not reach OpenWeatherMap API'
    ]);
    exit;
}

$data = json_decode($raw, true);

if (!isset($data['main'])) {
    $msg = $data['message'] ?? 'Invalid API response';
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

// ── Format response ───────────────────────────────────────
echo json_encode([
    'success'     => true,
    'temp'        => round($data['main']['temp']),
    'feels_like'  => round($data['main']['feels_like']),
    'description' => ucfirst($data['weather'][0]['description'] ?? 'Clear'),
    'humidity'    => $data['main']['humidity'],
    'wind_speed'  => round(($data['wind']['speed'] ?? 0) * 3.6), // m/s → km/h
    'icon'        => $data['weather'][0]['icon'] ?? '01d',
    'city'        => 'Mercedes, Camarines Norte',
    'sunrise'     => date('g:i A', ($data['sys']['sunrise'] ?? 0) + (8 * 3600)), // PHT UTC+8
    'sunset'      => date('g:i A', ($data['sys']['sunset']  ?? 0) + (8 * 3600)),
]);