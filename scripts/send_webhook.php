<?php
// Usage: php scripts/send_webhook.php <order_id>
$orderId = $argv[1] ?? null;
$baseUrl = $argv[2] ?? null; // optional override base URL (e.g. http://127.0.0.1:8000)
if (!$orderId) {
    echo "Usage: php scripts/send_webhook.php <order_id>\n";
    exit(1);
}
$env = file_get_contents(__DIR__ . '/../.env');
$lines = explode("\n", $env);
$config = [];
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) continue;
    if (!strpos($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $k = trim($k);
    $v = trim($v);
    $v = trim($v, "\"'");
    $config[$k] = $v;
}
$appUrl = $config['APP_URL'] ?? 'http://localhost';
$webhookUrl = rtrim($baseUrl ?? $appUrl, '/') . '/webhook/payment';
$webhookSecret = $config['PAYMENT_WEBHOOK_SECRET'] ?? '';

$payload = [
    'event' => 'payment.success',
    'data' => [
        'external_id' => (string)$orderId,
        'metadata' => ['order_id' => (int)$orderId],
    ],
];
$json = json_encode($payload);
$signature = hash_hmac('sha256', $json, $webhookSecret);

$ch = curl_init($webhookUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'X-Webhook-Signature: ' . $signature,
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
if ($res === false) {
    echo "Curl error: " . curl_error($ch) . "\n";
}
curl_close($ch);

echo "Sent webhook to {$webhookUrl}\n";
echo "Signature: {$signature}\n";
echo "HTTP status: {$info['http_code']}\n";
echo "Response: {$res}\n";
