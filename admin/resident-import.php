<?php
require_once __DIR__.'/../app/bootstrap.php';
$admin=require_admin_auth(); $title='Bulk import residents'; $error='';
if(isset($_SESSION['resident_import']) && ($_SESSION['resident_import']['expires']<time() || $_SESSION['resident_import']['actor']!==$admin['admin_id'])) unset($_SESSION['resident_import']);
if(isset($_GET['download'])) {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="resident-'.($_GET['download']==='errors'?'errors':'template').'.csv"'); header('Cache-Control: no-store');
    $out=fopen('php://output','wb'); fwrite($out,"\xEF\xBB\xBF");
    if($_GET['download']==='errors') {
        fputcsv($out,['line','resident_id','status','error']);
        foreach($_SESSION['resident_import']['rows']??[] as $r) if($r['status']!=='valid') fputcsv($out,array_map('csv_safe',[(string)$r['line'],$r['row']['resident_id']??'',$r['status'],$r['error']]));
    } else fputcsv($out,masterlist_columns());
    fclose($out); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST') {
 try {
    if(!verify_csrf()) throw new InvalidArgumentException('Invalid CSRF token.');
    if(($_POST['action']??'')==='preview') {
        unset($_SESSION['resident_import']); $f=$_FILES['csv']??[];
        if(($f['error']??1)!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']??'') || ($f['size']??0)>2*1024*1024 || strtolower(pathinfo($f['name']??'',PATHINFO_EXTENSION))!=='csv') throw new InvalidArgumentException('Upload a CSV file up to 2 MB.');
        $rows=preview_resident_csv($f['tmp_name']);
        if(!$rows) throw new InvalidArgumentException('CSV has no resident records.');
        $_SESSION['resident_import']=['rows'=>$rows,'expires'=>time()+1800,'actor'=>$admin['admin_id']];
    } elseif(($_POST['action']??'')==='confirm') {
        $preview=$_SESSION['resident_import']??null;
        if(!$preview) throw new InvalidArgumentException('Preview expired. Upload the CSV again.');
        $imported=confirm_resident_import($preview['rows'],$admin,($_POST['authoritative']??'')==='1');
        $_SESSION['resident_import_result']=['imported'=>$imported,'skipped'=>count($preview['rows'])-$imported];
        unset($_SESSION['resident_import']); header('Location: resident-import.php?saved=1'); exit;
    } else throw new InvalidArgumentException('Invalid action.');
 } catch(Throwable $e) { $error=$e instanceof InvalidArgumentException?$e->getMessage():'Unable to complete import; no records were imported.'; }
}
$rows=$_SESSION['resident_import']['rows']??[];
$history=Database::paginate('SELECT i.*,a.fullname FROM resident_imports i JOIN admin_users a ON a.admin_id=i.admin_id ORDER BY i.import_id DESC',[],max(1,(int)($_GET['page']??1)));
require __DIR__.'/../views/partials/governance-header.php'; ?>
<?php if (isset($_SESSION['resident_import_result'])): $result=$_SESSION['resident_import_result']; unset($_SESSION['resident_import_result']); ?>
<div class="alert alert-info" role="status"><?= (int)$result['imported'] ?> residents imported; <?= (int)$result['skipped'] ?> rows skipped. They now appear in the resident list and dashboard totals. <a href="residents.php">View residents</a> or <a href="masterlist.php">review verification in the masterlist</a>.</div>
<?php endif; ?>
<p><a class="btn btn-outline-secondary" href="<?= asset_url('assets/samples/demo-residents.csv') ?>" download="demo-residents.csv">Download 10 fictional demo residents</a> <a class="btn btn-outline-primary" href="residents.php">View residents</a></p>
<section class="workflow-card"><p>UTF-8 CSV, YYYY-MM-DD dates, up to 1,000 rows / 2 MB. Phone and email are optional. Existing records are never overwritten; no online accounts are created.</p><a class="btn btn-outline-primary mb-3" href="?download=template">Download CSV template</a><form method="post" enctype="multipart/form-data" class="workflow-form"><?= csrf_field() ?><input type="hidden" name="action" value="preview"><label>Resident CSV<input type="file" class="form-control" name="csv" accept=".csv" required></label><button class="btn btn-primary">Validate and preview</button></form></section>
<?php if($rows): $counts=array_count_values(array_column($rows,'status')); ?><section class="workflow-card"><h2 class="h5">Preview: <?= count($rows) ?> rows</h2><p>Valid <?= $counts['valid']??0 ?> · Invalid <?= $counts['invalid']??0 ?> · Possible duplicates <?= $counts['duplicate']??0 ?></p><a href="?download=errors" class="btn btn-outline-secondary">Download error report</a><div class="table-responsive"><table class="table"><thead><tr><th>Line</th><th>ID</th><th>Name</th><th>Status</th><th>Error</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['line'] ?></td><td><?= h($r['row']['resident_id']??'') ?></td><td><?= h($r['row']['full_name']??'') ?></td><td><?= h($r['status']) ?></td><td><?= h($r['error']) ?></td></tr><?php endforeach; ?></tbody></table></div><form method="post" data-confirm="Import valid records and skip invalid/duplicate records?">
<?= csrf_field() ?><input type="hidden" name="action" value="confirm"><label class="d-block mb-3"><input type="checkbox" name="authoritative" value="1"> I confirm this CSV is an authoritative, validated barangay masterlist. Mark imported records verified.</label><p>Without this confirmation, entries remain pending verification.</p><button class="btn btn-primary">Confirm import</button></form></section><?php endif; ?>
<h2 class="h5">Import history</h2><div class="workflow-card table-responsive"><table class="table"><thead><tr><th>Date / Captain</th><th>Total</th><th>Valid</th><th>Invalid</th><th>Duplicate</th><th>Imported</th><th>Skipped</th><th>Validated source</th></tr></thead><tbody><?php foreach($history['data'] as $i): ?><tr><td><?= h($i['created_at'].' / '.$i['fullname']) ?></td><?php foreach(['total_rows','valid_rows','invalid_rows','duplicate_rows','imported_rows'] as $k): ?><td><?= (int)$i[$k] ?></td><?php endforeach; ?><td><?= $i['total_rows']-$i['imported_rows'] ?></td><td><?= $i['authoritative']?'Yes':'No' ?></td></tr><?php endforeach; ?></tbody></table><?php for($p=1;$p<=$history['last_page'];$p++): ?><a class="btn btn-sm" href="?page=<?= $p ?>"><?= $p ?></a><?php endfor; ?></div>
<?php require __DIR__.'/../views/partials/governance-footer.php'; ?>
