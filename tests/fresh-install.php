<?php
if(PHP_SAPI!=='cli') exit;
$pdo=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name='barangayconnect_fresh_'.date('YmdHis');
$pdo->exec('CREATE DATABASE '.$name.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE '.$name);
$sql=preg_replace('/CREATE DATABASE IF NOT EXISTS barangayconnect[^;]*;|USE barangayconnect;/','',file_get_contents(__DIR__.'/../database.sql'));
$pdo->exec($sql);
if((int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()!==0) throw new RuntimeException('Fresh install seeds staff credentials.');
file_put_contents(__DIR__.'/../.tmp/fresh-db.txt',$name);
echo "PASS: Fresh database.sql imports successfully without seeded credentials.\n";
