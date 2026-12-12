<?php
// CLI-only integration check; all fixture changes are rolled back.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$db = Database::connect();
$db->exec(file_get_contents(__DIR__ . '/../migrations/password-resets.sql'));
$db->beginTransaction();
try {
    $old = password_hash('Old-test-password', PASSWORD_BCRYPT);
    $new = password_hash('New-test-password', PASSWORD_BCRYPT);
    $id = Database::insert('INSERT INTO residents (full_name,email,phone,address,purok,password) VALUES (?,?,?,?,?,?)', ['Reset test', bin2hex(random_bytes(12)) . '@example.invalid', '09000000000', 'Test', 'Test', $old]);
    login_resident($id);
    if (!auth_resident()) throw new RuntimeException('Login session rejected');
    $hash = hash('sha256', random_bytes(32));
    Database::query('INSERT INTO password_resets VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))', [$id, $hash, $old]);
    $sql = 'UPDATE residents r JOIN password_resets p ON p.resident_id = r.id SET r.password = ? WHERE p.token_hash = ? AND p.expires_at > NOW() AND r.is_active = 1 AND r.password = p.password_hash';
    if (Database::query($sql, [$new, str_repeat('0', 64)])->rowCount() !== 0) throw new RuntimeException('Invalid token accepted');
    Database::query('UPDATE password_resets SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE resident_id = ?', [$id]);
    if (Database::query($sql, [$new, $hash])->rowCount() !== 0) throw new RuntimeException('Expired token accepted');
    Database::query('UPDATE password_resets SET expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE resident_id = ?', [$id]);
    if (Database::query($sql, [$new, $hash])->rowCount() !== 1) throw new RuntimeException('Valid token rejected');
    if (Database::query($sql, [$old, $hash])->rowCount() !== 0) throw new RuntimeException('Used token accepted');
    if (auth_resident() !== null) throw new RuntimeException('Old session still accepted');
    echo "PASS: invalid, expired, valid, reused tokens and session invalidation.\n";
} finally {
    $db->rollBack();
}
