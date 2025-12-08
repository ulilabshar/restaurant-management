@extends('layouts.app')

@section('title', 'Checkout with Loyalty')

@section('content')
<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">🛒 Checkout Pesanan</h5>
                </div>
                <div class="card-body">
                    <!-- Step 1: Verify Phone for Loyalty -->
                    <div class="alert alert-info" id="step1">
                        <h6>Langkah 1: Verifikasi Nomor Telepon</h6>
                        <p class="text-muted">Masukkan nomor telepon untuk mengecek poin loyalitas Anda</p>
                        
                        <div class="input-group mt-3">
                            <input type="text" id="phoneInput" class="form-control" placeholder="Nomor telepon (cth: 081234567890)" required>
                            <button class="btn btn-primary" type="button" onclick="verifyPhone()">Verifikasi</button>
                        </div>
                    </div>

                    <!-- Step 2: Loyalty Info -->
                    <div id="loyaltyInfo" style="display: none;">
                        <div class="alert alert-success">
                            <h6 class="mb-3">✅ Customer Terverifikasi</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Nama:</strong> <span id="loyaltyName"></span></p>
                                    <p><strong>Email:</strong> <span id="loyaltyEmail"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Level Membership:</strong> <span id="loyaltyLevel" class="badge"></span></p>
                                    <p><strong>Poin:</strong> <span id="loyaltyPoints" class="text-primary fw-bold"></span></p>
                                    <p><strong>Diskon Tersedia:</strong> <span id="discountAmount" class="text-success fw-bold"></span></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="mt-4" id="cartItems">
                        <h6 class="mb-3">Barang-Barang Pesanan</h6>
                        <div id="cartItemsList" class="mb-3">
                            <!-- Items from session will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 20px;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">💰 Ringkasan Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 text-success">
                        <span>Diskon Loyalitas:</span>
                        <span id="loyaltyDiscount">- Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold text-primary mb-4">
                        <span>Total Akhir:</span>
                        <span id="totalFinal">Rp 0</span>
                    </div>

                    <form id="checkoutForm" method="POST" action="{{ route('checkout.process') }}">
                        @csrf
                        
                        <input type="hidden" id="phoneField" name="phone">
                        <input type="hidden" id="customerNameField" name="customer_name">
                        <input type="hidden" id="restaurantIdField" name="restaurant_id">
                        <input type="hidden" id="orderTypeField" name="order_type">
                        <input type="hidden" id="itemsField" name="items">

                        <!-- Order Type Selection -->
                        <div class="mb-3">
                            <label class="form-label">Tipe Pesanan</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="order_type_radio" value="dine_in" id="dineIn" onchange="updateOrderType('dine_in')">
                                <label class="btn btn-outline-primary" for="dineIn">Dine In</label>

                                <input type="radio" class="btn-check" name="order_type_radio" value="takeaway" id="takeaway" onchange="updateOrderType('takeaway')">
                                <label class="btn btn-outline-primary" for="takeaway">Takeaway</label>

                                <input type="radio" class="btn-check" name="order_type_radio" value="delivery" id="delivery" onchange="updateOrderType('delivery')">
                                <label class="btn btn-outline-primary" for="delivery">Delivery</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 btn-lg" id="checkoutBtn" disabled>
                            Proses Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Load cart from localStorage
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    let loyaltyData = null;
    let orderType = null;

    function loadCart() {
        let subtotal = 0;
        let html = '';

        if (cart.length === 0) {
            document.getElementById('cartItemsList').innerHTML = '<div class="alert alert-warning">Keranjang kosong</div>';
            return;
        }

        cart.forEach(item => {
            const total = item.price * item.quantity;
            subtotal += total;
            html += `
                <div class="card mb-2">
                    <div class="card-body p-3">
                        <div class="row align-items-center">
                            <div class="col-7">
                                <strong>${item.name}</strong>
                                <small class="d-block text-muted">x${item.quantity}</small>
                            </div>
                            <div class="col-5 text-end">
                                <strong>Rp ${Number(item.price).toLocaleString('id-ID')}</strong>
                                <small class="d-block">Total: Rp ${Number(total).toLocaleString('id-ID')}</small>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        document.getElementById('cartItemsList').innerHTML = html;
        updateTotals(subtotal);
    }

    function verifyPhone() {
        const phone = document.getElementById('phoneInput').value.trim();
        
        if (!phone || phone.length < 10) {
            alert('Masukkan nomor telepon yang valid');
            return;
        }

        fetch('{{ route("checkout.verifyPhone") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ phone })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'new_customer') {
                alert('Nomor ini akan didaftarkan sebagai customer baru dengan poin awal 0');
                loyaltyData = {
                    name: 'Customer Baru',
                    email: 'customer_' + phone + '@restaurant.local',
                    level: 'Silver',
                    points: 0,
                    discount: 0
                };
            } else {
                loyaltyData = data;
            }

            showLoyaltyInfo();
            enableCheckout();
        })
        .catch(err => {
            console.error(err);
            alert('Gagal verifikasi nomor telepon');
        });

        document.getElementById('phoneField').value = phone;
    }

    function showLoyaltyInfo() {
        document.getElementById('step1').style.display = 'none';
        document.getElementById('loyaltyInfo').style.display = 'block';
        
        const customer = loyaltyData.customer || loyaltyData;
        const loyalty = loyaltyData.loyalty || {};

        document.getElementById('loyaltyName').textContent = customer.name;
        document.getElementById('loyaltyEmail').textContent = customer.email;
        document.getElementById('loyaltyPoints').textContent = loyalty.points || 0 + ' poin';
        document.getElementById('discountAmount').textContent = 'Rp ' + Number(loyaltyData.discount || 0).toLocaleString('id-ID');

        const levelBadge = document.getElementById('loyaltyLevel');
        const level = loyalty.membership_level || 'Silver';
        if (level === 'Platinum') levelBadge.textContent = '👑 Platinum';
        else if (level === 'Gold') levelBadge.textContent = '🥇 Gold';
        else levelBadge.textContent = '⭐ Silver';

        document.getElementById('customerNameField').value = customer.name;
        
        updateTotals();
    }

    function updateTotals(subtotal = null) {
        if (!subtotal) {
            subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        }

        const discount = loyaltyData ? (loyaltyData.discount || 0) : 0;
        const total = Math.max(subtotal - discount, 0);

        document.getElementById('subtotal').textContent = 'Rp ' + Number(subtotal).toLocaleString('id-ID');
        document.getElementById('loyaltyDiscount').textContent = '- Rp ' + Number(discount).toLocaleString('id-ID');
        document.getElementById('totalFinal').textContent = 'Rp ' + Number(total).toLocaleString('id-ID');

        // Update hidden field with items
        document.getElementById('itemsField').value = JSON.stringify(cart);
    }

    function updateOrderType(type) {
        orderType = type;
        document.getElementById('orderTypeField').value = type;
        enableCheckout();
    }

    function enableCheckout() {
        if (loyaltyData && orderType && cart.length > 0) {
            document.getElementById('checkoutBtn').disabled = false;
        }
    }

    // Load cart on page load
    loadCart();
</script>
@endsection
