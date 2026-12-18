<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Transaction;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

Route::get('/dashboard', function () {
    $today = now();
    $startDate = $today->copy()->subDays(6)->toDateString();
    $endDate = $today->toDateString();
    $transactionCounts = Transaction::query()
        ->selectRaw('date, COUNT(*) as total')
        ->whereBetween('date', [$startDate, $endDate])
        ->groupBy('date')
        ->pluck('total', 'date');

    $weeklyTransactions = collect(range(6, 0))->map(function (int $daysAgo) use ($today, $transactionCounts) {
        $date = $today->copy()->subDays($daysAgo);

        return [
            'label' => $date->translatedFormat('D'),
            'total' => (int) $transactionCounts->get($date->toDateString(), 0),
        ];
    });

    return Inertia::render('Dashboard', [
        'totalProducts' => Product::query()->count(),
        'totalCategories' => Category::query()->count(),
        'totalSuppliers' => Supplier::query()->count(),
        'totalTransactions' => Transaction::query()->count(),
        'lowStockProducts' => Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'sku', 'name', 'stock', 'min_stock']),
        'weeklyTransactions' => $weeklyTransactions,
        'recentTransactions' => Transaction::query()
            ->with('product:id,sku,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get(),
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('categories', CategoryController::class);
    Route::resource('suppliers', SupplierController::class);
    Route::resource('products', ProductController::class);
    Route::resource('transactions', TransactionController::class)->except(['edit', 'update', 'destroy']);
});

require __DIR__.'/auth.php';
