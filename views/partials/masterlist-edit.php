<details class="mt-3"><summary>Correct resident details</summary>
<form method="post" class="workflow-form mt-3" data-confirm="Save this documented correction? Historical certificate snapshots remain unchanged.">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="details"><input type="hidden" name="residency_status" value="<?= h($r['residency_status']) ?>">
<?php foreach(masterlist_columns() as $key): if($key==='residency_status') continue; $value=$key==='resident_id'?$r['resident_code']:($r[$key]??''); ?>
<label><?= h(ucwords(str_replace('_',' ',$key))) ?>
<?php if($key==='sex'): ?><select name="sex" class="form-select"><?php foreach(['','Male','Female','Prefer not to say'] as $valueOption): ?><option value="<?= h($valueOption) ?>" <?= $value===$valueOption?'selected':'' ?>><?= h($valueOption?:'Not recorded') ?></option><?php endforeach; ?></select>
<?php else: ?><input class="form-control" name="<?= $key ?>" value="<?= h($value) ?>" type="<?= $key==='date_of_birth'?'date':($key==='email'?'email':'text') ?>" <?= $key==='resident_id'?'readonly':'' ?> <?= in_array($key,['first_name','last_name','date_of_birth','purok','address'],true)?'required':'' ?>><?php endif; ?></label>
<?php endforeach; ?><label>Correction reason / evidence<input class="form-control" name="reason" required maxlength="1000"></label><button class="btn btn-outline-primary">Save correction</button></form></details>
