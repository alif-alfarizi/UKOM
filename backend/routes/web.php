<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminShippingController;
use Illuminate\Support\Facades\Route;

// Redirect root ke admin
Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Web Storefront Pelanggan / Katalog
Route::get('/store', function () {
    $query = \App\Models\Product::active()
        ->with(['categoryRelation', 'brandRelation', 'images', 'variants']);

    if (request()->filled('category')) {
        $query->whereHas('categoryRelation', function ($categoryQuery) {
            $categoryQuery->where('slug', request('category'))
                ->orWhere('name', 'like', '%' . request('category') . '%');
        });
    }

    if (request()->filled('brand')) {
        $query->where('brand', request('brand'));
    }

    if (request()->filled('q')) {
        $search = request('q');
        $query->where(function ($productQuery) use ($search) {
            $productQuery->where('name', 'like', '%' . $search . '%')
                ->orWhere('brand', 'like', '%' . $search . '%')
                ->orWhere('description', 'like', '%' . $search . '%');
        });
    }

    switch (request('sort')) {
        case 'price_asc':
            $query->orderByRaw('COALESCE(sale_price, price) ASC');
            break;
        case 'price_desc':
            $query->orderByRaw('COALESCE(sale_price, price) DESC');
            break;
        case 'newest':
            $query->orderByDesc('is_new')->latest();
            break;
        default:
            $query->latest();
            break;
    }

    $products = $query->paginate(24)->withQueryString();
    $categories = \App\Models\Category::where('is_active', true)->orderBy('sort_order')->get();
    $brands = \App\Models\Product::active()->distinct()->orderBy('brand')->pluck('brand');

    return view('welcome', compact('products', 'categories', 'brands'));
})->name('store.index');

Route::get('/store/products/{id}', function ($id) {
    $product = \App\Models\Product::active()
        ->with(['categoryRelation', 'brandRelation', 'images', 'variants', 'reviews'])
        ->where(function ($query) use ($id) {
            $query->where('id', $id)->orWhere('slug', $id);
        })
        ->firstOrFail();

    return view('store.product-detail', compact('product'));
})->name('store.products.show');

Route::get('/katalog', function () {
    return redirect()->route('store.index');
});

// Halaman callback setelah pembayaran Midtrans selesai (dideteksi oleh WebView Android)
Route::get('/payment/finish', function () {
    return view('payment.finish');
})->name('payment.finish');

// Admin Auth Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Admin Protected Area
    Route::middleware(['admin'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Products Management
        Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'destroyImage'])
            ->name('products.images.destroy');
        Route::resource('products', AdminProductController::class)->except(['show']);

        // Categories Management
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // Orders Management
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');

        // Payments Management
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{id}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

        // Shipping Management
        Route::get('/shipping', [AdminShippingController::class, 'index'])->name('shipping.index');
        Route::put('/shipping/{id}', [AdminShippingController::class, 'update'])->name('shipping.update');

        // Customers Management
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{id}', [AdminCustomerController::class, 'show'])->name('customers.show');

        // Admin Profile & Settings
        Route::get('/profile', [AdminProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
    });
});
