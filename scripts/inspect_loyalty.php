<?php
// Simple DB inspection script for local dev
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

function printResult($res) {
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}

echo "== Top Loyalty Customers (points desc) ==\n";
$q = "SELECT c.customer_id,c.name,c.email,c.phone,l.points,l.discount_amount FROM customers c JOIN loyalty_programs l ON l.customer_id=c.customer_id ORDER BY l.points DESC LIMIT 10";
if ($res = $mysqli->query($q)) printResult($res); else echo "Query error: {$mysqli->error}\n";

echo "\n== Recent Orders ==\n";
$q2 = "SELECT order_id,customer_id,total_amount,loyalty_discount,status,created_at FROM orders ORDER BY created_at DESC LIMIT 20";
if ($res = $mysqli->query($q2)) printResult($res); else echo "Query error: {$mysqli->error}\n";

echo "\n== Orders with matching customer? ==\n";
$q3 = "SELECT o.order_id,o.customer_id, CASE WHEN c.customer_id IS NULL THEN 0 ELSE 1 END as has_customer FROM orders o LEFT JOIN customers c ON c.customer_id=o.customer_id ORDER BY o.created_at DESC LIMIT 20";
if ($res = $mysqli->query($q3)) printResult($res); else echo "Query error: {$mysqli->error}\n";

$mysqli->close();
