<?php

declare(strict_types=1);

function create_notification(
    int $residentId,
    string $type,
    string $title,
    string $message,
    ?int $referenceId = null,
    ?string $referenceType = null
): void {
    Database::query(
        'INSERT INTO notifications (resident_id, type, title, message, reference_id, reference_type) VALUES (?, ?, ?, ?, ?, ?)',
        [$residentId, $type, $title, $message, $referenceId, $referenceType]
    );
}

function get_unread_count(int $residentId): int
{
    return Database::count(
        "SELECT COUNT(*) FROM notifications WHERE resident_id = ? AND status = 'unread'",
        [$residentId]
    );
}

function log_activity(string $userType, int $userId, string $action, string $description = ''): void
{
    Database::query(
        'INSERT INTO activity_logs (user_type, user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)',
        [
            $userType,
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]
    );
}

function get_setting(string $key, string $default = ''): string
{
    $settings = &$GLOBALS['bc_settings_cache'];
    if (!is_array($settings)) $settings = [];
    if (array_key_exists($key, $settings)) {
        return $settings[$key];
    }

    $row = Database::fetchOne('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
    $settings[$key] = $row === null ? $default : (string) $row['setting_value'];

    return $settings[$key];
}

function update_setting(string $key, string $value): void
{
    if (str_ends_with($key, '_fee')) {
        $actor = auth_admin();
        if (!$actor) throw new InvalidArgumentException('Authentication required.');
        assert_role($actor, ['captain']);
        $value = money_decimal(money_cents($value));
        $old = Database::fetchOne('SELECT setting_value FROM settings WHERE setting_key=?', [$key]);
        Database::transaction(function () use($key,$value,$old,$actor): void {
            Database::query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]);
            audit_event($actor,'certificate_fee_changed','setting',null,[$key=>$old['setting_value']??null],[$key=>$value]);
        });
        unset($GLOBALS['bc_settings_cache'][$key]);
        return;
    }
    Database::query(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
    unset($GLOBALS['bc_settings_cache'][$key]);
}
