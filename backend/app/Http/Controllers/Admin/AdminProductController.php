<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('categoryRelation');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('colors', 'like', "%{$q}%");
            });
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->where('stock', '<=', 10);
            } elseif ($request->stock_status === 'out') {
                $query->where('stock', '<=', 0);
            }
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::where('type', 'shoes')
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('type', 'shoes')
            ->orderBy('sort_order')
            ->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    if (!Category::where('id', $value)->where('type', 'shoes')->exists()) {
                        $fail('Kategori produk harus kategori sepatu.');
                    }
                },
            ],
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'sale_price' => 'nullable|integer|lt:price',
            'stock' => 'required|integer|min:0',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|max:3072',
            'image_files' => 'nullable|array|max:10',
            'image_files.*' => 'image|max:3072',
            'sizes' => 'nullable|string', // comma separated string e.g. "39, 40, 41, 42" or "S, M, L"
            'colors' => 'nullable|string|max:100',
            'field_type' => 'nullable|string|max:100',
            'club_team' => 'nullable|string|max:100',
            'season' => 'nullable|string|max:50',
            'material' => 'nullable|string',
            'technology' => 'nullable|string',
            'weight' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'is_new' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ]);

        $weightGram = (int) ($validated['weight'] ?: 500);

        $imageUrl = $validated['image_url'] ?? null;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $galleryPaths = [];
        if ($request->hasFile('image_files')) {
            foreach ($request->file('image_files') as $index => $file) {
                $path = $file->store('products', 'public');
                $galleryPaths[] = asset('storage/' . $path);
            }
        }
        if (!$imageUrl && !empty($galleryPaths)) {
            $imageUrl = array_shift($galleryPaths);
        }

        $sizesArray = [];
        if (!empty($validated['sizes'])) {
            $sizesArray = array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))));
        }

        $discountPercent = 0;
        if (!empty($validated['sale_price']) && $validated['sale_price'] < $validated['price']) {
            $discountPercent = (int) round((($validated['price'] - $validated['sale_price']) / $validated['price']) * 100);
        }

        $slug = Str::slug($validated['name']);
        $uniqueSlug = $slug;
        $counter = 1;
        while (Product::where('slug', $uniqueSlug)->exists()) {
            $uniqueSlug = $slug . '-' . $counter++;
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $uniqueSlug,
            'sku' => 'SPT-' . strtoupper(Str::random(8)),
            'brand' => $validated['brand'],
            'price' => $validated['price'],
            'sale_price' => $validated['sale_price'] ?? null,
            'discount_price' => $validated['sale_price'] ?? null,
            'discount_percent' => $discountPercent,
            'image_url' => $imageUrl,
            'sizes' => $sizesArray,
            'stock' => $validated['stock'],
            'colors' => $validated['colors'] ?? null,
            'field_type' => $validated['field_type'] ?? null,
            'club_team' => $validated['club_team'] ?? null,
            'season' => $validated['season'] ?? null,
            'material' => $validated['material'] ?? null,
            'technology' => $validated['technology'] ?? null,
            'weight' => $weightGram,
            'weight_gram' => $weightGram,
            'description' => $validated['description'] ?? null,
            'is_new' => $request->boolean('is_new'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        foreach ($galleryPaths as $sortOrder => $galleryUrl) {
            ProductImage::create([
                'product_id' => $product->id,
                'image_url' => $galleryUrl,
                'sort_order' => $sortOrder + 1,
            ]);
        }

        $colorsList = !empty($validated['colors'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['colors']))))
            : ['Standar'];
        $sizesList = !empty($sizesArray) ? $sizesArray : ['All Size'];
        $variantCount = count($sizesList) * count($colorsList);
        $stockPerVariant = max(1, (int) round($product->stock / max(1, $variantCount)));

        foreach ($sizesList as $sz) {
            foreach ($colorsList as $col) {
                $variantSku = $this->generateVariantSku($product, $sz, $col);
                ProductVariant::create([
                    'product_id' => $product->id,
                    'size' => $sz,
                    'color' => $col,
                    'sku' => $variantSku,
                    'price_override' => null,
                    'stock' => $stockPerVariant,
                ]);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk baru berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::where('type', 'shoes')
            ->orderBy('sort_order')
            ->get();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    if (!Category::where('id', $value)->where('type', 'shoes')->exists()) {
                        $fail('Kategori produk harus kategori sepatu.');
                    }
                },
            ],
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'sale_price' => 'nullable|integer|lt:price',
            'stock' => 'required|integer|min:0',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|max:3072',
            'image_files' => 'nullable|array|max:10',
            'image_files.*' => 'image|max:3072',
            'delete_image_ids' => 'nullable|array',
            'delete_image_ids.*' => 'integer',
            'sizes' => 'nullable|string',
            'colors' => 'nullable|string|max:100',
            'field_type' => 'nullable|string|max:100',
            'club_team' => 'nullable|string|max:100',
            'season' => 'nullable|string|max:50',
            'material' => 'nullable|string',
            'technology' => 'nullable|string',
            'weight' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'is_new' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ]);

        $imageUrl = $validated['image_url'] ?? $product->image_url;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        if (!empty($validated['delete_image_ids'])) {
            $product->images()
                ->whereIn('id', $validated['delete_image_ids'])
                ->delete();
        }
        if ($request->hasFile('image_files')) {
            $nextSortOrder = (int) ($product->images()->max('sort_order') ?? 0) + 1;
            foreach ($request->file('image_files') as $file) {
                $path = $file->store('products', 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_url' => asset('storage/' . $path),
                    'sort_order' => $nextSortOrder++,
                ]);
            }
        }

        $sizesArray = [];
        if (!empty($validated['sizes'])) {
            $sizesArray = array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))));
        }

        $discountPercent = 0;
        if (!empty($validated['sale_price']) && $validated['sale_price'] < $validated['price']) {
            $discountPercent = (int) round((($validated['price'] - $validated['sale_price']) / $validated['price']) * 100);
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'brand' => $validated['brand'],
            'price' => $validated['price'],
            'sale_price' => $validated['sale_price'] ?? null,
            'discount_price' => $validated['sale_price'] ?? null,
            'discount_percent' => $discountPercent,
            'image_url' => $imageUrl,
            'sizes' => $sizesArray,
            'stock' => $validated['stock'],
            'colors' => $validated['colors'] ?? null,
            'field_type' => $validated['field_type'] ?? null,
            'club_team' => $validated['club_team'] ?? null,
            'season' => $validated['season'] ?? null,
            'material' => $validated['material'] ?? null,
            'technology' => $validated['technology'] ?? null,
            'weight' => (int) ($validated['weight'] ?: 500),
            'weight_gram' => (int) ($validated['weight'] ?: 500),
            'description' => $validated['description'] ?? null,
            'is_new' => $request->boolean('is_new'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $colorsList = !empty($validated['colors'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['colors']))))
            : ['Standar'];
        $sizesList = !empty($sizesArray) ? $sizesArray : ['All Size'];
        $variantCount = count($sizesList) * count($colorsList);
        $stockPerVariant = max(1, (int) round($product->stock / max(1, $variantCount)));

        foreach ($sizesList as $sz) {
            foreach ($colorsList as $col) {
                $variantSku = $this->generateVariantSku($product, $sz, $col);
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'size' => $sz,
                        'color' => $col,
                    ],
                    [
                        'sku' => $variantSku,
                        'stock' => $stockPerVariant,
                    ]
                );
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk ' . $product->name . ' berhasil diperbarui!');
    }

    public function destroyImage($productId, $imageId)
    {
        $image = ProductImage::where('product_id', $productId)
            ->where('id', $imageId)
            ->firstOrFail();

        $imageUrl = $image->image_url;
        $image->delete();

        if (str_contains($imageUrl, '/storage/products/')) {
            $relativePath = substr($imageUrl, strpos($imageUrl, '/storage/') + strlen('/storage/'));
            Storage::disk('public')->delete($relativePath);
        }

        return redirect()->back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    private function generateVariantSku(Product $product, string $size, string $color): string
    {
        $existingVariant = ProductVariant::where('product_id', $product->id)
            ->where('size', $size)
            ->where('color', $color)
            ->first();

        $baseSku = ($product->sku ?: 'SPT-' . $product->id)
            . '-' . Str::slug($size)
            . '-' . Str::slug($color);

        $candidate = $baseSku;
        $counter = 1;

        while (ProductVariant::where('sku', $candidate)
            ->when($existingVariant, fn ($query) => $query->where('id', '!=', $existingVariant->id))
            ->exists()) {
            $candidate = $baseSku . '-' . $counter++;
        }

        return $candidate;
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $name = $product->name;

        try {
            $product->delete();
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('admin.products.index')
                ->with('error', 'Produk tidak dapat dihapus saat ini. Tidak ada perubahan yang diterapkan; silakan coba lagi.');
        }

        return redirect()->route('admin.products.index')->with('success', "Produk '{$name}' berhasil dihapus.");
    }
}
