<?php

declare(strict_types=1);

function auth_resident(): ?array
{
    if (empty($_SESSION['resident_id'])) {
        return null;
    }

    $resident = Database::fetchOne(
        'SELECT * FROM residents WHERE id = ? AND is_active = 1',
        [(int) $_SESSION['resident_id']]
    );
    if (!$resident || !resident_application_allows_login((int) $resident['id']) || !hash_equals(hash('sha256', $resident['password']), (string) ($_SESSION['resident_password_version'] ?? ''))) {
        unset($_SESSION['resident_id'], $_SESSION['resident_password_version']);
        return null;
    }
    return $resident;
}

function auth_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $admin = Database::fetchOne(
        'SELECT * FROM admin_users WHERE admin_id = ? AND is_active = 1',
        [(int) $_SESSION['admin_id']]
    );
    if (!$admin || !hash_equals(hash('sha256', $admin['password']), (string) ($_SESSION['admin_password_version'] ?? ''))) {
        unset($_SESSION['admin_id'], $_SESSION['admin_password_version']);
        return null;
    }
    return $admin;
}

function require_resident_auth(): array
{
    $resident = auth_resident();
    if ($resident === null) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    return $resident;
}

function require_admin_auth(): array
{
    $admin = auth_admin();
    if ($admin === null) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }

    $route = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($route === 'dashboard.php' && in_array(staff_role($admin), ['treasurer', 'secretary'], true)) {
        header('Location: ' . staff_home($admin)); exit;
    }
    if (!staff_route_allowed($admin, $route)) {
        audit_event($admin, 'unauthorized_access', 'route', null, [], [], $route);
        flag_transaction('unauthorized_access', bin2hex(random_bytes(12)), 'Denied route: '.$route, null, (int)$admin['admin_id']);
        http_response_code(403); exit('You do not have permission to access this page.');
    }
    return $admin;
}

function login_resident(int $id): void
{
    $resident = Database::fetchOne('SELECT password FROM residents WHERE id = ? AND is_active = 1', [$id]);
    if (!$resident || !resident_application_allows_login($id)) {
        throw new RuntimeException('This account is not approved for sign in.');
    }
    session_regenerate_id(true);
    unset($_SESSION['admin_id']);
    $_SESSION['resident_id'] = $id;
    $_SESSION['resident_password_version'] = hash('sha256', $resident['password']);
    $_SESSION['user_type'] = 'resident';
}

function login_admin(int $id): void
{
    $admin = Database::fetchOne('SELECT * FROM admin_users WHERE admin_id=? AND is_active=1', [$id]);
    if (!$admin || !in_array(staff_role($admin), ['captain','treasurer','secretary'], true)) throw new InvalidArgumentException('Ask the Captain to assign an authorized staff role.');
    session_regenerate_id(true);
    unset($_SESSION['resident_id']);
    $_SESSION['admin_id'] = $id;
    $_SESSION['admin_password_version'] = hash('sha256', $admin['password']);
    $_SESSION['user_type'] = 'admin';
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
