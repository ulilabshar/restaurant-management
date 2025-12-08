<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Loyalty;

class LoyaltyService
{
    /**
     * Cari atau buat customer berdasarkan nomor telepon
     */
    public function findOrCreateCustomer($phone, $name = null)
    {
        $customer = Customer::where('phone', $phone)->first();

        if (!$customer) {
            $customer = Customer::create([
                'name' => $name ?? 'Customer ' . $phone,
                'phone' => $phone,
                'email' => 'customer_' . $phone . '@restaurant.local',
                'address' => 'Unknown',
            ]);

            // Buat loyalty program baru
            Loyalty::create([
                'customer_id' => $customer->customer_id,
                'points' => 0,
                'membership_level' => 'Silver',
                'discount_amount' => 2000,
            ]);
        }

        return $customer;
    }

    /**
     * Dapatkan loyalty info customer
     */
    public function getCustomerLoyalty($phone)
    {
        $customer = Customer::where('phone', $phone)->with('loyalty')->first();

        if (!$customer) {
            return null;
        }

        $loyalty = $customer->loyalty ?? Loyalty::create([
            'customer_id' => $customer->customer_id,
            'points' => 0,
            'membership_level' => 'Silver',
            'discount_amount' => 2000,
        ]);

        return [
            'customer' => $customer,
            'loyalty' => $loyalty,
            'discount' => $loyalty->discount_amount,
        ];
    }

    /**
     * Tambah poin loyalty setelah checkout (1 poin per Rp 10.000)
     */
    public function addPoints($customerId, $orderTotal)
    {
        $loyalty = Loyalty::where('customer_id', $customerId)->first();

        if ($loyalty) {
            // 1 poin per Rp 10.000
            $pointsToAdd = (int) floor($orderTotal / 10000);
            $newPoints = $loyalty->points + $pointsToAdd;
            $loyalty->update(['points' => $newPoints]);

            // Update membership level otomatis
            $loyalty->updateMembershipLevel();
        }

        return $loyalty;
    }

    /**
     * Hitung discount berdasarkan loyalty level
     */
    public function calculateDiscount($customerId)
    {
        $loyalty = Loyalty::where('customer_id', $customerId)->first();

        if (!$loyalty) {
            return 0;
        }

        return $loyalty->discount_amount;
    }

    /**
     * Dapatkan semua customers dengan loyalty info
     */
    public function getAllCustomersWithLoyalty()
    {
        return Customer::with('loyalty', 'orders')
            ->orderByDesc('updated_at')
            ->get();
    }
}
