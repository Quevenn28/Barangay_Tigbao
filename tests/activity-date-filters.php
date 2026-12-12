<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/bootstrap.php';
if (!str_starts_with(DB_NAME,'barangayconnect_test_') || DB_PORT!==3307) throw new RuntimeException('Use isolated test database.');
$fixture=json_decode(file_get_contents(__DIR__.'/../.tmp/test-fixtures.json'),true);
$base=getenv('BC_TEST_BASE_URL') ?: 'http://127.0.0.1:8769';
$client=curl_init();
curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
function fetch_activity(string $path,?array $post=null): string {
    global $client,$base;
    curl_setopt_array($client,[CURLOPT_URL=>$base.'/'.$path,CURLOPT_POST=>$post!==null]);
    if ($post!==null) curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post));
    else curl_setopt($client,CURLOPT_HTTPGET,true);
    $body=curl_exec($client);
    if ($body===false) throw new RuntimeException(curl_error($client));
    return $body;
}
$login=fetch_activity('admin/login.php');
preg_match('/name="bc_csrf_token" value="([a-f0-9]+)"/',$login,$match);
fetch_activity('admin/login.php',['username'=>'migration-captain','password'=>$fixture['captain_password'],'bc_csrf_token'=>$match[1]]);
$key='DATEFILTER'.bin2hex(random_bytes(4));
foreach (['before'=>'2001-02-02 23:59:59','start'=>'2001-02-03 00:00:00','end'=>'2001-02-03 23:59:59','after'=>'2001-02-04 00:00:00'] as $label=>$time) {
    Database::query("INSERT INTO activity_logs(user_type,user_id,action,description,created_at) VALUES('admin',?,?,?,?)",[$fixture['captain'],$key.$label,$label,$time]);
    Database::query("INSERT INTO audit_events(actor_id,actor_role,action,record_type,reason,created_at) VALUES(?,'treasurer',?,'payment',?,?)",[$fixture['treasurer'],$key.$label,$label,$time]);
}
$checks=0;
function expect_activity(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); $checks++; }
$url='admin/logs.php?q='.$key.'&from=2001-02-03&to=2001-02-03';
$body=fetch_activity($url);
foreach (['start','end'] as $label) expect_activity(substr_count($body,$key.$label)===2,'Includes whole selected day in both tables');
foreach (['before','after'] as $label) expect_activity(!str_contains($body,$key.$label),'Excludes outside boundary');
expect_activity(str_contains(fetch_activity('admin/logs.php?from=2001-02-30'),'Enter valid From'),'Invalid date handled');
expect_activity(str_contains(fetch_activity('admin/logs.php?from=2001-03-01&to=2001-02-01'),'From date must'),'Reversed range handled');
$residentOnly=fetch_activity($url.'&type=resident');
expect_activity(!str_contains($residentOnly,$key.'start'),'Type filter applies to both sections');
for ($i=0;$i<31;$i++) Database::query("INSERT INTO audit_events(actor_id,actor_role,action,record_type,reason,created_at) VALUES(?,'secretary',?,'certificate','','2001-02-03 12:00:00')",[$fixture['secretary'],$key.'page']);
$body=fetch_activity($url);
expect_activity(str_contains($body,'audit_page=2') && str_contains($body,'from=2001-02-03&amp;to=2001-02-03'),'Audit pagination preserves date filters');
expect_activity(str_contains(fetch_activity($url.'&audit_page=2'),$key.'start'),'Older staff actions accessible on next page');
echo "PASS: $checks activity date filter checks.\n";
