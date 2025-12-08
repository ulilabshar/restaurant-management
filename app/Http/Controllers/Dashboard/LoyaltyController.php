<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Loyalty;
use App\Models\User;
use App\Models\Customer;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    protected $loyaltyService;

    public function __construct(LoyaltyService $loyaltyService)
    {
        $this->loyaltyService = $loyaltyService;
    }

    /**
     * Menampilkan daftar data loyalty dengan customer info.
     */
    public function index(Request $request)
    {
        $perPage = $request->input('show_more') ? 100 : 10;
        
        // Dapatkan semua customer dengan loyalty info
        $customers = Customer::with('loyalty', 'orders')
            ->orderByDesc('updated_at')
            ->paginate($perPage);
        
        // Pastikan setiap customer punya loyalty record
        foreach ($customers as $customer) {
            if (!$customer->loyalty) {
                $customer->loyalty()->create([
                    'points' => 0,
                    'membership_level' => 'Silver',
                    'discount_amount' => 2000,
                ]);
            }
        }
        
        if ($request->ajax()) {
            return view('Dashboard.loyalty.table', ['customers' => $customers])->render();
        }
        
        return view('Dashboard.loyalty.index', ['customers' => $customers]);
    }

    /**
     * Tampilkan detail customer & loyalty
     */
    public function show(Loyalty $loyalty)
    {
        $customer = $loyalty->customer;
        $customer->load('orders.orderDetails.menu');
        
        return view('Dashboard.loyalty.show', compact('customer'));
    }

    /**
     * Update poin loyalty customer
     */
    public function updatePoints(Request $request, Customer $customer)
    {
        $request->validate([
            'points' => 'required|integer|min:0',
        ]);

        $loyalty = $customer->loyalty;
        if ($loyalty) {
            $loyalty->update(['points' => $request->points]);
            $loyalty->updateMembershipLevel();
        }

        return back()->with('success', 'Poin loyalty berhasil diperbarui.');
    }

    /**
     * Cari customer berdasarkan nomor telepon atau nama
     */
    public function search(Request $request)
    {
        $search = $request->input('search');
        
        $customers = Customer::where('phone', 'like', "%$search%")
            ->orWhere('name', 'like', "%$search%")
            ->orWhere('email', 'like', "%$search%")
            ->with('loyalty', 'orders')
            ->limit(10)
            ->get();

        return response()->json($customers);
    }

    /**
     * Menampilkan form untuk membuat data loyalty baru.
     */
    public function create()
    {
        $customers = User::whereHas('role', function ($query) {
            $query->where('name', 'customer');
        })->whereDoesntHave('loyalty')->get();

        return view('Dashboard.loyalty.create', compact('customers'));
    }

    /**
     * Menyimpan data loyalty baru ke database.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'customer_id' => 'required|exists:users,id|unique:loyalty_programs,customer_id',
            'points' => 'required|integer|min:0',
            'membership_level' => 'required|string|max:255',
        ]);

        Loyalty::create($validatedData);

        return redirect()->route('Dashboard.loyalty.index')->with('success', 'Data loyalty berhasil ditambahkan.');
    }

    /**
     * Menampilkan form untuk mengedit data loyalty.
     */
    public function edit(Loyalty $loyalty)
    {
        $customers = User::whereHas('role', function ($query) {
            $query->where('name', 'customer');
        })->whereDoesntHave('loyalty')
          ->orWhere('id', $loyalty->customer_id)
          ->get();

        // Mengarahkan ke view 'update.blade.php' sesuai permintaan Anda
        return view('Dashboard.loyalty.update', [
            'loyalty' => $loyalty,
            'customers' => $customers
        ]);
    }

    /**
     * Memperbarui data loyalty di database.
     */
    public function update(Request $request, Loyalty $loyalty)
    {
        $validatedData = $request->validate([
            'customer_id' => 'required|exists:users,id|unique:loyalty_programs,customer_id,' . $loyalty->loyalty_id . ',loyalty_id',
            'points' => 'required|integer|min:0',
            'membership_level' => 'required|string|max:255',
        ]);

        $loyalty->update($validatedData);

        return redirect()->route('Dashboard.loyalty.index')->with('success', 'Data loyalty berhasil diperbarui.');
    }

    /**
     * Menghapus data loyalty dari database.
     */
    public function destroy(Loyalty $loyalty)
    {
        $loyalty->delete();
        return redirect()->route('Dashboard.loyalty.index')->with('success', 'Data loyalty berhasil dihapus.');
    }
}