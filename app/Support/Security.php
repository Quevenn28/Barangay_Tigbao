<?php

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }

    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return sprintf(
        '<input type="hidden" name="%s" value="%s">',
        h(CSRF_TOKEN_NAME),
        h(csrf_token())
    );
}

function verify_csrf(): bool
{
    $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    $expected = $_SESSION[CSRF_TOKEN_NAME] ?? '';
    return is_string($token) && is_string($expected) && $expected !== '' && $token !== '' && hash_equals($expected, $token);
}

function is_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function safe_local_redirect(string $redirect, string $fallback = 'index.php'): string
{
    $redirect = trim(str_replace('\\', '/', $redirect));
    if (
        $redirect === ''
        || str_starts_with($redirect, '//')
        || preg_match('/^[a-z][a-z0-9+\-.]*:/i', $redirect)
        || str_contains($redirect, "\n")
        || str_contains($redirect, "\r")
    ) {
        return $fallback;
    }

    return $redirect;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize(mixed $value): string
{
    return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone(string $phone): bool
{
    $normalized = preg_replace('/[\s\-()]/', '', $phone);

    return is_string($normalized) && preg_match('/^(09|\+639)\d{9}$/', $normalized) === 1;
}
