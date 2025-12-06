@extends('layouts.dashboard')

@section('header')
    <div class="flex justify-between items-center">
        <h1 class="text-xl font-semibold text-gray-800">Detail Loyalitas - {{ $customer->name }}</h1>
        <a href="{{ route('Dashboard.loyalty.index') }}" class="btn-secondary px-4 py-2 rounded-lg">← Kembali</a>
    </div>
@endsection

@section('dashboard-content')
    
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Info Customer -->
        <div class="bg-white rounded-lg shadow p-6 md:col-span-1">
            <h2 class="text-lg font-semibold mb-4">👤 Data Pelanggan</h2>
            <div class="space-y-3">
                <div>
                    <p class="text-gray-600 text-sm">Nama</p>
                    <p class="font-semibold">{{ $customer->name }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Email</p>
                    <p class="font-semibold">{{ $customer->email }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Nomor Telepon</p>
                    <p class="font-semibold">{{ $customer->phone ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Alamat</p>
                    <p class="font-semibold">{{ $customer->address ?? '-' }}</p>
                </div>
            </div>
        </div>

        <!-- Loyalty Info -->
        <div class="bg-white rounded-lg shadow p-6 md:col-span-1">
            <h2 class="text-lg font-semibold mb-4">🏆 Program Loyalitas</h2>
            @if($customer->loyalty)
                <div class="space-y-4">
                    <div>
                        <p class="text-gray-600 text-sm">Level Membership</p>
                        @switch($customer->loyalty->membership_level)
                            @case('Platinum')
                                <p class="text-2xl font-bold text-yellow-600">👑 Platinum</p>
                                @break
                            @case('Gold')
                                <p class="text-2xl font-bold text-yellow-700">🥇 Gold</p>
                                @break
                            @default
                                <p class="text-2xl font-bold text-gray-600">⭐ Silver</p>
                        @endswitch
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Total Poin</p>
                        <p class="text-3xl font-bold text-blue-600">{{ $customer->loyalty->points }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Diskon yang Tersedia</p>
                        <p class="text-2xl font-bold text-green-600">Rp {{ number_format($customer->loyalty->discount_amount, 0, ',', '.') }}</p>
                    </div>

                    <!-- Update Poin Form -->
                    <form action="{{ route('Dashboard.loyalty.updatePoints', $customer) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mt-4">
                            <label class="block text-sm font-medium mb-2">Update Poin Manually</label>
                            <div class="flex gap-2">
                                <input type="number" name="points" value="{{ $customer->loyalty->points }}" class="flex-1 px-3 py-2 border rounded" required>
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
                            </div>
                        </div>
                    </form>
                </div>
            @else
                <p class="text-gray-500">Belum ada program loyalitas</p>
            @endif
        </div>

        <!-- Statistics -->
        <div class="bg-white rounded-lg shadow p-6 md:col-span-1">
            <h2 class="text-lg font-semibold mb-4">📊 Statistik</h2>
            <div class="space-y-3">
                <div>
                    <p class="text-gray-600 text-sm">Total Pembelian</p>
                    <p class="text-2xl font-bold">Rp {{ number_format($customer->orders->sum('total_amount'), 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Jumlah Transaksi</p>
                    <p class="text-2xl font-bold">{{ $customer->orders->count() }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Rata-rata Transaksi</p>
                    @php
                        $avgOrder = $customer->orders->count() > 0 ? $customer->orders->sum('total_amount') / $customer->orders->count() : 0;
                    @endphp
                    <p class="text-2xl font-bold">Rp {{ number_format($avgOrder, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Pembelian -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="p-6 border-b">
            <h2 class="text-lg font-semibold">📋 Riwayat Pesanan</h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">ID Pesanan</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Restoran</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Tanggal</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Total</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Diskon Loyalitas</th>
                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($customer->orders as $order)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">#{{ $order->order_id }}</td>
                            <td class="px-6 py-4">{{ $order->restaurant->restaurant_name ?? '-' }}</td>
                            <td class="px-6 py-4">{{ $order->order_date->format('d M Y H:i') }}</td>
                            <td class="px-6 py-4">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                <span class="text-green-600 font-semibold">
                                    -Rp {{ number_format($order->loyalty_discount ?? 0, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-sm font-medium
                                    @if($order->status === 'completed') bg-green-100 text-green-800
                                    @elseif($order->status === 'pending') bg-yellow-100 text-yellow-800
                                    @elseif($order->status === 'cancelled') bg-red-100 text-red-800
                                    @else bg-gray-100 text-gray-800
                                    @endif
                                ">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada riwayat pembelian</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
