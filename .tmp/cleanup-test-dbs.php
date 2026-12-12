<?php
$p = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach ($p->query("SHOW DATABASES LIKE 'barangayconnect_sim%'") as $row) {
    $name = (string)$row[0];
    if (!preg_match('/^barangayconnect_sim(test|http)_[a-f0-9]{8}$/D', $name)) throw new RuntimeException('Unexpected database name: '.$name);
    $p->exec('DROP DATABASE `'.$name.'`');
    echo "dropped $name\n";
}
