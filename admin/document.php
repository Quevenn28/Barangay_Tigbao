<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_admin_auth();
$id=(int)($_GET['request_id']??0);
$r=Database::fetchOne('SELECT * FROM certificate_requests WHERE request_id=?',[$id]);
if(!$r || !$r['supporting_docs'] || staff_role($admin)==='treasurer') { http_response_code(403); exit('Document access denied.'); }
$name=basename($r['supporting_docs']);
$path=UPLOAD_PATH.'certificates'.DIRECTORY_SEPARATOR.$name;
if(!is_file($path)) { http_response_code(404); exit('Document not found.'); }
header('Content-Type: '.((new finfo(FILEINFO_MIME_TYPE))->file($path)));
header('Content-Disposition: attachment; filename="'.str_replace('"','',$name).'"');
header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
readfile($path);
