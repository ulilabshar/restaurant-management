php artisan tinker << 'EOF'
// Find ITSNA customer
$customer = App\Models\Customer::where('phone', 'like', '%089765%')->first();
if (!$customer) {
    echo "Customer not found\n";
    return;
}

echo "Customer: " . $customer->name . " (" . $customer->phone . ")\n";

// Find recent order
$order = App\Models\Order::where('customer_id', $customer->customer_id)
    ->orderByDesc('created_at')
    ->first();

if (!$order) {
    echo "No orders found\n";
    return;
}

echo "Order ID: " . $order->order_id . "\n";
echo "Amount: Rp " . number_format($order->total_amount, 0, ',', '.') . "\n";
echo "Status: " . $order->status . "\n";

// Show loyalty before
echo "\nBefore:\n";
echo "Points: " . $customer->loyalty->points . "\n";
echo "Discount: Rp " . number_format($customer->loyalty->discount_amount, 0, ',', '.') . "\n";

// Manually add points
$service = app(App\Services\LoyaltyService::class);
$service->addPoints($customer->customer_id, $order->total_amount);

// Show loyalty after
$customer->refresh();
echo "\nAfter:\n";
echo "Points: " . $customer->loyalty->points . "\n";
echo "Discount: Rp " . number_format($customer->loyalty->discount_amount, 0, ',', '.') . "\n";
echo "Level: " . $customer->loyalty->membership_level . "\n";
EOF
