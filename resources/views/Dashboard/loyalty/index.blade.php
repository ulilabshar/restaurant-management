@extends('layouts.dashboard')

@section('header')
    <div class="flex justify-between items-center">
        <h1 class="text-xl font-semibold text-gray-800">📊 Program Loyalitas</h1>
    </div>
@endsection

@section('dashboard-content')
    
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-600 text-sm">Total Member</p>
                    <h3 class="text-2xl font-bold text-blue-600">{{ $customers->total() }}</h3>
                </div>
                <i class="fas fa-users text-3xl text-blue-200"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-600 text-sm">Platinum</p>
                    <h3 class="text-2xl font-bold text-yellow-600">
                        {{ $customers->getCollection()->filter(fn($c) => $c->loyalty && $c->loyalty->membership_level === 'Platinum')->count() }}
                    </h3>
                </div>
                <i class="fas fa-crown text-3xl text-yellow-200"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-600 text-sm">Gold</p>
                    <h3 class="text-2xl font-bold text-green-600">
                        {{ $customers->getCollection()->filter(fn($c) => $c->loyalty && $c->loyalty->membership_level === 'Gold')->count() }}
                    </h3>
                </div>
                <i class="fas fa-medal text-3xl text-green-200"></i>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-600 text-sm">Silver</p>
                    <h3 class="text-2xl font-bold text-gray-600">
                        {{ $customers->getCollection()->filter(fn($c) => $c->loyalty && $c->loyalty->membership_level === 'Silver')->count() }}
                    </h3>
                </div>
                <i class="fas fa-gem text-3xl text-gray-200"></i>
            </div>
        </div>
    </div>

    <!-- Search -->
    <div class="mb-4">
        <input type="text" id="searchInput" class="w-full px-4 py-2 border rounded-lg" placeholder="🔍 Cari nama atau nomor telepon...">
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-brand-primary">
                <tr>
                    <th class="px-6 py-4 text-left text-white">Nama Customer</th>
                    <th class="px-6 py-4 text-left text-white">Nomor Telepon</th>
                    <th class="px-6 py-4 text-left text-white">Level Membership</th>
                    <th class="px-6 py-4 text-left text-white">Poin</th>
                    <th class="px-6 py-4 text-left text-white">Diskon</th>
                    <th class="px-6 py-4 text-left text-white">Total Pembelian</th>
                    <th class="px-6 py-4 text-center text-white">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y" id="loyalty-table-body">
                @include('Dashboard.loyalty.table')
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-center">
        <button id="show-more-btn" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors" onclick="loadMore()" style="{{ $customers->hasMorePages() ? '' : 'display: none;' }}">
            Tampilkan Lebih Banyak
        </button>
    </div>

    <script>
    function loadMore() {
        const button = document.getElementById('show-more-btn');
        button.disabled = true;
        button.innerText = 'Loading...';

        fetch('{{ route("Dashboard.loyalty.index") }}?show_more=true', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            document.getElementById('loyalty-table-body').innerHTML = html;
            button.style.display = 'none';
        })
        .catch(error => {
            console.error('Error:', error);
            button.disabled = false;
            button.innerText = 'Tampilkan Lebih Banyak';
        });
    }
    </script>
@endsection