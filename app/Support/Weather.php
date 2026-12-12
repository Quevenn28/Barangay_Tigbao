<?php

declare(strict_types=1);

/** Fetch the current weather and today's forecast for the configured barangay. */
function barangay_weather(): ?array
{
    $latitude = filter_var(getenv('BARANGAYCONNECT_WEATHER_LATITUDE') ?: '10.2968', FILTER_VALIDATE_FLOAT);
    $longitude = filter_var(getenv('BARANGAYCONNECT_WEATHER_LONGITUDE') ?: '125.0505', FILTER_VALIDATE_FLOAT);
    if ($latitude === false || $longitude === false || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        return null;
    }

    $cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'barangayconnect-weather-' . md5((string) $latitude . ',' . (string) $longitude) . '.json';
    if (is_file($cacheFile) && filemtime($cacheFile) > time() - 1800) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached)) return $cached;
    }

    // Keep a previously fetched observation available when the upstream service is down.
    $cachedWeather = is_file($cacheFile) ? json_decode((string) file_get_contents($cacheFile), true) : null;
    if (!function_exists('curl_init')) return is_array($cachedWeather) ? $cachedWeather : null;

    $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $latitude,
        'longitude' => $longitude,
        'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,wind_speed_10m',
        'hourly' => 'temperature_2m,precipitation_probability,weather_code',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
        'timezone' => 'Asia/Manila',
        'forecast_days' => 1,
    ]);
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_USERAGENT => 'Barangay Tigbao/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if (!is_string($response) || $status !== 200) return is_array($cachedWeather) ? $cachedWeather : null;

    $weather = json_decode($response, true);
    if (!is_array($weather) || !isset($weather['current'], $weather['daily'])) return is_array($cachedWeather) ? $cachedWeather : null;
    $current = $weather['current'];
    $daily = $weather['daily'];
    $weather['description'] = weather_description((int) ($current['weather_code'] ?? -1));
    $weather['daily_description'] = weather_description((int) ($daily['weather_code'][0] ?? -1));
    $weather['location'] = ['latitude' => $latitude, 'longitude' => $longitude];
    @file_put_contents($cacheFile, json_encode($weather), LOCK_EX);
    return $weather;
}

function weather_description(int $code): string
{
    return match ($code) {
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45, 48 => 'Fog', 51, 53, 55 => 'Drizzle', 56, 57 => 'Freezing drizzle',
        61, 63, 65 => 'Rain', 66, 67 => 'Freezing rain', 71, 73, 75, 77 => 'Snow',
        80, 81, 82 => 'Rain showers', 85, 86 => 'Snow showers', 95 => 'Thunderstorm',
        96, 99 => 'Thunderstorm with hail', default => 'Weather unavailable',
    };
}
