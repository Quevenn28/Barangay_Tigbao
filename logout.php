<?php
require_once __DIR__ . '/app/bootstrap.php';
logout();
header('Location: index.php');
exit;
