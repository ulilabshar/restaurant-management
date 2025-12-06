# 🎁 Fitur Loyalitas Pelanggan - Dokumentasi Lengkap

## 📋 Daftar Isi
1. [Overview](#overview)
2. [Fitur Utama](#fitur-utama)
3. [Flow Sistem](#flow-sistem)
4. [Implementasi Database](#implementasi-database)
5. [Menggunakan Fitur](#menggunakan-fitur)
6. [API Endpoints](#api-endpoints)

---

## Overview

Fitur loyalitas dirancang untuk:
- ✅ Mendeteksi dan membuat customer baru berdasarkan nomor telepon
- ✅ Memberikan diskon otomatis saat checkout
- ✅ Menghitung dan menampilkan poin loyalitas
- ✅ Mengklasifikasi customer ke level membership (Silver, Gold, Platinum)
- ✅ Tracking riwayat pembelian di dashboard

---

## Fitur Utama

### 1. **Checkout dengan Loyalty**
- Customer input nomor telepon saat checkout
- Sistem otomatis cari/buat customer berdasarkan nomor
- Diskon loyalty diterapkan langsung
- Support tipe order: Dine In, Takeaway, Delivery

### 2. **Dashboard Loyalty**
- Lihat semua customer dengan level membership
- Filter by nomor telepon atau nama
- Stats card untuk Platinum, Gold, Silver
- Detail view setiap customer dengan riwayat pembelian

### 3. **Sistem Poin Otomatis**
- 10 poin per Rp 1.000 pembelian
- Level membership otomatis naik berdasarkan poin:
  - **Silver** (0-99 poin): Diskon Rp 2.000
  - **Gold** (100-199 poin): Diskon Rp 5.000
  - **Platinum** (200+ poin): Diskon Rp 10.000

---

## Flow Sistem

### Flow Checkout dengan Loyalty

```
Customer Input Nomor Telepon
        ↓
    Verifikasi (AJAX)
        ↓
    ┌─────────────────┐
    │ Customer Ada?   │
    └─────────────────┘
     ✓               ✗
     ↓               ↓
  Ambil Data    Buat Customer Baru
  Loyalty       + Buat Loyalty (0 poin)
     ↓               ↓
     └───────┬───────┘
             ↓
     Tampilkan Info Loyalty
   (Level, Poin, Diskon)
             ↓
     Pilih Tipe Order
   (Dine In/Takeaway/Delivery)
             ↓
     Proses Checkout
   (Apply Diskon Langsung)
             ↓
     Create Order + OrderDetail
     Hitung poin dari total_amount
             ↓
     Update Loyalty Level
```

---

## Implementasi Database

### Tabel Orders (Kolom Baru)
```sql
ALTER TABLE orders ADD COLUMN customer_id BIGINT UNSIGNED NULLABLE;
ALTER TABLE orders ADD COLUMN loyalty_discount DECIMAL(10,2) DEFAULT 0;
ALTER TABLE orders ADD FOREIGN KEY (customer_id) REFERENCES customers(customer_id);
```

### Struktur Tabel Loyalty
```sql
CREATE TABLE loyalty_programs (
    loyalty_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED,
    points INT DEFAULT 0,
    membership_level VARCHAR(255),
    discount_amount DECIMAL(10,2),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
);
```

### Struktur Tabel Customers
```sql
CREATE TABLE customers (
    customer_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),  -- ⭐ Key untuk loyalty lookup
    address TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

---

## Menggunakan Fitur

### 1. **Untuk Customer - Checkout dengan Loyalty**

#### URL
```
GET /checkout-loyalty
POST /checkout/verify-phone
POST /checkout/process
```

#### Flow
```bash
1. Buka halaman checkout-loyalty
2. Input nomor telepon (cth: 081234567890)
3. Klik "Verifikasi"
4. Lihat info loyalty Anda
5. Pilih tipe pesanan
6. Klik "Proses Pembayaran"
```

### 2. **Untuk Admin/Manager - Dashboard Loyalty**

#### URL
```
GET /dashboard/loyalty                    # List semua customer
GET /dashboard/loyalty/{customer}         # Detail customer
PATCH /dashboard/loyalty/{customer}/update-points  # Update poin manual
GET /api/loyalty/search                   # Cari customer
```

#### Fitur
- 📊 Stats card: Total member, Platinum, Gold, Silver
- 🔍 Search by nama/telepon (real-time)
- 👁️ Detail view dengan riwayat pembelian
- ✏️ Update poin manual
- 💰 Lihat diskon yang tersedia

---

## API Endpoints

### 1. **Verify Phone untuk Loyalty**
```http
POST /checkout/verify-phone
Content-Type: application/json

{
    "phone": "081234567890"
}
```

**Response - Customer Baru:**
```json
{
    "status": "new_customer",
    "message": "Customer baru, loyalty program akan dibuat",
    "phone": "081234567890"
}
```

**Response - Customer Ada:**
```json
{
    "status": "existing_customer",
    "customer": {
        "customer_id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "phone": "081234567890"
    },
    "loyalty": {
        "loyalty_id": 1,
        "points": 150,
        "membership_level": "Gold",
        "discount_amount": 5000
    },
    "discount": 5000
}
```

---

### 2. **Process Checkout**
```http
POST /checkout/process
Content-Type: application/json

{
    "phone": "081234567890",
    "items": [
        {
            "menu_id": 1,
            "name": "Nasi Goreng",
            "price": 50000,
            "quantity": 2
        }
    ],
    "restaurant_id": 1,
    "order_type": "dine_in",
    "customer_name": "John Doe"
}
```

**Response:**
```json
{
    "status": "success",
    "order": {
        "order_id": 123,
        "total_amount": 90000,  // 100000 - 10000 diskon
        "loyalty_discount": 10000,
        "status": "pending"
    },
    "customer": {
        "customer_id": 1,
        "name": "John Doe"
    },
    "discount_applied": 10000,
    "final_amount": 90000
}
```

---

## Class & Service

### LoyaltyService
```php
class LoyaltyService {
    // Cari atau buat customer
    findOrCreateCustomer($phone, $name = null)
    
    // Dapatkan info loyalty
    getCustomerLoyalty($phone)
    
    // Tambah poin (dipanggil saat checkout)
    addPoints($customerId, $orderTotal)
    
    // Hitung diskon berdasarkan level
    calculateDiscount($customerId)
    
    // List semua customer dengan loyalty
    getAllCustomersWithLoyalty()
}
```

### Loyalty Model
```php
class Loyalty {
    protected $fillable = [
        'customer_id',
        'points',
        'membership_level',
        'discount_amount'
    ];

    // Relasi
    public function customer()
    
    // Update level membership otomatis
    public function updateMembershipLevel()
}
```

---

## Views

### 1. `Dashboard.loyalty.index.blade.php`
- Display semua customer dengan loyalty info
- Search real-time
- Stats card
- Pagination

### 2. `Dashboard.loyalty.show.blade.php`
- Detail customer
- Info loyalitas
- Update poin manual
- Riwayat pembelian dengan diskon loyalty

### 3. `orders.checkout-loyalty.blade.php`
- Form input nomor telepon
- Verifikasi AJAX
- Display loyalty info
- Ringkasan order dengan diskon

---

## Contoh Skenario

### Skenario 1: Customer Baru
```
1. Customer A beli nasi goreng Rp 50.000 (no loyalty)
2. Input nomor: 081234567890
3. System buat customer + loyalty (0 poin)
4. Diskon: Rp 0 (Silver, tapi baru)
5. Bayar: Rp 50.000
6. Poin diterima: 500 poin? NO! Sistem baru, poin 0

✗ ISSUE: Perlu clarify apakah poin ditambah SETELAH transaksi atau SAAT transaksi
```

### Skenario 2: Customer Existing - Naik Level
```
1. Customer B sudah punya 150 poin (Gold level)
2. Diskon: Rp 5.000
3. Beli order Rp 100.000
4. Bayar: Rp 95.000
5. Poin ditambah: 950 poin = 150 + 950 = 1100 poin
6. Naik level? Platinum (1100 > 200)
7. Diskon baru: Rp 10.000
```

---

## TODO & Improvement

- [ ] Integration dengan payment gateway
- [ ] SMS notification untuk diskon loyalty
- [ ] Email notification untuk naik level
- [ ] Loyalty points expiry (misal 1 tahun)
- [ ] Transfer poin antar customer
- [ ] Referral program
- [ ] Birthday discount
- [ ] Mobile app loyalty card

---

## Testing

Untuk test fitur:

```bash
# 1. Jalankan server
php artisan serve

# 2. Buka checkout
http://localhost:8000/checkout-loyalty

# 3. Input nomor (buat baru atau pakai yang ada)
081234567890

# 4. Dashboard loyalty
http://localhost:8000/dashboard/loyalty
```

---

**Dibuat**: 3 Desember 2025  
**Version**: 1.0
