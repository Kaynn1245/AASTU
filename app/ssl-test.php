<?php
echo "curl.cainfo = " . ini_get('curl.cainfo') . "\n";
echo "file size   = " . (file_exists('C:\\wamp64\\cacert.pem') ? filesize('C:\\wamp64\\cacert.pem') : 'MISSING') . " bytes\n\n";

foreach (['https://curl.se', 'https://checkout-sandbox.payway.com.kh'] as $url) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_NOBODY => true]);
    curl_exec($c);
    echo $url . ' => ' . (curl_errno($c) ? 'ERROR ' . curl_errno($c) . ': ' . curl_error($c) : 'OK (HTTP ' . curl_getinfo($c, CURLINFO_HTTP_CODE) . ')') . "\n";
}