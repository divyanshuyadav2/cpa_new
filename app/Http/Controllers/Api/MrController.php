<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderBuilder;
use Illuminate\Http\Request;

/**
 * Medical Representative (MR) API: an MR logs in, picks one of their assigned medical
 * stores and places orders on that store's behalf.
 */
class MrController extends Controller
{
    private function mr(Request $request): User
    {
        $user = $request->user();

        if (!$user instanceof User || $user->role !== 'mr' || !$user->is_active) {
            abort(403, 'Unauthorized. Medical Representative access required.');
        }

        return $user;
    }

    /**
     * Medical stores an MR can order for. An MR is not restricted to assigned stores:
     * every active store is listed, with the MR's own stores first.
     */
    public function stores(Request $request)
    {
        $mr = $this->mr($request);

        $stores = User::where('role', 'retailer')
            ->where('is_active', true)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->input('search'));
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                      ->orWhere('company_name', 'like', "%{$term}%")
                      ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderByRaw('CASE WHEN mr_id = ? THEN 0 ELSE 1 END', [$mr->id])
            ->orderBy('company_name')
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'company_name', 'phone', 'address', 'dl_number', 'gst_number', 'mr_id'])
            ->each(fn ($store) => $store->setAttribute('is_mine', $store->mr_id === $mr->id));

        return response()->json($stores);
    }

    /**
     * Place an order on behalf of a medical store: either an existing store (retailer_id)
     * or any store typed by name (store_name).
     */
    public function placeOrder(Request $request, OrderBuilder $builder)
    {
        $mr = $this->mr($request);

        $request->validate([
            'retailer_id' => 'nullable|integer|required_without:store_name',
            'store_name' => 'nullable|string|max:255|required_without:retailer_id',
            'store_phone' => 'nullable|string|max:20',
            'cart' => 'required|array|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        $store = null;
        if ($request->filled('retailer_id')) {
            $store = User::where('role', 'retailer')
                ->where('is_active', true)
                ->find($request->input('retailer_id'));

            if (!$store) {
                return response()->json(['message' => 'Medical store not found.'], 404);
            }
        }

        $storeName = $store
            ? ($store->company_name ?: $store->name)
            : trim($request->input('store_name'));
        $storePhone = $store ? $store->phone : $request->input('store_phone');

        $built = $builder->build($request->input('cart'));

        $order = Order::create([
            'user_id' => $store?->id,
            'placed_by_id' => $mr->id,
            'customer_name' => $storeName,
            'phone' => $storePhone ?: $mr->phone,
            'cart' => $built['cart'],
            'total' => $built['total'],
            'status' => 'Pending',
            'notes' => trim("Placed by MR {$mr->name}. " . $request->input('notes', '')),
        ]);

        return response()->json([
            'message' => "Order #{$order->id} placed for {$order->customer_name}",
            'order' => $order,
        ], 201);
    }

    /**
     * Orders this MR has placed.
     */
    public function orders(Request $request)
    {
        $mr = $this->mr($request);

        $orders = Order::with('user:id,name,company_name,phone')
            ->where('placed_by_id', $mr->id)
            ->latest()
            ->paginate(15);

        return response()->json($orders);
    }
}
