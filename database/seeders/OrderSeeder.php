<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Customer;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Get sample customers and menus
        $customers = Customer::all();
        $menus = Menu::all();

        if ($customers->isEmpty() || $menus->isEmpty()) {
            return;
        }

        // Create a few sample orders
        foreach ($customers->take(3) as $customer) {
            $order = Order::create([
                'order_id' => Str::uuid(),
                'customer_id' => $customer->customer_id,
                'restaurant_id' => 1,
                'order_type' => 'Dine-In',
                'order_date' => now(),
                'total_amount' => 0,
                'status' => 'completed',
            ]);

            // Add some menu items to the order
            $totalAmount = 0;
            foreach ($menus->take(2) as $menu) {
                $quantity = rand(1, 3);
                $subtotal = $menu->price * $quantity;
                
                OrderDetail::create([
                    'order_detail_id' => null, // auto-increment
                    'order_id' => $order->order_id,
                    'menu_id' => $menu->menu_id,
                    'quantity' => $quantity,
                    'price' => $menu->price,
                ]);
                
                $totalAmount += $subtotal;
            }

            $order->update(['total_amount' => $totalAmount]);
        }
    }
}