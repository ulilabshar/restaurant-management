<?php

// Get the Laravel app instance
require __DIR__ . '/../bootstrap/app.php';
$app = require __DIR__ . '/../bootstrap/app.php';

// Get the request instance
$request = \Illuminate\Http\Request::create('/webhook/payment', 'POST');

// Find the most recent order
use App\Models\Order;
use App\Models\Customer;

$customer = Customer::where('phone', 'like', '%089765%')->first();
if (!$customer) {
    echo "Customer not found\n";
    exit(1);
}

$order = Order::where('customer_id', $customer->customer_id)
    ->orderByDesc('created_at')
    ->first();

if (!$order) {
    echo "No order found\n";
    exit(1);
}

echo "Testing with Order: {$order->order_id}\n";
echo "Customer: {$customer->name}\n";
echo "Amount: Rp " . number_format($order->total_amount, 0, ',', '.') . "\n";

// Create webhook payload
$webhookSecret = config('services.payment.webhook_secret');
$payload = [
    'event' => 'payment.success',
    'data' => [
        'external_id' => (string) $order->order_id,
        'amount' => (float) $order->total_amount,
        'metadata' => [
            'order_id' => (string) $order->order_id,
            'customer_id' => (int) $order->customer_id,
        ]
    ]
];

$signature = hash_hmac('sha256', json_encode($payload), $webhookSecret);

// Create the actual request with payload
$request = \Illuminate\Http\Request::create('/webhook/payment', 'POST', [], [], [], [
    'X-Webhook-Signature' => $signature,
], json_encode($payload));

$request->setUserResolver(function () {
    return null;
});

// Dispatch through the app
$response = $app->make('router')->dispatch($request);

echo "Response Status: " . $response->getStatusCode() . "\n";
echo "Response Body: " . $response->getContent() . "\n";

// Check updated loyalty
$customer->refresh();
echo "\nUpdated Loyalty:\n";
echo "Points: {$customer->loyalty->points}\n";
echo "Membership: {$customer->loyalty->membership_level}\n";
echo "Discount: Rp " . number_format($customer->loyalty->discount_amount, 0, ',', '.') . "\n";
