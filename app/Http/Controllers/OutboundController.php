<?php

namespace App\Http\Controllers;

use App\Models\OutboundRequest;
use Illuminate\Http\JsonResponse;

class OutboundController extends Controller
{
    public function generatePickingList(int $id): JsonResponse
    {
        $outbound = OutboundRequest::query()
            ->with(['items.product.bins.rack.zone'])
            ->findOrFail($id);

        $pickingList = [];
        $unavailable = [];

        foreach ($outbound->items as $item) {
            $remaining = (int) $item->quantity;

            $bins = $item->product->bins
                ->filter(fn ($bin) => (int) $bin->pivot->quantity > 0)
                ->sortBy(fn ($bin) => sprintf(
                    '%010d-%010d',
                    $bin->rack?->sequence ?? 0,
                    $bin->id
                ));

            foreach ($bins as $bin) {
                if ($remaining <= 0) {
                    break;
                }

                $available = (int) $bin->pivot->quantity;
                $picked = min($remaining, $available);

                $pickingList[] = [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'quantity' => $picked,
                    'zone' => $bin->rack?->zone?->name,
                    'rack' => $bin->rack?->name,
                    'bin_code' => $bin->code,
                    'rack_sequence' => $bin->rack?->sequence ?? 0,
                ];

                $remaining -= $picked;
            }

            if ($remaining > 0) {
                $unavailable[] = [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'requested' => (int) $item->quantity,
                    'available_in_bins' => (int) $item->product->bins->sum(
                        fn ($bin) => max(0, (int) $bin->pivot->quantity)
                    ),
                    'shortage' => $remaining,
                ];
            }
        }

        if ($unavailable !== []) {
            return response()->json([
                'message' => 'Stok pada lokasi penyimpanan tidak mencukupi untuk membuat picking list lengkap.',
                'unavailable' => $unavailable,
            ], 422);
        }

        usort($pickingList, function (array $a, array $b): int {
            return [$a['rack_sequence'], $a['zone'], $a['rack'], $a['bin_code']]
                <=> [$b['rack_sequence'], $b['zone'], $b['rack'], $b['bin_code']];
        });

        return response()->json([
            'reference' => $outbound->reference,
            'status' => $outbound->status,
            'data' => $pickingList,
        ]);
    }
}
