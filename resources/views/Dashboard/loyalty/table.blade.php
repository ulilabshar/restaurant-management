@forelse($customers as $customer)
    <tr class="hover:bg-gray-50">
        <td class="px-6 py-4 font-medium">
            {{ $customer->name }}
            <br>
            <small class="text-gray-500">{{ $customer->email }}</small>
        </td>
        <td class="px-6 py-4">{{ $customer->phone ?? '-' }}</td>
        <td class="px-6 py-4">
            @if($customer->loyalty)
                @switch($customer->loyalty->membership_level)
                    @case('Platinum')
                        <span class="px-3 py-1 bg-yellow-500 text-white rounded-full text-sm">👑 Platinum</span>
                        @break
                    @case('Gold')
                        <span class="px-3 py-1 bg-yellow-600 text-white rounded-full text-sm">🥇 Gold</span>
                        @break
                    @default
                        <span class="px-3 py-1 bg-gray-400 text-white rounded-full text-sm">⭐ Silver</span>
                @endswitch
            @else
                <span class="px-3 py-1 bg-gray-200 text-gray-700 rounded-full text-sm">-</span>
            @endif
        </td>
        <td class="px-6 py-4">
            <strong>{{ $customer->loyalty->points ?? 0 }}</strong> poin
        </td>
        <td class="px-6 py-4">
            Rp {{ number_format($customer->loyalty->discount_amount ?? 0, 0, ',', '.') }}
        </td>
        <td class="px-6 py-4">
            @php
                $totalOrders = $customer->orders->sum('total_amount');
            @endphp
            Rp {{ number_format($totalOrders, 0, ',', '.') }}
        </td>
        <td class="px-6 py-4 text-center">
            <div class="flex justify-center space-x-2">
                <a href="{{ route('Dashboard.loyalty.show', $customer->loyalty ?? $customer) }}" class="py-2 px-3 bg-blue-500 text-white rounded text-sm">Detail</a>
            </div>
        </td>
    </tr>
@empty
    <tr><td colspan="7" class="text-center py-12">Belum ada customer dengan loyalty program</td></tr>
@endforelse
