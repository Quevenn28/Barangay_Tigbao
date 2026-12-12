<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/bootstrap.php';
$before=[];
foreach(['admin_users','residents','certificate_requests','activity_logs'] as $table) $before[$table]=Database::count('SELECT COUNT(*) FROM '.$table);
Database::connect()->exec(file_get_contents(__DIR__.'/../migrations/governance.sql'));
Database::connect()->exec(file_get_contents(__DIR__.'/../migrations/governance-immutability.sql'));
foreach($before as $table=>$count) {
 if(Database::count('SELECT COUNT(*) FROM '.$table)!==$count) throw new RuntimeException('Unexpected record count change: '.$table);
}
echo "Migration applied. Existing account, resident, request and activity counts preserved.\n";