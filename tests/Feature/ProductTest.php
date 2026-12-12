<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
});

/**
 * Fill in the add-product form with valid data (override any field).
 */
function fillProductForm($component, array $overrides = [])
{
    $values = array_merge([
        'name' => 'Sardines 155g',
        'barcode' => '',
        'categoryId' => '',
        'costPrice' => '18.00',
        'sellingPrice' => '22.00',
        'stockQuantity' => '24',
        'lowStockThreshold' => '8',
        'unit' => 'can',
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

// ---------------------------------------------------------------------
// Stock status (low / out of stock)
// ---------------------------------------------------------------------

test('stock status uses each product\'s own low-stock number', function () {
    $out = Product::factory()->make(['stock_quantity' => 0, 'low_stock_threshold' => 5]);
    $low = Product::factory()->make(['stock_quantity' => 5, 'low_stock_threshold' => 5]);
    $okForThisProduct = Product::factory()->make(['stock_quantity' => 6, 'low_stock_threshold' => 5]);
    $lowBecauseOfBiggerNumber = Product::factory()->make(['stock_quantity' => 20, 'low_stock_threshold' => 24]);

    expect($out->stock_status)->toBe('out')
        ->and($low->stock_status)->toBe('low')
        ->and($okForThisProduct->stock_status)->toBe('ok')
        ->and($lowBecauseOfBiggerNumber->stock_status)->toBe('low');
});

test('the low and out of stock scopes agree with the stock status', function () {
    Product::factory()->create(['name' => 'Plenty', 'stock_quantity' => 50]);
    Product::factory()->lowStock()->create(['name' => 'Few']);
    Product::factory()->outOfStock()->create(['name' => 'None']);

    expect(Product::lowStock()->pluck('name')->all())->toBe(['Few'])
        ->and(Product::outOfStock()->pluck('name')->all())->toBe(['None']);
});

// ---------------------------------------------------------------------
// Adding and editing
// ---------------------------------------------------------------------

test('the owner can add a product', function () {
    $category = Category::factory()->create();

    $component = Livewire::actingAs($this->owner)->test('products.index')->call('create');

    fillProductForm($component, ['categoryId' => (string) $category->id, 'barcode' => '4800000000017'])
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::where('name', 'Sardines 155g')->first();

    expect($product)->not->toBeNull()
        ->and($product->category_id)->toBe($category->id)
        ->and($product->barcode)->toBe('4800000000017')
        ->and($product->cost_price)->toBe('18.00')
        ->and($product->selling_price)->toBe('22.00')
        ->and($product->stock_quantity)->toBe(24)
        ->and($product->low_stock_threshold)->toBe(8)
        ->and($product->is_active)->toBeTrue();
});

test('required product fields are checked', function () {
    Livewire::actingAs($this->owner)->test('products.index')
        ->call('create')
        ->set('name', '')
        ->set('costPrice', '')
        ->set('sellingPrice', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required', 'costPrice' => 'required', 'sellingPrice' => 'required']);

    expect(Product::count())->toBe(0);
});

test('prices and stock must be sensible numbers', function () {
    $component = Livewire::actingAs($this->owner)->test('products.index')->call('create');

    fillProductForm($component, [
        'costPrice' => '-5',
        'sellingPrice' => 'abc',
        'stockQuantity' => '2.5',
    ])->call('save')
        ->assertHasErrors(['costPrice', 'sellingPrice', 'stockQuantity']);

    expect(Product::count())->toBe(0);
});

test('the owner can edit a product but stock is left alone', function () {
    $product = Product::factory()->create(['name' => 'Old Name', 'stock_quantity' => 10, 'selling_price' => 10]);

    Livewire::actingAs($this->owner)->test('products.index')
        ->call('edit', $product->id)
        ->assertSet('name', 'Old Name')
        ->set('name', 'New Name')
        ->set('sellingPrice', '12.50')
        ->set('stockQuantity', '999')      // ignored: stock is changed on the Inventory page
        ->call('save')
        ->assertHasNoErrors();

    $product->refresh();

    expect($product->name)->toBe('New Name')
        ->and($product->selling_price)->toBe('12.50')
        ->and($product->stock_quantity)->toBe(10);
});

test('a product can be turned off and on again without being deleted', function () {
    $product = Product::factory()->create();

    $component = Livewire::actingAs($this->owner)->test('products.index');

    $component->call('toggleActive', $product->id);
    expect($product->fresh()->is_active)->toBeFalse();

    $component->call('toggleActive', $product->id);
    expect($product->fresh()->is_active)->toBeTrue();

    expect(Product::count())->toBe(1);
});

test('a cashier cannot add, edit or turn off products', function () {
    $cashier = User::factory()->cashier()->create();
    $product = Product::factory()->create();

    // A blocked (403) action ends that component's session, so each action gets a fresh one.
    Livewire::actingAs($cashier)->test('products.index')->call('create')->assertForbidden();
    Livewire::actingAs($cashier)->test('products.index')->call('edit', $product->id)->assertForbidden();
    Livewire::actingAs($cashier)->test('products.index')->call('toggleActive', $product->id)->assertForbidden();

    expect($product->fresh()->is_active)->toBeTrue();
});

// ---------------------------------------------------------------------
// Barcodes
// ---------------------------------------------------------------------

test('two products cannot share the same barcode', function () {
    Product::factory()->create(['barcode' => '4800000000017']);

    $component = Livewire::actingAs($this->owner)->test('products.index')->call('create');

    fillProductForm($component, ['name' => 'Another', 'barcode' => '4800000000017'])
        ->call('save')
        ->assertHasErrors(['barcode' => 'unique']);

    expect(Product::count())->toBe(1);
});

test('spaces around a barcode are ignored when checking for duplicates', function () {
    Product::factory()->create(['barcode' => '4800000000017']);

    $component = Livewire::actingAs($this->owner)->test('products.index')->call('create');

    fillProductForm($component, ['name' => 'Another', 'barcode' => ' 4800000000017 '])
        ->call('save')
        ->assertHasErrors(['barcode' => 'unique']);
});

test('many products can have no barcode', function () {
    $component = Livewire::actingAs($this->owner)->test('products.index');

    $component->call('create');
    fillProductForm($component, ['name' => 'Loose Candy', 'barcode' => ''])->call('save')->assertHasNoErrors();

    $component->call('create');
    fillProductForm($component, ['name' => 'Loose Biscuit', 'barcode' => '   '])->call('save')->assertHasNoErrors();

    expect(Product::count())->toBe(2)
        ->and(Product::whereNull('barcode')->count())->toBe(2);
});

test('a product can keep its own barcode when it is edited', function () {
    $product = Product::factory()->create(['barcode' => '4800000000017']);

    Livewire::actingAs($this->owner)->test('products.index')
        ->call('edit', $product->id)
        ->assertSet('barcode', '4800000000017')
        ->set('name', 'Renamed')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()->barcode)->toBe('4800000000017');
});

test('a product cannot take the barcode of another product when edited', function () {
    Product::factory()->create(['barcode' => '1111111111116']);
    $product = Product::factory()->create(['barcode' => '2222222222222']);

    Livewire::actingAs($this->owner)->test('products.index')
        ->call('edit', $product->id)
        ->set('barcode', '1111111111116')
        ->call('save')
        ->assertHasErrors(['barcode' => 'unique']);

    expect($product->fresh()->barcode)->toBe('2222222222222');
});

test('the database itself also refuses duplicate barcodes', function () {
    Product::factory()->create(['barcode' => '4800000000017']);

    expect(fn() => Product::factory()->create(['barcode' => '4800000000017']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('the database allows many products without a barcode', function () {
    Product::factory()->count(3)->create(['barcode' => null]);

    expect(Product::whereNull('barcode')->count())->toBe(3);
});

// ---------------------------------------------------------------------
// Searching, filtering and sorting
// ---------------------------------------------------------------------

test('products can be searched by name or barcode', function () {
    Product::factory()->create(['name' => 'Sardines Tomato', 'barcode' => '1234567890128']);
    Product::factory()->create(['name' => 'Cola Mismo', 'barcode' => '9999999999994']);

    Livewire::actingAs($this->owner)->test('products.index')
        ->set('search', 'sardines')
        ->assertSee('Sardines Tomato')
        ->assertDontSee('Cola Mismo')
        ->set('search', '9999999999994')
        ->assertSee('Cola Mismo')
        ->assertDontSee('Sardines Tomato');
});

test('products can be filtered by category', function () {
    $drinks = Category::factory()->create(['name' => 'Drinks']);
    $snacks = Category::factory()->create(['name' => 'Snacks']);
    Product::factory()->create(['name' => 'Cola Mismo', 'category_id' => $drinks->id]);
    Product::factory()->create(['name' => 'Corn Chips', 'category_id' => $snacks->id]);
    Product::factory()->create(['name' => 'Mystery Item', 'category_id' => null]);

    Livewire::actingAs($this->owner)->test('products.index')
        ->set('categoryFilter', (string) $drinks->id)
        ->assertSee('Cola Mismo')
        ->assertDontSee('Corn Chips')
        ->assertDontSee('Mystery Item')
        ->set('categoryFilter', 'none')
        ->assertSee('Mystery Item')
        ->assertDontSee('Cola Mismo');
});

test('the status filter shows low, out of stock and turned-off products', function () {
    Product::factory()->create(['name' => 'Plenty Item', 'stock_quantity' => 50]);
    Product::factory()->lowStock()->create(['name' => 'Few Item']);
    Product::factory()->outOfStock()->create(['name' => 'None Item']);
    Product::factory()->inactive()->create(['name' => 'Off Item']);

    Livewire::actingAs($this->owner)->test('products.index')
        // default: everything that is for sale
        ->assertSee('Plenty Item')->assertSee('Few Item')->assertSee('None Item')->assertDontSee('Off Item')
        ->set('statusFilter', 'low')
        ->assertSee('Few Item')->assertDontSee('Plenty Item')->assertDontSee('None Item')
        ->set('statusFilter', 'out')
        ->assertSee('None Item')->assertDontSee('Few Item')->assertDontSee('Plenty Item')
        ->set('statusFilter', 'inactive')
        ->assertSee('Off Item')->assertDontSee('Plenty Item')
        ->set('statusFilter', 'all')
        ->assertSee('Off Item')->assertSee('Plenty Item');
});

test('products can be sorted by price', function () {
    Product::factory()->create(['name' => 'Cheap Thing', 'selling_price' => 5]);
    Product::factory()->create(['name' => 'Pricey Thing', 'selling_price' => 500]);

    Livewire::actingAs($this->owner)->test('products.index')
        ->call('sortBy', 'selling_price')
        ->assertSeeInOrder(['Cheap Thing', 'Pricey Thing'])
        ->call('sortBy', 'selling_price')
        ->assertSeeInOrder(['Pricey Thing', 'Cheap Thing']);
});

test('sorting by an unknown column is ignored', function () {
    Product::factory()->create();

    Livewire::actingAs($this->owner)->test('products.index')
        ->call('sortBy', 'cost_price; DROP TABLE products')
        ->assertSet('sortField', 'name');

    expect(Product::count())->toBe(1);
});

test('the product list is split into pages', function () {
    Product::factory()->count(20)->create();

    Livewire::actingAs($this->owner)->test('products.index')
        ->assertSee('Page 1 of 2')
        ->assertSee('Showing 1 to 15 of 20 products');
});
