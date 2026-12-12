<?php
require 'app/bootstrap.php';
$sql=file_get_contents(__DIR__.'/../migrations/simulated-qr-payments.sql');
$sql=preg_replace('/^\s*--.*$/m','',$sql);
foreach(explode(';',$sql) as $statement){$statement=trim($statement);if($statement!=='')Database::query($statement);}
echo "Applied simulated QR payment schema.\n";
