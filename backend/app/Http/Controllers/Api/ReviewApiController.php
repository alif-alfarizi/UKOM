<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewApiController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $user = $request->user();

        $review = Review::create([
            'product_id' => $validated['product_id'],
            'user_id' => $user->id,
            'user_name' => $user->name,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        // Hitung ulang average rating & review_count produk
        $product = Product::find($validated['product_id']);
        if ($product) {
            $avg = (float) Review::where('product_id', $product->id)->avg('rating');
            $count = (int) Review::where('product_id', $product->id)->count();
            $product->update([
                'rating' => round($avg, 1),
                'review_count' => $count,
            ]);
        }

        return response()->json([
            'id' => $review->id,
            'user_name' => $review->user_name,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'created_at' => $review->created_at->format('Y-m-d H:i:s'),
        ], 201);
    }

    public function productReviews($productId)
    {
        $reviews = Review::where('product_id', $productId)->latest()->get();

        return response()->json([
            'data' => $reviews,
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $reviews->count(),
                'total' => $reviews->count(),
            ],
        ]);
    }
}
