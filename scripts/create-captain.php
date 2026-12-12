<?php
// CLI only. Read a JSON object from stdin; never accept a password in command arguments.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
try {
    $input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($input)) throw new InvalidArgumentException('Expected JSON input.');
    Database::transaction(function() use($input): void {
        $rows=Database::fetchAll('SELECT admin_id FROM admin_users FOR UPDATE');
        if($rows) throw new InvalidArgumentException('Staff already exist. Sign in as the existing Captain to manage staff accounts.');
        $password=required_text($input,'password',72);
        if(strlen($password)<12 || strlen($password)>72) throw new InvalidArgumentException('Password must be between 12 and 72 bytes.');
        $id=Database::insert("INSERT INTO admin_users(fullname,username,password,role) VALUES(?,?,?,'captain')",[required_text($input,'fullname',100),required_text($input,'username',50),password_hash($password,PASSWORD_DEFAULT)]);
        audit_event(['admin_id'=>$id,'role'=>'captain'],'initial_captain_created','staff',$id);
    });
    echo "Captain account created. Sign in at admin/login.php.\n";
} catch(Throwable $e) { fwrite(STDERR,($e instanceof InvalidArgumentException?$e->getMessage():'Unable to create initial account. Check the schema and database connection.')."\n"); exit(1); }
