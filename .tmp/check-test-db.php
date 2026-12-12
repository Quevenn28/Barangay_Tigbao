<?php
try { new PDO('mysql:host=127.0.0.1;port=3307;dbname=mysql','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); echo "TEST_DB_PORT_3307_OK\n"; } catch(Throwable $e) { echo "TEST_DB_PORT_3307_UNAVAILABLE: ".$e->getMessage()."\n"; }
