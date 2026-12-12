<?php
require 'app/bootstrap.php';
foreach (Database::fetchAll('SHOW COLUMNS FROM certificate_requests') as $x) echo $x['Field'].' '.$x['Type'].PHP_EOL;
echo "---\n";
foreach (['audit_events','staff_notifications','notifications','activity_logs'] as $t) { try { Database::query('SELECT * FROM '.$t.' LIMIT 0'); echo $t." ok\n"; } catch (Throwable $e) { echo $t.' '.$e->getMessage().PHP_EOL; } }
