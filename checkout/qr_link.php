<?php
include("phpqrcode/qrlib.php");

$mobile_url = "https://kemit.store/";
$filename = 'my_qr_code.png'; // اسم الملف اللي هيتحفظ

// توليد الصورة داخل ملف PNG
QRcode::png($mobile_url, $filename, QR_ECLEVEL_L, 10, 2);

// بعد الحفظ، تعرض للمستخدم أو تعمل redirect أو أي حاجة تانية
echo "QR Code saved as: <a href='$filename' download>Download QR</a><br>";
echo "<img src='$filename' alt='QR Code'>";
?>
