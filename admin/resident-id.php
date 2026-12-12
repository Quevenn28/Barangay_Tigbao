<?php
require_once __DIR__ . '/../app/bootstrap.php';
$admin = require_admin_auth();
if (staff_role($admin) !== 'captain') { http_response_code(403); exit('Administrator access required.'); }
$application = Database::fetchOne('SELECT valid_id FROM resident_applications WHERE resident_id = ?', [(int) ($_GET['id'] ?? 0)]);
if (!$application) { http_response_code(404); exit('Document not found.'); }
$path = UPLOAD_PATH . 'resident-ids' . DIRECTORY_SEPARATOR . basename($application['valid_id']);
if (!is_file($path)) { http_response_code(404); exit('Document not found.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ALLOWED_DOC_TYPES, true)) { http_response_code(415); exit('Unsupported document.'); }
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="valid-id.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: sandbox');
readfile($path);
