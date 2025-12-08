<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Customer;
use App\Services\LoyaltyService;
use Illuminate\Console\Command;

class TestLoyaltyWebhook extends Command
{
    protected $signature = 'test:loyalty-webhook {--customer-phone=089765} {--all : Process all orders for the customer}';
    protected $description = 'Test loyalty points calculation for a customer. Formula: 1 point per Rp 10.000';

    public function handle()
    {
        $phone = $this->option('customer-phone');
        $processAll = $this->option('all');
        
        $customer = Customer::where('phone', 'like', "%{$phone}%")->first();
        if (!$customer) {
            $this->error("Customer with phone '{$phone}' not found");
            return 1;
        }

        // Show all orders for this customer
        $orders = Order::where('customer_id', $customer->customer_id)
            ->orderByDesc('created_at')
            ->get();

        if ($orders->isEmpty()) {
            $this->error('No orders found for this customer');
            return 1;
        }

        $this->info('All orders for ' . $customer->name . ':');
        foreach ($orders as $idx => $o) {
            $this->line("  {$idx}: {$o->order_id} - Rp " . number_format($o->total_amount, 0, ',', '.'));
        }
        $this->line('');

        $ordersToProcess = $processAll ? $orders : [$orders->first()];

        $this->info('===== LOYALTY TEST =====');
        $this->line('Customer: ' . $customer->name);
        $this->line('Phone: ' . $customer->phone);
        $this->line('');

        $this->line('BEFORE:');
        $this->line('  Points: ' . $customer->loyalty->points);
        $this->line('  Level: ' . $customer->loyalty->membership_level);
        $this->line('  Discount: Rp ' . number_format($customer->loyalty->discount_amount, 0, ',', '.'));
        $this->line('');

        // Manually call addPoints to simulate webhook for each order
        $loyaltyService = app(LoyaltyService::class);
        $totalAdded = 0;
        
        foreach ($ordersToProcess as $order) {
            $pointsBefore = $customer->loyalty->points;
            $loyaltyService->addPoints($customer->customer_id, $order->total_amount);
            $customer->refresh();
            $pointsAdded = $customer->loyalty->points - $pointsBefore;
            $totalAdded += $pointsAdded;
            
            $this->line("Order {$order->order_id}: +{$pointsAdded} poin (Rp " . number_format($order->total_amount, 0, ',', '.') . ")");
        }

        $this->line('');
        $this->line('AFTER:');
        $this->line('  Points: ' . $customer->loyalty->points);
        $this->line('  Level: ' . $customer->loyalty->membership_level);
        $this->line('  Discount: Rp ' . number_format($customer->loyalty->discount_amount, 0, ',', '.'));
        $this->line('  Total Points Added: ' . $totalAdded);
        $this->line('');

        $this->info('✓ Loyalty points updated successfully!');
        return 0;
    }
}
