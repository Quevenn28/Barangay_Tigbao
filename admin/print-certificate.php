<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
$id = (int)($_GET['id'] ?? 0);
$r = Database::fetchOne("SELECT cr.*, res.full_name, res.address, res.purok, res.phone FROM certificate_requests cr JOIN residents res ON cr.resident_id = res.id WHERE cr.request_id = ?", [$id]);
if (!$r) die('Request not found.');
if (!payment_cleared($r) || !in_array($r['status'], ['processing','approved','released'], true)) { http_response_code(403); exit('Certificate is not cleared for preparation.'); }
$beneficiary = Database::fetchOne('SELECT * FROM resident_masterlist WHERE id=?', [$r['beneficiary_id']]);
if (!eligible_master($beneficiary) || Database::count("SELECT COUNT(*) FROM payment_reversals v JOIN payment_transactions p ON p.transaction_id=v.transaction_id WHERE p.request_id=? AND v.status='pending'", [$id])) { http_response_code(403); exit('Certificate is not cleared for printing.'); }
$snapshot = json_decode($r['beneficiary_snapshot'] ?? '', true);
if (!$snapshot || !isset($snapshot['full_name'],$snapshot['address'])) { http_response_code(403); exit('Beneficiary details require review.'); }
$r = array_replace($r, array_intersect_key($snapshot, array_flip(['full_name','address','purok'])));
$issuedDate = strtotime($r['ready_at'] ?? $r['prepared_at'] ?? $r['request_date']);
audit_event($admin, 'certificate_printed', 'certificate', $id, [], ['certificate_number'=>$r['certificate_number']], '', $id);

$councilCaptain = council_members()['captain']['name'] ?? 'Celestina C. Rubio';
$barangay = get_setting('barangay_name', 'Barangay Tigbao');
$captain = $councilCaptain;
$municipality = get_setting('municipality', 'Libagon');
$province = get_setting('province', 'Southern Leyte');
$region = get_setting('region', 'Eastern Visayas');

$cert_titles = [
    'barangay_clearance' => 'BARANGAY CLEARANCE',
    'certificate_of_residency' => 'CERTIFICATE OF RESIDENCY',
    'indigency_certificate' => 'CERTIFICATE OF INDIGENCY',
    'business_clearance' => 'BUSINESS CLEARANCE',
    'good_moral_certificate' => 'CERTIFICATE OF GOOD MORAL CHARACTER',
];
$cert_title = $cert_titles[$r['certificate_type']] ?? 'BARANGAY CERTIFICATE';

$originalPrintValues = [$r, $barangay, $municipality, $province, $region];
foreach (['full_name','address','purpose'] as $key) $r[$key] = h($r[$key]);
$barangay = h($barangay); $municipality = h($municipality); $province = h($province); $region = h($region);
$cert_body = [
    'barangay_clearance' => "This is to certify that <strong>{$r['full_name']}</strong>, {$r['address']}, {$barangay}, Municipality of {$municipality}, Province of {$province}, {$region}, is a bona fide resident of this barangay and has no derogatory records on file as of this writing.<br><br>This certification is issued upon the request of the above-named person for the purpose of <em>{$r['purpose']}</em> and to whatever legal purpose it may serve.",
    'certificate_of_residency' => "This is to certify that <strong>{$r['full_name']}</strong> is a bona fide resident of {$r['address']}, {$barangay}, Municipality of {$municipality}, Province of {$province}, {$region}. He/She has been residing in this barangay for an undetermined period of time and is known to be of good moral character in the community.<br><br>This certification is issued upon request for <em>{$r['purpose']}</em>.",
    'indigency_certificate' => "This is to certify that <strong>{$r['full_name']}</strong>, a bona fide resident of {$r['address']}, {$barangay}, Municipality of {$municipality}, Province of {$province}, {$region}, belongs to an indigent family whose income is below the poverty line and is not capable of paying for the services needed.<br><br>This certification is issued for <em>{$r['purpose']}</em>.",
    'business_clearance' => "This is to certify that <strong>{$r['full_name']}</strong>, residing at {$r['address']}, {$barangay}, Municipality of {$municipality}, Province of {$province}, {$region}, has applied for and is hereby granted a Business Clearance to operate within the jurisdiction of this barangay, subject to existing rules and regulations.<br><br>Purpose: <em>{$r['purpose']}</em>.",
    'good_moral_certificate' => "This is to certify that <strong>{$r['full_name']}</strong>, a bona fide resident of {$r['address']}, {$barangay}, Municipality of {$municipality}, Province of {$province}, {$region}, is personally known to us to be of good moral character and has no pending criminal case or derogatory record in our barangay.<br><br>This certification is issued for <em>{$r['purpose']}</em>.",
];
$body = $cert_body[$r['certificate_type']] ?? "This is to certify that the above-named person requested a barangay certificate for {$r['purpose']}.";
[$r, $barangay, $municipality, $province, $region] = $originalPrintValues;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= h($cert_title) ?> – <?= h($r['full_name']) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Times+New+Roman:ital,wght@0,400;0,700;1,400&display=swap');
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'Times New Roman', Times, serif; background:#f0f0f0; display:flex; justify-content:center; padding:20px; }
.page { width:215.9mm; min-height:279.4mm; background:white; padding:20mm 25mm; position:relative; box-shadow:0 4px 32px rgba(0,0,0,0.2); }
.border-outer { border:4px double #1f8a37; padding:8mm; min-height:calc(279.4mm - 40mm); display:flex; flex-direction:column; }
.border-inner { border:1px solid #1f8a37; padding:6mm; flex:1; display:flex; flex-direction:column; }
.header { text-align:center; margin-bottom:8mm; }
.republic { font-size:11pt; letter-spacing:2px; color:#333; }
.province-line { font-size:10pt; color:#555; margin:2px 0; }
.barangay-name { font-size:20pt; font-weight:700; color:#1f8a37; margin:4mm 0 1mm; letter-spacing:1px; text-transform:uppercase; }
.office-line { font-size:10pt; color:#555; border-top:1px solid #ccc; border-bottom:1px solid #ccc; padding:2px 0; margin:2mm 0; }
.cert-number { text-align:right; font-size:9pt; color:#777; margin-bottom:4mm; }
.cert-title { font-size:18pt; font-weight:700; text-align:center; margin:6mm 0; letter-spacing:2px; text-decoration:underline; color:#0f172a; }
.body-text { font-size:12pt; line-height:2; text-align:justify; text-indent:40px; margin:4mm 0; color:#1a1a1a; }
.date-line { font-size:11pt; margin:8mm 0 6mm; color:#333; }
.signature-section { display:flex; justify-content:space-between; margin-top:auto; padding-top:8mm; }
.sig-block { text-align:center; }
.sig-line { width:55mm; border-bottom:1.5px solid #0f172a; margin:0 auto 2px; height:30px; }
.sig-name { font-size:12pt; font-weight:700; }
.sig-title { font-size:10pt; color:#555; }
.not-valid { border-top:1px solid #e2e8f0; margin-top:auto; padding-top:4mm; font-size:9pt; color:#777; text-align:center; }
.cert-logo { width:22mm; height:22mm; object-fit:cover; border-radius:50%; margin-bottom:3mm; }
.tracking-box { background:#f6faf4; border:1px solid #1f8a37; border-radius:6px; padding:3mm 5mm; margin:4mm 0; display:inline-block; }
.tracking-box code { font-size:11pt; font-weight:700; color:#1f8a37; }
@media print {
  body { background:white; padding:0; }
  .page { box-shadow:none; }
  .no-print { display:none; }
}
</style>
</head>
<body>
<div class="no-print" style="margin-bottom:16px;display:flex;gap:8px">
  <button onclick="window.print()" style="background:#1f8a37;color:white;border:none;padding:10px 24px;border-radius:8px;font-weight:700;cursor:pointer"><i>⬛</i> Print Certificate</button>
  <button onclick="window.close()" style="background:#f1f5f9;border:1px solid #e2e8f0;padding:10px 24px;border-radius:8px;cursor:pointer">Close</button>
</div>

<div class="page">
  <div class="border-outer">
    <div class="border-inner">
      <div class="header">
        <img src="<?= barangay_logo_url() ?>" alt="Barangay Tigbao logo" class="cert-logo">
        <div class="republic">Republic of the Philippines</div>
        <div class="province-line">Municipality of <?= h($municipality) ?> · Province of <?= h($province) ?> · <?= h($region) ?></div>
        <div class="barangay-name"><?= h($barangay) ?></div>
        <div class="office-line">Office of the Barangay Captain</div>
      </div>

      <div class="cert-number">
        Certificate No.: <?= h($r['certificate_number']) ?><br>
        <div class="tracking-box">Ref No.: <code><?= h($r['tracking_number']) ?></code></div>
      </div>

      <div class="cert-title"><?= h($cert_title) ?></div>

      <p class="body-text">TO WHOM IT MAY CONCERN:</p>

      <p class="body-text"><?= $body ?></p>

      <p class="body-text">Given this <strong><?= date('jS', $issuedDate) ?></strong> day of <strong><?= date('F Y', $issuedDate) ?></strong> at <?= h($barangay) ?>, Municipality of <?= h($municipality) ?>, Province of <?= h($province) ?>, <?= h($region) ?>.</p>

      <div class="signature-section">
        <div class="sig-block">
          <div class="sig-line"></div>
          <div class="sig-name"><?= h($r['full_name']) ?></div>
          <div class="sig-title">Applicant's Signature Over Printed Name</div>
        </div>
        <div class="sig-block">
          <div class="sig-line"></div>
          <div class="sig-name"><?= h($captain) ?></div>
          <div class="sig-title">Punong Barangay</div>
        </div>
      </div>

      <div class="not-valid" style="margin-top:16px">
        Not valid without the official seal of <?= h($barangay) ?> ·
        Date prepared / approved: <?= format_date(date('Y-m-d', $issuedDate)) ?> ·
        Status: <?= h(strtoupper($r['status'])) ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
