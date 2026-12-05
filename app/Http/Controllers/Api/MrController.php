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
     * Stores assigned to this MR.
     */
    public function stores(Request $request)
    {
        $mr = $this->mr($request);

        $stores = User::where('role', 'retailer')
            ->where('mr_id', $mr->id)
            ->where('is_active', true)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->input('search'));
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                      ->orWhere('company_name', 'like', "%{$term}%")
                      ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderBy('company_name')
            ->orderBy('name')
            ->get(['id', 'name', 'company_name', 'phone', 'address', 'dl_number', 'gst_number']);

        return response()->json($stores);
    }

    /**
     * Place an order for one of the MR's stores.
     */
    public function placeOrder(Request $request, OrderBuilder $builder)
    {
        $mr = $this->mr($request);

        $request->validate([
            'retailer_id' => 'required|integer',
            'cart' => 'required|array|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        $store = User::where('role', 'retailer')
            ->where('mr_id', $mr->id)
            ->where('is_active', true)
            ->find($request->input('retailer_id'));

        if (!$store) {
            return response()->json(['message' => 'This store is not assigned to you.'], 403);
        }

        $built = $builder->build($request->input('cart'));

        $order = Order::create([
            'user_id' => $store->id,
            'placed_by_id' => $mr->id,
            'customer_name' => $store->company_name ?: $store->name,
            'phone' => $store->phone ?: $mr->phone,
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
