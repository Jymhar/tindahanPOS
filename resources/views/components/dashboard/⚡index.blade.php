<?php

use App\Models\Product;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function stats(): array
    {
        return [
            'total' => Product::where('is_active', true)->count(),
            'low' => Product::where('is_active', true)->lowStock()->count(),
            'out' => Product::where('is_active', true)->outOfStock()->count(),
        ];
    }

    /**
     * Products that need attention: out of stock first, then the lowest stock.
     */
    #[Computed]
    public function attention()
    {
        return Product::query()
            ->with('category')
            ->where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->limit(8)
            ->get();
    }
};
?>

<div>
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $tones = ['bg-forest-100 text-forest-800', 'bg-gold-100 text-gold-700', 'bg-brick-100 text-brick-700', 'bg-mist-200 text-forest-900'];
    @endphp

    <x-page-header :title="$greeting.', '.auth()->user()->name.'!'" :subtitle="now()->format('l, F j, Y')">
        <x-slot:actions>
            <a href="{{ route('pos') }}" wire:navigate class="btn btn-primary text-xl">
                <x-icon name="shopping-cart" class="size-6" /> Open Point of Sale
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="mb-8 grid grid-cols-3 gap-2 sm:gap-4">
        <x-stat icon="package" label="Products for sale" :value="$this->stats['total']" />
        <x-stat tone="low" icon="triangle-alert" label="Running low" :value="$this->stats['low']" />
        <x-stat tone="out" icon="circle-x" label="Out of stock" :value="$this->stats['out']" />
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center gap-3 border-b border-mist-200 bg-cream-100 px-5 py-4">
                <x-icon name="triangle-alert" class="size-6 text-gold-700" />
                <h2 class="font-display text-2xl font-bold text-forest-900">Please restock soon</h2>
            </div>

            @forelse ($this->attention as $product)
                <div wire:key="attention-{{ $product->id }}"
                    class="flex flex-wrap items-center gap-3 border-t border-mist-200 px-5 py-3 first:border-t-0">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl font-display text-lg font-bold {{ $tones[($product->category_id ?? 0) % 4] }}">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-lg font-semibold leading-tight">{{ $product->name }}</div>
                        <div class="text-base text-ink/65">{{ $product->category?->name ?? 'No category' }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-lg tabular-nums text-ink/75"><b class="text-xl text-ink">{{ $product->stock_quantity }}</b> left</span>
                        <x-stock-badge :product="$product" />
                    </div>
                </div>
            @empty
                <div class="flex items-center gap-3 px-5 py-8 text-lg text-forest-800">
                    <span class="grid size-12 place-items-center rounded-xl bg-forest-100"><x-icon name="circle-check" class="size-7 text-forest-600" /></span>
                    <span class="font-semibold">Everything is well stocked.</span>
                </div>
            @endforelse
        </section>

        <aside class="space-y-6">
            <section class="card border-2 border-dashed border-gold-400 p-5">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-icon name="receipt" class="size-6" /></span>
                    <h2 class="font-display text-xl font-bold text-forest-900">Today's sales</h2>
                </div>
                <p class="mt-3 text-lg text-ink/70">Sales totals, best sellers and recent sales will show here once the register is ready.</p>
            </section>

            @if (auth()->user()->isOwner())
                <section class="card p-5">
                    <h2 class="font-display text-xl font-bold text-forest-900">Quick links</h2>
                    <div class="mt-3 grid gap-2">
                        <a href="{{ route('products.index') }}" wire:navigate class="btn btn-secondary justify-start">
                            <x-icon name="package" class="size-6" /> Products
                        </a>
                        <a href="{{ route('categories.index') }}" wire:navigate class="btn btn-secondary justify-start">
                            <x-icon name="tags" class="size-6" /> Categories
                        </a>
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
