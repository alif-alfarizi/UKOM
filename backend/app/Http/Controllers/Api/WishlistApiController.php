<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = Wishlist::with(['product.categoryRelation'])
            ->where('user_id', $user->id)
            ->get();

        $formatted = $items->map(fn($w) => $w->toResponseArray())->values();

        return response()->json([
            'data' => $formatted,
            'count' => $formatted->count(),
        ]);
    }

    public function toggle(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $user = $request->user();
        $productId = (int) $validated['product_id'];

        $existing = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'message' => 'Dihapus dari wishlist',
                'in_wishlist' => false,
                'data' => null,
            ]);
        } else {
            $wishlist = Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId,
            ]);
            $wishlist->load('product.categoryRelation');

            return response()->json([
                'message' => 'Ditambahkan ke wishlist',
                'in_wishlist' => true,
                'data' => $wishlist->toResponseArray(),
            ]);
        }
    }

    public function destroy(Request $request, $productId)
    {
        $user = $request->user();
        Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->delete();

        return response()->json(['message' => 'Produk dihapus dari wishlist.']);
    }
}
