<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderBuilder;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('user_id', $user->id)
                       ->latest()
                       ->paginate(15);

        return response()->json($orders);
    }

    public function store(Request $request, OrderBuilder $builder)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'cart' => 'required|array|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Prices, units and totals are always recomputed on the server; any
        // price/total sent by the client is ignored.
        $built = $builder->build($request->input('cart'));

        $order = Order::create([
            'user_id' => $request->user()->id,
            'customer_name' => $request->customer_name,
            'phone' => $request->phone,
            'cart' => $built['cart'],
            'total' => $built['total'],
            'status' => 'Pending',
            'notes' => $request->input('notes'),
        ]);

        return response()->json([
            'message' => 'Order placed successfully',
            'order' => $order
        ], 201);
    }

    public function show($id, Request $request)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);
        return response()->json($order);
    }
}
