#!/usr/bin/env php
<?php

require __DIR__ . '/../bootstrap/app.php';

$app = app();
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Order;
use App\Models\Customer;

// Get the most recent order for customer ITSNA (phone: 089765)
$customer = Customer::where('phone', 'like', '%089765%')->first();

if (!$customer) {
    echo "Customer not found\n";
    exit(1);
}

$order = Order::where('customer_id', $customer->customer_id)
    ->orderByDesc('created_at')
    ->first();

if (!$order) {
    echo "Order not found for customer\n";
    exit(1);
}

echo "Found Order: " . $order->order_id . "\n";
echo "Customer ID: " . $order->customer_id . "\n";
echo "Total Amount: Rp " . number_format($order->total_amount, 0, ',', '.') . "\n";
echo "Current Status: " . $order->status . "\n";

// Simulate webhook for payment success
$webhookSecret = config('services.payment.webhook_secret');
$payload = [
    'event' => 'payment.success',
    'data' => [
        'external_id' => $order->order_id,
        'amount' => $order->total_amount,
        'metadata' => [
            'order_id' => $order->order_id,
            'customer_id' => $order->customer_id,
        ]
    ]
];

$signature = hash_hmac('sha256', json_encode($payload), $webhookSecret);

echo "\nSimulating webhook call...\n";
echo "Signature: " . $signature . "\n";

// Call webhook endpoint
$response = \Illuminate\Support\Facades\Http::withHeaders([
    'X-Webhook-Signature' => $signature
])->post(url('/webhook/payment'), $payload);

echo "Webhook Response: " . $response->status() . "\n";
echo $response->body() . "\n";

// Check updated customer loyalty
$customer->refresh();
$loyalty = $customer->loyalty;

echo "\nUpdated Loyalty Info:\n";
echo "Points: " . $loyalty->points . "\n";
echo "Membership Level: " . $loyalty->membership_level . "\n";
echo "Discount: Rp " . number_format($loyalty->discount_amount, 0, ',', '.') . "\n";
