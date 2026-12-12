<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_admin_auth(); $error=''; $title='Staff accounts';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if (!verify_csrf()) throw new InvalidArgumentException('Invalid CSRF token.');
        save_staff($admin,$_POST); header('Location: staff.php?saved=1'); exit;
    } catch(Throwable $e) { $error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to save account. Check that the username is unique.'; }
}
$staff=Database::fetchAll('SELECT admin_id,fullname,username,role,is_active,last_login FROM admin_users ORDER BY fullname');
require __DIR__.'/../views/partials/governance-header.php'; ?>
<section class="workflow-card"><h2 class="h5">Create staff account</h2><p>Create a separate username and password for each official. Treasurer accounts verify payment submissions and record collections; Secretary accounts review and process certificates. Share the initial password securely in person.</p>
<form method="post" class="workflow-form" data-confirm="Create this staff account with the selected permissions?">
<?= csrf_field() ?><label>Full name<input class="form-control" name="fullname" required maxlength="100"></label><label>Username<input class="form-control" name="username" required maxlength="50" autocomplete="off"></label><label>Initial password<input class="form-control" name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
<label>Role<select name="role" class="form-select"><option value="treasurer">Treasurer</option><option value="secretary">Secretary</option><option value="captain">Captain</option></select></label><input type="hidden" name="active" value="1"><button class="btn btn-primary">Create account</button></form></section>
<?php foreach($staff as $s): ?><section class="workflow-card"><h2 class="h6"><?= h($s['fullname']) ?> (<?= h($s['username']) ?>)</h2><p>Current role: <?= h(staff_role($s)) ?> · <?= $s['is_active']?'Active':'Inactive' ?></p>
<form method="post" class="workflow-form" data-confirm="Apply these account permissions?">
<?= csrf_field() ?><input type="hidden" name="staff_id" value="<?= (int)$s['admin_id'] ?>"><label>Role<select class="form-select" name="role"><?php foreach(['captain','treasurer','secretary'] as $role): ?><option <?= staff_role($s)===$role?'selected':'' ?> value="<?= $role ?>"><?= ucfirst($role) ?></option><?php endforeach; ?></select></label>
<label>Access<select class="form-select" name="active"><option value="1" <?= $s['is_active']?'selected':'' ?>>Active</option><option value="0" <?= !$s['is_active']?'selected':'' ?>>Inactive</option></select></label><label>New password (optional)<input type="password" class="form-control" name="password" minlength="12" maxlength="72" autocomplete="new-password"></label><label>Reason<input class="form-control" name="reason" required maxlength="1000"></label><button class="btn btn-outline-primary">Save permissions</button></form></section><?php endforeach; ?>
<?php require __DIR__.'/../views/partials/governance-footer.php'; ?>
