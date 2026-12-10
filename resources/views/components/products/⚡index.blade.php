<?php

use App\Models\Product;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    public function with(): array
    {
        return [
            'products' => Product::with('category')
                ->where(function ($query) {
                    $query->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('barcode', 'like', '%' . $this->search . '%');
                })
                ->latest()
                ->get(),
        ];
    }
};
?>

<div class="p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
            Product Management
        </h1>
        <p class="text-gray-500">
            Manage your store products and inventory.
        </p>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Total Products</p>
            <p class="mt-2 text-3xl font-bold">
                {{ $products->count() }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Low Stock Products</p>
            <p class="mt-2 text-3xl font-bold text-orange-500">
                {{ $products->where('stock_quantity', '<=', 5)->count() }}
            </p>
        </div>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row">
            <h2 class="text-lg font-semibold">Product List</h2>

            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search product or barcode..."
                class="rounded-lg border border-gray-300 px-4 py-2">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Category</th>
                        <th class="p-3">Selling Price</th>
                        <th class="p-3">Stock</th>
                        <th class="p-3">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                    <tr class="border-b">
                        <td class="p-3 font-medium">
                            {{ $product->name }}
                        </td>

                        <td class="p-3">
                            {{ $product->category?->name ?? 'Uncategorized' }}
                        </td>

                        <td class="p-3">
                            ₱{{ number_format($product->selling_price, 2) }}
                        </td>

                        <td class="p-3">
                            {{ $product->stock_quantity }}
                            {{ $product->unit }}
                        </td>

                        <td class="p-3">
                            @if ($product->stock_quantity <= $product->low_stock_threshold)
                                <span class="text-orange-600">
                                    Low Stock
                                </span>
                                @else
                                <span class="text-green-600">
                                    In Stock
                                </span>
                                @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-gray-500">
                            No products found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>