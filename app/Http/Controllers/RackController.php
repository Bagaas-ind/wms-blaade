<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use Illuminate\Http\JsonResponse;

class RackController extends Controller
{
    public function index(): JsonResponse
    {
        $bins = Bin::query()
            ->with(['rack.zone.warehouse'])
            ->withSum('products as total_stock', 'bin_product.quantity')
            ->orderBy('code')
            ->get();

        $data = $bins->map(function (Bin $bin): array {
            $currentStock = max(0, (int) ($bin->total_stock ?? 0));
            $capacity = max(0, (int) $bin->capacity);
            $percentage = $capacity > 0
                ? (int) round(($currentStock / $capacity) * 100)
                : 0;

            return [
                'id' => $bin->id,
                'code' => $bin->code,
                'capacity' => $capacity,
                'current_stock' => $currentStock,
                'status' => $capacity > 0 && $currentStock >= $capacity
                    ? 'Full'
                    : ($currentStock > 0 ? 'Partial' : 'Empty'),
                'percentage' => min(100, $percentage),
                'rack' => $bin->rack?->name,
                'zone' => $bin->rack?->zone?->name,
                'warehouse' => $bin->rack?->zone?->warehouse?->name,
            ];
        });

        return response()->json(['data' => $data]);
    }
}
