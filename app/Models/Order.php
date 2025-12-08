<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    // Konfigurasi untuk UUID
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'order_id',
        'restaurant_id',
        'customer_id',
        'reservation_id',
        'order_type',
        'order_date',
        'total_amount',
        'loyalty_discount',
        'status', // e.g., 'pending', 'processing', 'completed', 'cancelled'
        'notes',
        'table_number', // Kolom tambahan untuk pesanan Dine-In
    ];

    protected $casts = [
        'order_date' => 'datetime',
    ];

    /**
     * Auto-generate UUID saat create
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->order_id) {
                $model->order_id = (string) Str::uuid();
            }
        });
    }

    // --- RELASI ---

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function orderDetails()
    {
        // Pesanan memiliki banyak detail item
        return $this->hasMany(OrderDetail::class, 'order_id', 'order_id');
    }

    public function payment()
    {
        // Pesanan memiliki satu pembayaran
        return $this->hasOne(Payment::class, 'order_id', 'order_id');
    }

    public function restaurant()
    {
        return $this->belongsTo(Restoran::class, 'restaurant_id', 'restaurant_id');
    }
} 