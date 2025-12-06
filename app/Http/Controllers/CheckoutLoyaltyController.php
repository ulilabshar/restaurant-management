<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Loyalty;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class CheckoutLoyaltyController extends Controller
{
    protected $loyaltyService;

    public function __construct(LoyaltyService $loyaltyService)
    {
        $this->loyaltyService = $loyaltyService;
    }

    /**
     * Verifikasi nomor telepon dan dapatkan info loyalty
     */
    public function verifyPhone(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:10',
        ]);

        $phone = preg_replace('/[^0-9]/', '', $request->phone); // Bersihkan format

        $loyaltyInfo = $this->loyaltyService->getCustomerLoyalty($phone);

        if (!$loyaltyInfo) {
            // Customer baru
            return response()->json([
                'status' => 'new_customer',
                'message' => 'Customer baru, loyalty program akan dibuat',
                'phone' => $phone,
            ]);
        }

        return response()->json([
            'status' => 'existing_customer',
            'customer' => $loyaltyInfo['customer'],
            'loyalty' => $loyaltyInfo['loyalty'],
            'discount' => $loyaltyInfo['discount'],
        ]);
    }

    /**
     * Process checkout dengan loyalty discount
     */
    public function processCheckout(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:10',
            'items' => 'required|array',
            'restaurant_id' => 'required|integer',
            'order_type' => 'required|in:dine_in,takeaway,delivery',
            'customer_name' => 'nullable|string',
        ]);

        $phone = preg_replace('/[^0-9]/', '', $request->phone);

        // Cari atau buat customer
        $customer = $this->loyaltyService->findOrCreateCustomer(
            $phone,
            $request->customer_name
        );

        // Hitung total order
        $totalAmount = collect($request->items)->sum(fn($item) => $item['price'] * $item['quantity']);

        // Hitung dan terapkan discount loyalty
        $discount = $this->loyaltyService->calculateDiscount($customer->customer_id);

        $finalAmount = $totalAmount - $discount;
        if ($finalAmount < 0) $finalAmount = 0;

        // Buat order
        $order = Order::create([
            'restaurant_id' => $request->restaurant_id,
            'customer_id' => $customer->customer_id, // Tambahkan customer_id ke order
            'order_type' => $request->order_type,
            'order_date' => now(),
            'total_amount' => $finalAmount,
            'status' => 'pending',
            'loyalty_discount' => $discount, // Simpan discount yang digunakan
        ]);

        // Buat order details
        foreach ($request->items as $item) {
            OrderDetail::create([
                'order_id' => $order->order_id,
                'menu_id' => $item['menu_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'total_price' => $item['price'] * $item['quantity'],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'order' => $order,
            'customer' => $customer,
            'discount_applied' => $discount,
            'final_amount' => $finalAmount,
        ]);
    }

    /**
     * Tampilkan halaman checkout
     */
    public function index()
    {
        return view('orders.checkout-loyalty');
    }
}
