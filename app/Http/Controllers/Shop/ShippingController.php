<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(
        private readonly ShippingService $shipping,
    ) {}

    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $results = $this->shipping->searchDestination(
            $validated['q'],
            (int) ($validated['limit'] ?? 10),
        );

        return response()->json([
            'data' => $results,
        ]);
    }

    public function cost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'string', 'max:50'],
            'weight_gram' => ['required_without:items', 'integer', 'min:1', 'max:1000000'],
            'items' => ['required_without:weight_gram', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:100'],
            'couriers' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9:]+$/i'],
        ]);

        $weightGram = isset($validated['items'])
            ? $this->calculateItemsWeight($validated['items'])
            : (int) $validated['weight_gram'];

        $result = $this->shipping->cost(
            $validated['destination_id'],
            $weightGram,
            $validated['couriers'] ?? null,
        );

        return response()->json([
            'origin_destination_id' => $this->shipping->originDestinationId(),
            'destination_id' => $validated['destination_id'],
            'weight_gram' => $weightGram,
            'fallback' => $result['fallback'],
            'message' => $result['message'],
            'services' => $result['services'],
        ]);
    }

    /**
     * @param  array<int, array{product_id: int|string, qty: int|string}>  $items
     */
    private function calculateItemsWeight(array $items): int
    {
        $products = Product::query()
            ->whereIn('id', array_column($items, 'product_id'))
            ->get()
            ->keyBy('id');

        $payload = [];
        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);
            if ($product !== null) {
                $payload[] = [
                    'product' => $product,
                    'qty' => (int) $item['qty'],
                ];
            }
        }

        return $this->shipping->calculateWeight($payload);
    }
}

