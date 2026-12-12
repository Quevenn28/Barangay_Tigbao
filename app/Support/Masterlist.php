<?php
declare(strict_types=1);

function masterlist_columns(): array { return ['resident_id','first_name','middle_name','last_name','suffix','date_of_birth','sex','purok','address','contact_number','email','residency_status']; }
function validate_master_row(array $row): array
{
    foreach (masterlist_columns() as $key) {
        if (!isset($row[$key]) || !is_string($row[$key]) || !mb_check_encoding($row[$key],'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$row[$key])) throw new InvalidArgumentException('Invalid UTF-8 text.');
        $row[$key]=trim($row[$key]);
    }
    foreach (['resident_id'=>40,'first_name'=>100,'last_name'=>100,'purok'=>50,'address'=>500] as $key=>$limit) required_text($row,$key,$limit);
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/D',$row['resident_id'])) throw new InvalidArgumentException('Resident ID must contain letters, digits, underscore or hyphen.');
    foreach (['middle_name'=>100,'suffix'=>20,'contact_number'=>20,'email'=>150,'sex'=>30] as $key=>$limit) if(mb_strlen($row[$key])>$limit) throw new InvalidArgumentException('Field too long: '.$key);
    $birth=DateTimeImmutable::createFromFormat('!Y-m-d',$row['date_of_birth']);
    if (!$birth || $birth->format('Y-m-d')!==$row['date_of_birth'] || $birth>new DateTimeImmutable('today') || $birth<(new DateTimeImmutable('today'))->modify('-130 years')) throw new InvalidArgumentException('Invalid date of birth; use YYYY-MM-DD.');
    if ($row['email']!=='' && !validate_email($row['email'])) throw new InvalidArgumentException('Invalid email.');
    if ($row['contact_number']!=='' && !validate_phone($row['contact_number'])) throw new InvalidArgumentException('Invalid contact number.');
    if (!in_array($row['residency_status'],['active','inactive','relocated','deceased'],true)) throw new InvalidArgumentException('Invalid residency status.');
    if (!in_array($row['sex'],['','Male','Female','Prefer not to say'],true)) throw new InvalidArgumentException('Invalid sex value.');
    $row['full_name']=implode(' ',array_filter([$row['first_name'],$row['middle_name'],$row['last_name'],$row['suffix']],static fn($v)=>$v!==''));
    if (mb_strlen($row['full_name'])>200) throw new InvalidArgumentException('Full name too long.');
    return $row;
}
function master_duplicate(array $row): bool
{
    // Conservative matching also catches migrated records with unknown birth dates.
    return Database::fetchOne('SELECT id FROM resident_masterlist WHERE resident_code=? OR (full_name=? AND (date_of_birth=? OR date_of_birth IS NULL)) LIMIT 1',[$row['resident_id'],$row['full_name'],$row['date_of_birth']])!==null;
}
function preview_resident_csv(string $path): array
{
    $fh=fopen($path,'rb');
    if (!$fh) throw new InvalidArgumentException('Cannot read CSV.');
    try {
        // Remove a UTF-8 BOM before parsing so quoted first headers are recognized.
        $prefix=fread($fh,3);
        if ($prefix!=="\xEF\xBB\xBF") rewind($fh);
        $header=fgetcsv($fh,0,',','"','');
        if (!$header) throw new InvalidArgumentException('Empty CSV.');
        if ($header!==masterlist_columns()) throw new InvalidArgumentException('Use the provided CSV template and column order.');
        $preview=[]; $seenIds=[]; $seenPeople=[];
        while (($values=fgetcsv($fh,0,',','"',''))!==false) {
            if (count($preview)>=1000) throw new InvalidArgumentException('Maximum 1,000 records per import.');
            $entry=['line'=>count($preview)+2,'row'=>[],'status'=>'valid','error'=>''];
            try {
                if (count($values)!==count($header)) throw new InvalidArgumentException('Wrong number of columns.');
                $entry['row']=array_combine($header,array_map(static fn($v)=>(string)$v,$values));
                $row=validate_master_row($entry['row']); $entry['row']=$row;
                $identity=mb_strtolower($row['full_name']).'|'.$row['date_of_birth'];
                $code=mb_strtolower($row['resident_id']);
                if (isset($seenIds[$code]) || isset($seenPeople[$identity]) || master_duplicate($row)) { $entry['status']='duplicate'; $entry['error']='Duplicate ID or possible existing identity; review manually.'; }
                $seenIds[$code]=true; $seenPeople[$identity]=true;
            } catch (InvalidArgumentException $e) { $entry['status']='invalid'; $entry['error']=$e->getMessage(); }
            $preview[]=$entry;
        }
        return $preview;
    } finally { fclose($fh); }
}
function insert_master(array $row, array $staff, bool $verified, string $source='CSV import'): int
{
    return Database::insert('INSERT INTO resident_masterlist(resident_code,first_name,middle_name,last_name,suffix,full_name,date_of_birth,sex,purok,address,contact_number,email,residency_status,verification_status,source,verified_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[
        $row['resident_id'],$row['first_name'],$row['middle_name'],$row['last_name'],$row['suffix'],$row['full_name'],$row['date_of_birth'],$row['sex']?:null,$row['purok'],$row['address'],$row['contact_number']?:null,$row['email']?:null,$row['residency_status'],$verified?'verified':'pending',$source,$verified?$staff['admin_id']:null,
    ]);
}
function confirm_resident_import(array $preview, array $staff, bool $authoritative): int
{
    assert_role($staff,['captain']);
    return Database::transaction(function () use ($preview,$staff,$authoritative): int {
        // Serialize imports and staff-assisted resident creation across Captain accounts.
        Database::fetchAll("SELECT admin_id FROM admin_users WHERE role IN ('captain','admin','super_admin') ORDER BY admin_id FOR UPDATE");
        $counts=['valid'=>0,'invalid'=>0,'duplicate'=>0]; $imported=0;
        foreach ($preview as $entry) {
            $counts[$entry['status']]++;
            if ($entry['status']!=='valid') continue;
            $row=validate_master_row($entry['row']);
            if (master_duplicate($row)) throw new InvalidArgumentException('The masterlist changed. Upload again to review current duplicates. Nothing was imported.');
            insert_master($row,$staff,$authoritative); $imported++;
        }
        $id=Database::insert('INSERT INTO resident_imports(admin_id,total_rows,valid_rows,invalid_rows,duplicate_rows,imported_rows,authoritative) VALUES(?,?,?,?,?,?,?)',[$staff['admin_id'],count($preview),$counts['valid'],$counts['invalid'],$counts['duplicate'],$imported,(int)$authoritative]);
        audit_event($staff,'resident_csv_import','resident_import',$id,[],['imported'=>$imported,'skipped'=>count($preview)-$imported,'authoritative'=>$authoritative]);
        return $imported;
    });
}
function csv_safe(string $value): string { return preg_match('/^[\s]*[=+@-]/u',$value)?"'".$value:$value; }
function save_master_details(array $staff, array $input): void
{
    assert_role($staff,['captain']);
    $row=validate_master_row($input); $id=(int)($input['id']??0);
    $reason=required_text($input,'reason');
    Database::transaction(function() use($staff,$row,$id,$reason,$input): void {
        Database::fetchAll("SELECT admin_id FROM admin_users WHERE role IN ('captain','admin','super_admin') ORDER BY admin_id FOR UPDATE");
        if(!$id) {
            if(master_duplicate($row)) throw new InvalidArgumentException('Possible duplicate resident. Review the existing masterlist.');
            $id=insert_master($row,$staff,($input['authoritative']??'')==='1','Captain entry');
            audit_event($staff,'resident_created','masterlist',$id,[],['resident_code'=>$row['resident_id'],'source'=>'Captain entry'],$reason);
            return;
        }
        $old=Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=? FOR UPDATE',[$id]);
        if(!$old) throw new InvalidArgumentException('Resident not found.');
        if($row['resident_id']!==$old['resident_code']) throw new InvalidArgumentException('The stable resident ID cannot be changed.');
        if(Database::fetchOne('SELECT id FROM resident_masterlist WHERE id<>? AND full_name=? AND (date_of_birth=? OR date_of_birth IS NULL) LIMIT 1',[$id,$row['full_name'],$row['date_of_birth']])) throw new InvalidArgumentException('Possible duplicate identity. Review before editing.');
        Database::query('UPDATE resident_masterlist SET first_name=?,middle_name=?,last_name=?,suffix=?,full_name=?,date_of_birth=?,sex=?,purok=?,address=?,contact_number=?,email=? WHERE id=?',[
            $row['first_name'],$row['middle_name'],$row['last_name'],$row['suffix'],$row['full_name'],$row['date_of_birth'],$row['sex']?:null,$row['purok'],$row['address'],$row['contact_number']?:null,$row['email']?:null,$id,
        ]);
        $changes=[]; $previous=[];
        foreach(['full_name','date_of_birth','sex','purok','address','contact_number','email'] as $key) if(($old[$key]??'')!==$row[$key]) { $previous[$key]=$old[$key]; $changes[$key]=$row[$key]; }
        audit_event($staff,'resident_details_corrected','masterlist',$id,$previous,$changes,$reason);
    });
}
function link_approved_master(int $accountId, array $details, array $staff, ?string $code): void
{
    $account=Database::fetchOne('SELECT * FROM residents WHERE id=? FOR UPDATE',[$accountId]);
    $existing=Database::fetchOne('SELECT * FROM resident_masterlist WHERE account_id=? FOR UPDATE',[$accountId]);
    if ($existing) {
        Database::query("UPDATE resident_masterlist SET verification_status='verified',residency_status='active',verified_by=? WHERE id=?",[$staff['admin_id'],$existing['id']]); return;
    }
    Database::fetchAll("SELECT admin_id FROM admin_users WHERE role IN ('captain','admin','super_admin') ORDER BY admin_id FOR UPDATE");
    if ($code) {
        $master=Database::fetchOne('SELECT * FROM resident_masterlist WHERE resident_code=? FOR UPDATE',[$code]);
        if (!$master || $master['account_id']!==null || $master['residency_status']!=='active') throw new InvalidArgumentException('Masterlist ID is unavailable or already linked.');
        if (mb_strtolower($master['full_name'])!==mb_strtolower($account['full_name']) || ($master['date_of_birth'] && $master['date_of_birth']!==($details['birthdate'] ?? null))) throw new InvalidArgumentException('Identity does not match the selected record. Correct the application/masterlist before linking.');
        Database::query("UPDATE resident_masterlist SET account_id=?,verification_status='verified',verified_by=? WHERE id=?",[$accountId,$staff['admin_id'],$master['id']]);
    } else {
        if (Database::fetchOne('SELECT id FROM resident_masterlist WHERE full_name=? LIMIT 1',[$account['full_name']])) throw new InvalidArgumentException('Possible existing resident found. Review their ID and enter the matching masterlist ID.');
        $row=validate_master_row(['resident_id'=>'BC-'.str_pad((string)$accountId,8,'0',STR_PAD_LEFT),'first_name'=>$details['first_name'],'middle_name'=>$details['middle_name']??'','last_name'=>$details['last_name'],'suffix'=>'','date_of_birth'=>$details['birthdate'],'sex'=>$details['gender'],'purok'=>$account['purok'],'address'=>$account['address'],'contact_number'=>$account['phone'],'email'=>$account['email'],'residency_status'=>'active']);
        $id=insert_master($row,$staff,true,'Approved registration');
        Database::query('UPDATE resident_masterlist SET account_id=? WHERE id=?',[$accountId,$id]);
    }
    audit_event($staff,'resident_account_linked','resident',$accountId,[],['masterlist_code'=>$code],'Identity evidence reviewed');
}
function save_staff(array $actor, array $input): void
{
    assert_role($actor,['captain']);
    Database::transaction(function () use ($actor,$input): void {
        $staffRows=Database::fetchAll('SELECT admin_id,role,is_active FROM admin_users ORDER BY admin_id FOR UPDATE');
        $id=(int)($input['staff_id']??0);
        $role=required_text($input,'role',30);
        if (!in_array($role,['captain','treasurer','secretary'],true)) throw new InvalidArgumentException('Invalid staff role.');
        $active=($input['active']??'')==='1'?1:0;
        if ($id) {
            $old=Database::fetchOne('SELECT admin_id,role,is_active FROM admin_users WHERE admin_id=?',[$id]);
            if (!$old) throw new InvalidArgumentException('Staff account not found.');
            $captains=array_filter($staffRows,static fn($r)=>staff_role($r)==='captain' && $r['is_active']);
            if ($old['is_active'] && staff_role($old)==='captain' && (!$active || $role!=='captain') && count($captains)<=1) throw new InvalidArgumentException('The last active Captain cannot be removed or demoted.');
            Database::query('UPDATE admin_users SET role=?,is_active=? WHERE admin_id=?',[$role,$active,$id]);
            if (($input['password'] ?? '') !== '') {
                $password=required_text($input,'password',72);
                if(strlen($password)<12 || strlen($password)>72) throw new InvalidArgumentException('Use a password between 12 and 72 bytes.');
                Database::query('UPDATE admin_users SET password=? WHERE admin_id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
                audit_event($actor,'staff_password_reset','staff',$id,[],[],required_text($input,'reason'));
            }
            audit_event($actor,'staff_updated','staff',$id,$old,['role'=>$role,'active'=>$active],required_text($input,'reason'));
        } else {
            $password=required_text($input,'password',72);
            if(strlen($password)<12 || strlen($password)>72) throw new InvalidArgumentException('Use a password between 12 and 72 bytes.');
            $id=Database::insert('INSERT INTO admin_users(fullname,username,password,role,is_active) VALUES(?,?,?,?,?)',[required_text($input,'fullname',100),required_text($input,'username',50),password_hash($password,PASSWORD_DEFAULT),$role,$active]);
            audit_event($actor,'staff_created','staff',$id,[],['role'=>$role,'active'=>$active]);
        }
    });
}
