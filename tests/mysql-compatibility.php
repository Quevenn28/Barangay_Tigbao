<?php
// Uses a uniquely named test database; never modifies application tables.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/Config/app.php';
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT), DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'barangayconnect_compat_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $pdo->exec("USE `$name`");
    $sql = preg_replace('/^(?:CREATE DATABASE IF NOT EXISTS|USE)\s+[^;]+;\s*$/m', '', file_get_contents(__DIR__ . '/../database.sql'));
    $pdo->exec($sql);
    echo "PASS: Complete database.sql imports.\n";
    $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY,NO_ENGINE_SUBSTITUTION'");
    $pdo->exec('CREATE TEMPORARY TABLE certificate_requests (request_date DATETIME, status VARCHAR(20))');
    $pdo->exec('CREATE TEMPORARY TABLE issue_reports (submitted_at DATETIME, status VARCHAR(20))');
    $pdo->exec("INSERT INTO certificate_requests VALUES (NOW(),'approved'),(NOW(),'rejected'),(DATE_SUB(NOW(),INTERVAL 1 YEAR),'released')");
    $pdo->exec("INSERT INTO issue_reports VALUES (NOW(),'resolved'),(NOW(),'pending')");
    $checked = 0;
    foreach (['dashboard.php', 'analytics.php'] as $file) {
        $source = file_get_contents(__DIR__ . '/../admin/' . $file);
        preg_match_all('/Database::fetchAll\("(\s*SELECT DATE_FORMAT.*?)"\);/s', $source, $matches);
        foreach ($matches[1] as $query) {
            $rows = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
            $current = array_values(array_filter($rows, fn($row) => (int)$row['total'] === 2));
            if (count($current) !== 1) throw new RuntimeException('Monthly grouping failed: ' . $file);
            $checked++;
        }
    }
    if ($checked !== 3) throw new RuntimeException('Expected three monthly queries.');
    echo "PASS: All three monthly chart queries work with strict MySQL grouping.\n";
} finally {
    $pdo->exec("DROP DATABASE `$name`");
}
