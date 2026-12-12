<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    // Filters and sorting
    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'active';   // active | low | out | inactive | all

    public string $sortField = 'name';

    public string $sortDirection = 'asc';

    // Add / edit form
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $barcode = '';

    public string $categoryId = '';

    public string $costPrice = '';

    public string $sellingPrice = '';

    public string $stockQuantity = '0';

    public string $lowStockThreshold = '5';

    public string $unit = 'piece';

    public string $description = '';

    /** Only these columns may be used for sorting. */
    private const SORTABLE = ['name', 'selling_price', 'stock_quantity'];

    // ------------------------------------------------------------------
    // Data for the page
    // ------------------------------------------------------------------

    #[Computed]
    public function products()
    {
        $sortField = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'name';
        $sortDirection = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        return Product::query()
            ->with('category')
            ->when($this->search !== '', function ($query) {
                $term = '%'.addcslashes($this->search, '%_\\').'%';

                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('barcode', 'like', $term);
                });
            })
            ->when($this->categoryFilter === 'none', fn ($query) => $query->whereNull('category_id'))
            ->when(
                $this->categoryFilter !== '' && $this->categoryFilter !== 'none',
                fn ($query) => $query->where('category_id', (int) $this->categoryFilter),
            )
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->statusFilter === 'low', fn ($query) => $query->where('is_active', true)->lowStock())
            ->when($this->statusFilter === 'out', fn ($query) => $query->where('is_active', true)->outOfStock())
            ->orderBy($sortField, $sortDirection)
            ->orderBy('id')
            ->paginate(15);
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total' => Product::where('is_active', true)->count(),
            'low' => Product::where('is_active', true)->lowStock()->count(),
            'out' => Product::where('is_active', true)->outOfStock()->count(),
        ];
    }

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }

    // ------------------------------------------------------------------
    // Filters and sorting
    // ------------------------------------------------------------------

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function showStatus(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    // ------------------------------------------------------------------
    // Add / edit / turn on and off
    // ------------------------------------------------------------------

    protected function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403);
    }

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($this->editingId)],
            'categoryId' => ['nullable', 'exists:categories,id'],
            'costPrice' => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'sellingPrice' => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'stockQuantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'lowStockThreshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        // Stock of an existing product is changed on the Inventory page, so that
        // every change is recorded. Here it can only be set when adding a product.
        if ($this->editingId) {
            unset($rules['stockQuantity']);
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Please type the product name.',
            'barcode.unique' => 'This barcode is already used by another product.',
            'costPrice.required' => 'Please type what you paid for it (cost price). Type 0 if you do not know.',
            'sellingPrice.required' => 'Please type the selling price.',
            'stockQuantity.required' => 'Please type how many you have now. Type 0 if none.',
            'lowStockThreshold.required' => 'Please type the low-stock alert number. Type 0 for no alert.',
            'unit.required' => 'Please type the unit, for example piece or sachet.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'product name',
            'categoryId' => 'category',
            'costPrice' => 'cost price',
            'sellingPrice' => 'selling price',
            'stockQuantity' => 'stock',
            'lowStockThreshold' => 'low-stock alert number',
        ];
    }

    public function create(): void
    {
        $this->authorizeOwner();
        $this->closeForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeOwner();

        $product = Product::findOrFail($id);

        $this->closeForm();
        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->barcode = $product->barcode ?? '';
        $this->categoryId = $product->category_id ? (string) $product->category_id : '';
        $this->costPrice = (string) $product->cost_price;
        $this->sellingPrice = (string) $product->selling_price;
        $this->stockQuantity = (string) $product->stock_quantity;
        $this->lowStockThreshold = (string) $product->low_stock_threshold;
        $this->unit = $product->unit;
        $this->description = $product->description ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeOwner();

        $this->name = trim($this->name);
        $this->barcode = trim($this->barcode);
        $this->unit = trim($this->unit);
        $this->description = trim($this->description);

        $this->validate();

        $data = [
            'category_id' => filled($this->categoryId) ? (int) $this->categoryId : null,
            'name' => $this->name,
            // An empty barcode is stored as NULL so many products can have none.
            'barcode' => $this->barcode !== '' ? $this->barcode : null,
            'cost_price' => $this->costPrice,
            'selling_price' => $this->sellingPrice,
            'low_stock_threshold' => (int) $this->lowStockThreshold,
            'unit' => $this->unit,
            'description' => $this->description !== '' ? $this->description : null,
        ];

        if ($this->editingId) {
            Product::findOrFail($this->editingId)->update($data);
            $message = "{$this->name} was updated.";
        } else {
            Product::create($data + ['stock_quantity' => (int) $this->stockQuantity]);
            $message = "{$this->name} was added.";
        }

        $this->closeForm();
        session()->flash('status', $message);
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeOwner();

        $product = Product::findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);

        session()->flash('status', $product->is_active
            ? "{$product->name} is turned on again."
            : "{$product->name} is turned off. It will not be sold until you turn it on again.");
    }

    public function closeForm(): void
    {
        $this->reset([
            'showForm', 'editingId', 'name', 'barcode', 'categoryId', 'costPrice',
            'sellingPrice', 'stockQuantity', 'lowStockThreshold', 'unit', 'description',
        ]);
        $this->resetValidation();
    }
};
?>

<div>
    @php
        $sortIcon = fn (string $field) => $sortField === $field
            ? ($sortDirection === 'asc' ? 'chevron-up' : 'chevron-down')
            : 'chevrons-up-down';
        $tones = ['bg-forest-100 text-forest-800', 'bg-gold-100 text-gold-700', 'bg-brick-100 text-brick-700', 'bg-mist-200 text-forest-900'];
    @endphp

    <x-page-header title="Products" subtitle="Everything you sell in the store.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary">
                <x-icon name="plus" class="size-6" /> Add Product
            </button>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    {{-- Summary cards (press one to see those products) --}}
    <div class="mb-6 grid grid-cols-3 gap-2 sm:gap-4">
        <x-stat tag="button" type="button" wire:click="showStatus('active')" :active="$statusFilter === 'active'"
            icon="package" label="Products for sale" :value="$this->stats['total']"
            class="cursor-pointer hover:border-forest-400" />
        <x-stat tag="button" type="button" wire:click="showStatus('low')" :active="$statusFilter === 'low'"
            tone="low" icon="triangle-alert" label="Running low" :value="$this->stats['low']"
            class="cursor-pointer hover:border-gold-400" />
        <x-stat tag="button" type="button" wire:click="showStatus('out')" :active="$statusFilter === 'out'"
            tone="out" icon="circle-x" label="Out of stock" :value="$this->stats['out']"
            class="cursor-pointer hover:border-brick-600" />
    </div>

    {{-- Search and filters --}}
    <div class="card mb-5 grid gap-3 p-3 md:grid-cols-[2fr_1fr_1fr]">
        <div class="relative">
            <label for="search" class="sr-only">Search by name or barcode</label>
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-6 -translate-y-1/2 text-forest-600" />
            <input id="search" type="search" wire:model.live.debounce.300ms="search"
                placeholder="Search by name or barcode" class="input pl-12">
        </div>

        <div>
            <label for="categoryFilter" class="sr-only">Category</label>
            <select id="categoryFilter" wire:model.live="categoryFilter" class="input">
                <option value="">All categories</option>
                @foreach ($this->categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
                <option value="none">No category</option>
            </select>
        </div>

        <div>
            <label for="statusFilter" class="sr-only">Show</label>
            <select id="statusFilter" wire:model.live="statusFilter" class="input">
                <option value="active">For sale</option>
                <option value="low">Running low</option>
                <option value="out">Out of stock</option>
                <option value="inactive">Turned off</option>
                <option value="all">All products</option>
            </select>
        </div>
    </div>

    {{-- Product table --}}
    <div class="card overflow-hidden">
        <table class="data-table">
            <thead>
                <tr>
                    <th>
                        <button type="button" wire:click="sortBy('name')" class="flex cursor-pointer items-center gap-1 font-bold">
                            Product <x-icon :name="$sortIcon('name')" class="size-4" />
                        </button>
                    </th>
                    <th>
                        <button type="button" wire:click="sortBy('selling_price')" class="flex cursor-pointer items-center gap-1 font-bold">
                            Price <x-icon :name="$sortIcon('selling_price')" class="size-4" />
                        </button>
                    </th>
                    <th>
                        <button type="button" wire:click="sortBy('stock_quantity')" class="flex cursor-pointer items-center gap-1 font-bold">
                            In stock <x-icon :name="$sortIcon('stock_quantity')" class="size-4" />
                        </button>
                    </th>
                    <th class="text-right"><span class="sr-only">What to do</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->products as $product)
                    <tr wire:key="product-{{ $product->id }}" class="{{ $product->is_active ? '' : 'bg-mist-50 text-ink/70' }}">
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl font-display text-lg font-bold {{ $product->is_active ? $tones[($product->category_id ?? 0) % 4] : 'bg-mist-200 text-ink/50' }}">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-lg font-semibold leading-tight">{{ $product->name }}</div>
                                    <div class="text-base text-ink/65">{{ $product->category?->name ?? 'No category' }}</div>
                                    @if ($product->barcode)
                                        <div class="mt-0.5 flex items-center gap-1 text-base tabular-nums text-ink/65">
                                            <x-icon name="scan-barcode" class="size-4" /> {{ $product->barcode }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Price">
                            <x-money :amount="$product->selling_price" class="text-xl font-bold text-forest-900" />
                            <div class="whitespace-nowrap text-base text-ink/65">Cost <x-money :amount="$product->cost_price" /></div>
                        </td>
                        <td data-label="In stock">
                            <div class="mb-1">
                                <span class="text-xl font-bold tabular-nums">{{ number_format($product->stock_quantity) }}</span>
                                <span class="text-base text-ink/65">{{ \Illuminate\Support\Str::plural($product->unit, $product->stock_quantity) }}</span>
                            </div>
                            <x-stock-badge :product="$product" />
                        </td>
                        <td>
                            <div class="cell-actions">
                                <button type="button" wire:click="edit({{ $product->id }})" class="btn btn-secondary btn-sm">
                                    <x-icon name="pencil" /> Edit
                                </button>
                                @if ($product->is_active)
                                    <button type="button" wire:click="toggleActive({{ $product->id }})"
                                        wire:confirm="Turn off {{ $product->name }}? It will not be sold at the register until you turn it on again. Your sales records are not changed."
                                        class="btn btn-danger btn-sm">
                                        <x-icon name="eye-off" /> Turn off
                                    </button>
                                @else
                                    <button type="button" wire:click="toggleActive({{ $product->id }})" class="btn btn-secondary btn-sm">
                                        <x-icon name="rotate-ccw" /> Turn on
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center">
                            <span class="mx-auto grid size-14 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-icon name="package" class="size-7" /></span>
                            @if ($search !== '' || $categoryFilter !== '' || $statusFilter !== 'active')
                                <p class="mt-3 font-display text-xl font-bold text-forest-900">No products match</p>
                                <p class="text-lg text-ink/70">Try a different search, or choose "All products".</p>
                            @else
                                <p class="mt-3 font-display text-xl font-bold text-forest-900">No products yet</p>
                                <p class="text-lg text-ink/70">Press "Add Product" to add your first one.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($this->products->total() > 0)
        <p class="mt-3 px-1 text-base text-ink/70">Showing {{ $this->products->firstItem() }} to {{ $this->products->lastItem() }} of {{ $this->products->total() }} products</p>
    @endif

    {{ $this->products->links('pagination.saripos') }}

    {{-- Add / edit window --}}
    @if ($showForm)
        <div wire:key="product-form" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-forest-950/70 p-3 backdrop-blur-[2px] sm:p-8"
            @keydown.escape.window="$wire.closeForm()">
            <form wire:submit="save" x-data x-init="$nextTick(() => $refs.name.focus())" role="dialog" aria-modal="true"
                aria-labelledby="product-form-title"
                class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-pop sm:mt-4">

                <div class="flex items-center justify-between gap-4 bg-forest-800 px-6 py-4 text-cream-50">
                    <h2 id="product-form-title" class="font-display text-2xl font-bold">
                        {{ $editingId ? 'Edit Product' : 'Add Product' }}
                    </h2>
                    <button type="button" wire:click="closeForm" class="btn btn-secondary btn-sm" aria-label="Close this window">
                        <x-icon name="x" /> Close
                    </button>
                </div>

                <div class="space-y-5 p-6">
                    @if ($errors->any())
                        <div role="alert" class="flex items-start gap-3 rounded-xl border border-brick-200 border-l-8 border-l-brick-600 bg-brick-50 px-4 py-3 text-lg font-semibold text-brick-800">
                            <x-icon name="triangle-alert" class="mt-0.5 size-6 shrink-0" />
                            <span>Please check the red messages below.</span>
                        </div>
                    @endif

                    <x-field label="Product name" for="name" :error="$errors->first('name')">
                        <input id="name" x-ref="name" type="text" wire:model="name" maxlength="255" class="input"
                            placeholder="Example: Sardines in Tomato Sauce 155g">
                    </x-field>

                    <x-field label="Barcode (optional)" for="barcode" :error="$errors->first('barcode')"
                        hint="Scan the barcode on the package, or type it. Leave empty if the product has no barcode.">
                        <div class="relative">
                            <x-icon name="scan-barcode" class="pointer-events-none absolute left-4 top-1/2 size-6 -translate-y-1/2 text-forest-600" />
                            <input id="barcode" type="text" wire:model="barcode" maxlength="64"
                                autocomplete="off" @keydown.enter.prevent class="input pl-12">
                        </div>
                    </x-field>

                    <x-field label="Category" for="categoryId" :error="$errors->first('categoryId')">
                        <select id="categoryId" wire:model="categoryId" class="input">
                            <option value="">No category</option>
                            @foreach ($this->categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field label="Cost price (what you paid)" for="costPrice" :error="$errors->first('costPrice')">
                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg font-semibold text-forest-700">₱</span>
                                <input id="costPrice" type="number" step="0.01" min="0" inputmode="decimal"
                                    wire:model="costPrice" class="input pl-10 tabular-nums">
                            </div>
                        </x-field>

                        <x-field label="Selling price" for="sellingPrice" :error="$errors->first('sellingPrice')">
                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg font-semibold text-forest-700">₱</span>
                                <input id="sellingPrice" type="number" step="0.01" min="0" inputmode="decimal"
                                    wire:model="sellingPrice" class="input pl-10 tabular-nums">
                            </div>
                        </x-field>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        @if ($editingId)
                            <x-field label="In stock now" for="stockShown"
                                hint="To add stock or fix a count, use the Inventory page (coming soon).">
                                <div id="stockShown" class="input flex items-center bg-mist-100 font-bold tabular-nums">{{ $stockQuantity }}</div>
                            </x-field>
                        @else
                            <x-field label="How many do you have now?" for="stockQuantity" :error="$errors->first('stockQuantity')">
                                <input id="stockQuantity" type="number" step="1" min="0" inputmode="numeric"
                                    wire:model="stockQuantity" class="input tabular-nums">
                            </x-field>
                        @endif

                        <x-field label="Warn me when stock is this low" for="lowStockThreshold"
                            :error="$errors->first('lowStockThreshold')">
                            <input id="lowStockThreshold" type="number" step="1" min="0" inputmode="numeric"
                                wire:model="lowStockThreshold" class="input tabular-nums">
                        </x-field>
                    </div>

                    <x-field label="Unit" for="unit" :error="$errors->first('unit')"
                        hint="How you count it: piece, sachet, pack, bottle, can...">
                        <input id="unit" type="text" wire:model="unit" list="unit-choices" maxlength="30" class="input">
                        <datalist id="unit-choices">
                            @foreach (['piece', 'sachet', 'pack', 'bottle', 'can', 'box', 'bar', 'tube', 'cup', 'bundle'] as $choice)
                                <option value="{{ $choice }}"></option>
                            @endforeach
                        </datalist>
                    </x-field>

                    <x-field label="Notes (optional)" for="description" :error="$errors->first('description')">
                        <input id="description" type="text" wire:model="description" maxlength="1000" class="input">
                    </x-field>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-mist-200 bg-mist-50 px-6 py-4">
                    <button type="button" wire:click="closeForm" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="size-6" /> Save Product
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
