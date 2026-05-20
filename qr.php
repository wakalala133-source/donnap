<?php
if (!isset($_GET['data']) || trim($_GET['data']) === '') {
    header('HTTP/1.1 400 Bad Request');
    echo 'Falta el dato QR.';
    exit;
}

$data = trim($_GET['data']);
$size = 220;
$url = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);

$image = @file_get_contents($url);
if ($image === false) {
    if (function_exists('curl_version')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $image = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($image === false || $httpCode !== 200) {
            header('HTTP/1.1 502 Bad Gateway');
            echo 'No se pudo generar el código QR.';
            exit;
        }
    } else {
        header('HTTP/1.1 502 Bad Gateway');
        echo 'No se pudo generar el código QR.';
        exit;
    }
}

header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
echo $image;
