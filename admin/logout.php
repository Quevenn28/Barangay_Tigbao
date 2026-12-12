<?php
require_once __DIR__ . '/../app/bootstrap.php';
if ($actor = auth_admin()) audit_event($actor, 'staff_logout', 'staff', (int)$actor['admin_id']);
logout();
header('Location: login.php');
exit;
