<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ProductController extends Controller
{
    private string $storagePath = 'app/products.json';

    public function index(): View
    {
        return view('products.index');
    }

    public function list(): JsonResponse
    {
        $items = $this->readItems();

        return response()->json([
            'items' => $items,
            'sum_total_value' => $this->sumTotalValue($items),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity_in_stock' => ['required', 'integer', 'min:0'],
            'price_per_item' => ['required', 'numeric', 'min:0'],
        ]);

        $items = $this->readItems();
        $now = Carbon::now()->toIso8601String();

        $items[] = [
            'id' => (string) str()->uuid(),
            'product_name' => $validated['product_name'],
            'quantity_in_stock' => (int) $validated['quantity_in_stock'],
            'price_per_item' => (float) $validated['price_per_item'],
            'datetime_submitted' => $now,
        ];

        $this->writeItems($items);

        return response()->json([
            'message' => 'Product created successfully.',
            'items' => $items,
            'sum_total_value' => $this->sumTotalValue($items),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity_in_stock' => ['required', 'integer', 'min:0'],
            'price_per_item' => ['required', 'numeric', 'min:0'],
        ]);

        $items = $this->readItems();
        $targetIndex = null;

        foreach ($items as $index => $item) {
            if (($item['id'] ?? '') === $id) {
                $targetIndex = $index;
                break;
            }
        }

        if ($targetIndex === null) {
            return response()->json([
                'message' => 'Product not found.',
            ], 404);
        }

        $items[$targetIndex]['product_name'] = $validated['product_name'];
        $items[$targetIndex]['quantity_in_stock'] = (int) $validated['quantity_in_stock'];
        $items[$targetIndex]['price_per_item'] = (float) $validated['price_per_item'];

        $this->writeItems($items);

        return response()->json([
            'message' => 'Product updated successfully.',
            'items' => $items,
            'sum_total_value' => $this->sumTotalValue($items),
        ]);
    }

  
}
