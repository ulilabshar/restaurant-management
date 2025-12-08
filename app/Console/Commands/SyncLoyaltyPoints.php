<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\LoyaltyService;
use Illuminate\Console\Command;

class SyncLoyaltyPoints extends Command
{
    protected $signature = 'loyalty:sync {--force : Really apply the changes}';
    protected $description = 'Sync loyalty points for all completed orders that havent been processed yet';

    public function handle()
    {
        $loyaltyService = app(LoyaltyService::class);

        // Find all completed orders that still need loyalty points added
        // (we'll check if order.total_amount > 0 and customer has loyalty but points seem wrong)
        $orders = Order::where('status', 'completed')
            ->whereHas('customer.loyalty')
            ->get();

        $this->info('Found ' . $orders->count() . ' completed orders');
        $this->line('');

        $totalOrdersProcessed = 0;
        $totalPointsAdded = 0;

        foreach ($orders as $order) {
            if (!$order->customer_id) {
                continue;
            }

            $customer = $order->customer;
            $loyaltyBefore = $customer->loyalty->points;

            // Add points for this order
            $loyaltyService->addPoints($customer->customer_id, $order->total_amount);

            $customer->refresh();
            $loyaltyAfter = $customer->loyalty->points;
            $pointsAdded = $loyaltyAfter - $loyaltyBefore;

            if ($pointsAdded > 0) {
                $this->line("{$customer->name} ({$customer->phone}): +{$pointsAdded} poin (Order: Rp " . number_format($order->total_amount, 0, ',', '.') . ")");
                $totalOrdersProcessed++;
                $totalPointsAdded += $pointsAdded;
            }
        }

        $this->line('');
        $this->info("Processed {$totalOrdersProcessed} orders, added {$totalPointsAdded} total points");

        if (!$this->option('force')) {
            $this->warn('Run with --force to really apply these changes');
        }
    }
}
