<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shipping_name'          => 'required|string|max:255',
            'address'                => 'required|string',
            'city'                   => 'required|string',
            'province'               => 'nullable|string',
            'postal_code'            => 'nullable|string',
            'phone'                  => 'required|string|min:8',
            'payment_method'         => 'required|in:transfer,va,qris,ewallet,cod,online',
            'courier'                => 'nullable|string',
            'shipping_cost'          => 'nullable|integer|min:0',
            'notes'                  => 'nullable|string',
            'direct_item'            => 'nullable|array',
            'direct_item.product_id' => 'required_with:direct_item|exists:products,id',
            'direct_item.product_variant_id' => 'nullable|exists:product_variants,id',
            'direct_item.quantity'   => 'required_with:direct_item|integer|min:1',
            'direct_item.size'       => 'nullable|string',
            'direct_item.color'      => 'nullable|string',
        ]);

        $order = $this->orderService->createOrder($request->user(), $validated);

        return response()->json(['data' => $order], 201);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $perPage = (int) $request->get('per_page', 10);
        $status = $request->get('status');

        $paginator = $this->orderService->getUserOrders($user, $perPage, $status);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, $id)
    {
        $order = $this->orderService->getUserOrderDetail($request->user(), (int) $id);

        return response()->json(['data' => $order]);
    }

    public function cancel(Request $request, $id)
    {
        $order = Order::where('id', $id)->firstOrFail();
        $this->orderService->cancelOrder($order, $request->user());

        return response()->json(['message' => 'Pesanan berhasil dibatalkan.']);
    }
}
