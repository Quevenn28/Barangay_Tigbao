<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_admin_auth(); $title='Official resident masterlist'; $error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 try {
    if(!verify_csrf()) throw new InvalidArgumentException('Invalid CSRF token.');
    $id=(int)($_POST['id']??0);
    if(!$id || ($_POST['action']??'')==='details') {
        save_master_details($admin,$_POST);
    } else {
        Database::transaction(function() use($id,$admin): void {
            $r=Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=? FOR UPDATE',[$id]);
            if(!$r) throw new InvalidArgumentException('Resident record not found.');
            $status=required_text($_POST,'residency_status',20); $verification=required_text($_POST,'verification_status',20); $reason=required_text($_POST,'reason');
            if(!in_array($status,['active','inactive','relocated','deceased'],true) || !in_array($verification,['pending','verified'],true)) throw new InvalidArgumentException('Invalid status.');
            Database::query('UPDATE resident_masterlist SET residency_status=?,verification_status=?,verified_by=? WHERE id=?',[$status,$verification,$verification==='verified'?$admin['admin_id']:null,$id]);
            if($r['account_id']) Database::query('UPDATE residents SET is_verified=? WHERE id=?',[$verification==='verified'?1:0,$r['account_id']]);
            audit_event($admin,'resident_verification_changed','masterlist',$id,['residency_status'=>$r['residency_status'],'verification_status'=>$r['verification_status']],['residency_status'=>$status,'verification_status'=>$verification],$reason);
        });
    }
    header('Location: masterlist.php?saved=1'); exit;
 } catch(Throwable $e) { $error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to save resident record.'; }
}
$q=sanitize($_GET['q']??'');
$paged=Database::paginate('SELECT * FROM resident_masterlist WHERE resident_code LIKE ? OR full_name LIKE ? ORDER BY full_name',['%'.$q.'%','%'.$q.'%'],max(1,(int)($_GET['page']??1)));
require __DIR__.'/../views/partials/governance-header.php'; ?>
<div class="workflow-card"><form class="workflow-form"><label>Search resident ID or name<input name="q" value="<?= h($q) ?>" class="form-control"></label><button class="btn btn-primary">Search</button><a class="btn btn-outline-primary" href="resident-import.php">Bulk import CSV</a></form></div>
<details class="workflow-card"><summary>Add resident without an online account</summary><form method="post" class="workflow-form mt-3"><?= csrf_field() ?>
<?php foreach(masterlist_columns() as $key): ?><label><?= h(ucwords(str_replace('_',' ',$key))) ?><?php if($key==='residency_status'): ?><select class="form-select" name="<?= $key ?>"><?php foreach(['active','inactive','relocated','deceased'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select><?php elseif($key==='sex'): ?><select class="form-select" name="sex"><option value="">Not recorded</option><option>Male</option><option>Female</option><option>Prefer not to say</option></select><?php else: ?><input class="form-control" name="<?= $key ?>" type="<?= $key==='date_of_birth'?'date':($key==='email'?'email':'text') ?>" <?= in_array($key,['resident_id','first_name','last_name','date_of_birth','purok','address'],true)?'required':'' ?>><?php endif; ?></label><?php endforeach; ?>
<label>Evidence / reason<input class="form-control" name="reason" required maxlength="1000"></label><label><input type="checkbox" name="authoritative" value="1"> I verified this entry against authoritative barangay records</label><button class="btn btn-primary">Save resident</button></form></details>
<?php foreach($paged['data'] as $r): ?><section class="workflow-card"><h2 class="h6"><?= h($r['full_name']) ?> · <?= h($r['resident_code']) ?></h2><p><?= h($r['address']) ?> · <?= h($r['purok']) ?><br><?= $r['account_id']?'Linked online account #'.(int)$r['account_id']:'No online account' ?> · Source: <?= h($r['source']) ?></p>
<form method="post" class="workflow-form" data-confirm="Save this resident verification/status change?">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label>Residency<select name="residency_status" class="form-select"><?php foreach(['active','inactive','relocated','deceased'] as $s): ?><option <?= $s===$r['residency_status']?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></label><label>Verification<select name="verification_status" class="form-select"><?php foreach(['pending','verified'] as $s): ?><option <?= $s===$r['verification_status']?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></label><label>Review reason / evidence reference<input class="form-control" name="reason" required maxlength="1000"></label><button class="btn btn-outline-primary">Save status</button></form><?php require __DIR__.'/../views/partials/masterlist-edit.php'; ?></section><?php endforeach; ?>
<?php if(!$paged['data']): ?><p>No matching residents.</p><?php endif; ?><?php for($p=1;$p<=$paged['last_page'];$p++): ?><a class="btn btn-sm btn-outline-secondary" href="?<?= h(http_build_query(['q'=>$q,'page'=>$p])) ?>"><?= $p ?></a><?php endfor; ?>
<?php require __DIR__.'/../views/partials/governance-footer.php'; ?>
