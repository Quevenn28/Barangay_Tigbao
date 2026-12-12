<?php
require 'app/Lib/QrCode/Ecl.php'; require 'app/Lib/QrCode/Mode.php'; require 'app/Lib/QrCode/QrSegment.php'; require 'app/Lib/QrCode/QrCode.php';
use KrivArt\QrCode\Ecl; use KrivArt\QrCode\QrCode;
$qr=QrCode::encodeText('http://localhost/barangayconnect/simulated-payment.php?t='.bin2hex(random_bytes(32)),new Ecl(Ecl::MEDIUM));
echo $qr->size.' '.strlen($qr->toSvgString(4))."\n";
