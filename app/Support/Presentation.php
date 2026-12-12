<?php

declare(strict_types=1);

function asset_url(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function app_theme(): string
{
    $theme = $_COOKIE['theme'] ?? 'light';

    return in_array($theme, ['light', 'dark'], true) ? $theme : 'light';
}

function barangay_logo_url(): string
{
    return asset_url('assets/img/Barangay tigbao logo.jpg');
}

function resident_photo_url(?array $resident): string
{
    $photo = trim((string) ($resident['profile_photo'] ?? ''));

    return $photo === '' ? '' : asset_url('uploads/profile/' . rawurlencode($photo));
}

function sweetalert_assets(): string
{
    return '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>' . PHP_EOL
        . '<script src="' . asset_url('assets/js/components/alerts.js') . '"></script>';
}

function format_date(string $date, string $format = 'M d, Y'): string
{
    return date($format, strtotime($date));
}

function format_datetime(string $date): string
{
    return date('M d, Y h:i A', strtotime($date));
}
