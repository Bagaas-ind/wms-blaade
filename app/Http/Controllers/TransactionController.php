<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $query = Transaction::query()->with(['product', 'user']);

        if (!empty($filters['search'])) {
            $search = trim(trim($filters['search']));

            $query->where(function ($builder) use ($search) {
                $builder->where('note', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('date', '<=', $filters['end_date']);
        }

        return Inertia::render('Transactions/Index', [
            'transactions' => $query->orderByDesc('date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('Transactions/Create', [
            'products' => Product::query()
                ->select(['id', 'sku', 'name', 'stock'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated) {
            // Lock the product row so concurrent outbound requests cannot overspend stock.
            $product = Product::query()
                ->whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['type'] === 'out' && $product->stock < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok tersedia: {$product->stock}.",
                ]);
            }

            Transaction::create([
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'date' => $validated['date'],
                'note' => $validated['note'] ?? null,
            ]);

            $delta = $validated['type'] === 'in'
                ? $validated['quantity']
                : -$validated['quantity'];

            $product->update(['stock' => $product->stock + $delta]);
        }, attempts: 3);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil disimpan dan stok telah diperbarui.');
    }
}
