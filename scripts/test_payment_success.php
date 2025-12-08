<?php
// Test payment success flow
$orderId = $argv[1] ?? 34;
$baseUrl = $argv[2] ?? 'http://127.0.0.1:8000';

$successUrl = rtrim($baseUrl, '/') . '/payment/success?order_id=' . urlencode($orderId);
echo "Calling: {$successUrl}\n";

$ch = curl_init($successUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, tempnam(sys_get_temp_dir(), 'curl'));
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);

echo "HTTP Status: {$info['http_code']}\n";
if ($info['http_code'] >= 400) {
    echo "Response: " . substr($res, 0, 500) . "\n";
} else {
    echo "✓ Success triggered!\n";
}
