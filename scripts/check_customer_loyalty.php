<?php
// Usage: php scripts/check_customer_loyalty.php <customer_id>
$customerId = $argv[1] ?? null;
if (!$customerId) {
    echo "Usage: php scripts/check_customer_loyalty.php <customer_id>\n";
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
$host = $config['DB_HOST'] ?? '127.0.0.1';
$port = $config['DB_PORT'] ?? '3306';
$db   = $config['DB_DATABASE'] ?? '';
$user = $config['DB_USERNAME'] ?? 'root';
$pass = $config['DB_PASSWORD'] ?? '';
$mysqli = new mysqli($host, $user, $pass, $db, (int)$port);
if ($mysqli->connect_errno) {
    echo "DB connect error: " . $mysqli->connect_error . "\n";
    exit(1);
}
$stmt = $mysqli->prepare('SELECT c.customer_id,c.name,c.email,l.points,l.discount_amount FROM customers c LEFT JOIN loyalty_programs l ON l.customer_id=c.customer_id WHERE c.customer_id = ?');
$stmt->bind_param('i', $customerId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    echo json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}
$mysqli->close();
