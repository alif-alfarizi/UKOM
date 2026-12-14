<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    private function formatPagination($paginator)
    {
        return [
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    public function index(Request $request)
    {
        $query = Product::active()->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('category_slug')) {
            $query->whereHas('categoryRelation', function ($categoryQuery) use ($request) {
                $categoryQuery->where('slug', $request->category_slug);
            });
        }

        if ($request->filled('brand')) {
            $query->where('brand', $request->brand);
        }

        if ($request->filled('min_price')) {
            $query->where(function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->whereNotNull('sale_price')->where('sale_price', '>=', $request->min_price);
                })->orWhere(function ($sub) use ($request) {
                    $sub->whereNull('sale_price')->where('price', '>=', $request->min_price);
                });
            });
        }

        if ($request->filled('max_price')) {
            $query->where(function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->whereNotNull('sale_price')->where('sale_price', '<=', $request->max_price);
                })->orWhere(function ($sub) use ($request) {
                    $sub->whereNull('sale_price')->where('price', '<=', $request->max_price);
                });
            });
        }

        if ($request->filled('field_type')) {
            $query->where('field_type', 'like', '%' . $request->field_type . '%');
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $sort = $request->get('sort', 'default');
        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw('COALESCE(sale_price, price) ASC');
                break;
            case 'price_desc':
                $query->orderByRaw('COALESCE(sale_price, price) DESC');
                break;
            case 'rating':
                $query->orderBy('rating', 'DESC');
                break;
            case 'newest':
                $query->orderBy('is_new', 'DESC')->latest();
                break;
            default:
                $query->orderBy('id', 'ASC');
                break;
        }

        $perPage = (int) $request->get('per_page', 12);
        $paginator = $query->paginate($perPage);

        return response()->json($this->formatPagination($paginator));
    }

    public function show($id)
    {
        $product = Product::with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->where('id', $id)
            ->orWhere('slug', $id)
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        return response()->json(['data' => $product]);
    }

    public function byCategory($id, Request $request)
    {
        $perPage = (int) $request->get('per_page', 12);
        $paginator = Product::active()
            ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->where('category_id', $id)
            ->paginate($perPage);

        return response()->json($this->formatPagination($paginator));
    }

    public function featured()
    {
        $products = Product::active()
            ->featured()
            ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->get();

        return response()->json([
            'data' => $products,
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $products->count(),
                'total' => $products->count(),
            ],
        ]);
    }

    public function newArrivals()
    {
        $products = Product::active()
            ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->where('is_new', true)
            ->get();

        return response()->json([
            'data' => $products,
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $products->count(),
                'total' => $products->count(),
            ],
        ]);
    }

    public function onSale()
    {
        $products = Product::active()
            ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->where(function ($q) {
                $q->whereNotNull('discount_price')->orWhereNotNull('sale_price');
            })
            ->get();

        return response()->json([
            'data' => $products,
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $products->count(),
                'total' => $products->count(),
            ],
        ]);
    }

    public function search($query, Request $request)
    {
        $perPage = (int) $request->get('per_page', 12);
        $paginator = Product::active()
            ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
            ->where(function ($sub) use ($query) {
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('brand', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->paginate($perPage);

        return response()->json($this->formatPagination($paginator));
    }
}
