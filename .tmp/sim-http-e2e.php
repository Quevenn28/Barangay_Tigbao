<?php
$root = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','root',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db='barangayconnect_simhttp_'.bin2hex(random_bytes(4)); $root->exec('CREATE DATABASE '.$db.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); $server=null;
try {
  $env=getenv(); $env['BARANGAYCONNECT_DB_HOST']='127.0.0.1'; $env['BARANGAYCONNECT_DB_PORT']='3306'; $env['BARANGAYCONNECT_DB_NAME']=$db; $env['BARANGAYCONNECT_DB_USER']='root'; $env['BARANGAYCONNECT_DB_PASS']='root';
  $cmd=[PHP_BINARY,'-d','session.save_path='.realpath(__DIR__),' -S'];
  $cmd=[PHP_BINARY,'-d','session.save_path='.realpath(__DIR__),'-S','127.0.0.1:8774','-t',dirname(__DIR__)];
  $spec=[0=>['pipe','r'],1=>['file',__DIR__.'/sim-http-server.log','a'],2=>['file',__DIR__.'/sim-http-server.log','a']];
  $server=proc_open($cmd,$spec,$pipes,dirname(__DIR__),$env);
  usleep(700000);
  $pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db.';charset=utf8mb4','root','root',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $sql=preg_replace('/CREATE DATABASE IF NOT EXISTS [^;]*;|USE [^;]*;/','',file_get_contents(__DIR__.'/../database.sql')); $pdo->exec($sql);
  $h=password_hash('Test-Pass-123456',PASSWORD_DEFAULT);
  $pdo->prepare("INSERT INTO admin_users(fullname,username,password,role) VALUES('Treasurer','t',?,'treasurer')")->execute([$h]);
  $pdo->prepare("INSERT INTO residents(full_name,email,phone,address,purok,password,is_verified) VALUES('HTTP Resident','http-resident@example.invalid','','Tigbao','Purok 1',?,1)")->execute([$h]);
  $rid=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO resident_masterlist(resident_code,account_id,first_name,last_name,full_name,address,purok,residency_status,verification_status,source) VALUES('HTTP-RESIDENT',?,'HTTP','Resident','HTTP Resident','Tigbao','Purok 1','active','verified','test')")->execute([$rid]);
  $pdo->exec("INSERT INTO certificate_requests(resident_id,tracking_number,certificate_type,purpose,status,requester_master_id,beneficiary_id,beneficiary_snapshot,fee_due,payment_status,verification_status,payment_method) VALUES($rid,'CERT-HTTP-QR','barangay_clearance','QR route test','pending',1,1,'{}','50.00','pending','verified','simulated_qr')");
  $req=(int)$pdo->lastInsertId();
  $token=bin2hex(random_bytes(32)); $reference='BT-'.strtoupper(bin2hex(random_bytes(8))); $url='http://127.0.0.1:8774/simulated-payment.php?t='.$token;
  require_once __DIR__.'/../app/Lib/QrCode/Ecl.php'; require_once __DIR__.'/../app/Lib/QrCode/Mode.php'; require_once __DIR__.'/../app/Lib/QrCode/QrSegment.php'; require_once __DIR__.'/../app/Lib/QrCode/QrCode.php';
  $svg=KrivArt\QrCode\QrCode::encodeText($url,new KrivArt\QrCode\Ecl(KrivArt\QrCode\Ecl::MEDIUM))->toSvgString(4);
  $pdo->prepare('INSERT INTO simulated_payment_intents(request_id,resident_id,payment_reference,payment_token,amount,qr_svg) VALUES(?,?,?,?,?,?)')->execute([$req,$rid,$reference,$token,'50.00',$svg]);
  $body=file_get_contents($url); if($body===false || !str_contains($body,$reference) || !str_contains($body,'HTTP Resident') || !str_contains($body,'SIMULATED / TEST ONLY')) throw new RuntimeException('QR URL did not render the corresponding test payment page.');
  echo "PASS QR URL opens correct payment page with reference, resident and test-only label.\n";
} finally { if(is_resource($server)){proc_terminate($server);proc_close($server);} $root->exec('DROP DATABASE IF EXISTS '.$db); }

