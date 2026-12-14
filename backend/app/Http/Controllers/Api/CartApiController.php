<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartApiController extends Controller
{
    public function __construct(
        private CartService $cartService
    ) {}

    public function index(Request $request)
    {
        return response()->json($this->cartService->getCart($request->user()->id));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id'         => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'quantity'           => 'required|integer|min:1',
            'size'               => 'nullable|string',
            'color'              => 'nullable|string',
        ]);

        $cart = $this->cartService->addItem(
            userId: $request->user()->id,
            productId: $validated['product_id'],
            quantity: $validated['quantity'],
            size: $validated['size'] ?? null,
            color: $validated['color'] ?? null,
            variantId: $validated['product_variant_id'] ?? null
        );

        return response()->json($cart);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer',
        ]);

        $cart = $this->cartService->updateQuantity(
            userId: $request->user()->id,
            cartItemId: (int) $id,
            quantity: (int) $validated['quantity']
        );

        return response()->json($cart);
    }

    public function destroy(Request $request, $id)
    {
        $cart = $this->cartService->removeItem(
            userId: $request->user()->id,
            cartItemId: (int) $id
        );

        return response()->json($cart);
    }

    public function clear(Request $request)
    {
        $this->cartService->clearCart($request->user()->id);
        return response()->json(['message' => 'Keranjang berhasil dikosongkan.']);
    }
}
