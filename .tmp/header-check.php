<?php
$f=fopen('C:/Users/PC/Downloads/Barangay_Tigbao_30_Residents_IMPORT_READY.csv','rb');
var_export(fgetcsv($f,0,',','"',''));