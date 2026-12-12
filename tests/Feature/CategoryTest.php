<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
});

test('the owner can add a category', function () {
    Livewire::actingAs($this->owner)->test('categories.index')
        ->call('create')
        ->set('name', 'Beverages')
        ->set('description', 'Drinks')
        ->call('save')
        ->assertHasNoErrors();

    $category = Category::where('name', 'Beverages')->first();

    expect($category)->not->toBeNull()
        ->and($category->description)->toBe('Drinks');
});

test('a category needs a name', function () {
    Livewire::actingAs($this->owner)->test('categories.index')
        ->call('create')
        ->set('name', '   ')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);

    expect(Category::count())->toBe(0);
});

test('two categories cannot have the same name', function () {
    Category::factory()->create(['name' => 'Snacks']);

    Livewire::actingAs($this->owner)->test('categories.index')
        ->call('create')
        ->set('name', 'Snacks')
        ->call('save')
        ->assertHasErrors(['name' => 'unique']);

    expect(Category::count())->toBe(1);
});

test('the owner can rename a category and keep its own name without an error', function () {
    $category = Category::factory()->create(['name' => 'Snacks']);

    Livewire::actingAs($this->owner)->test('categories.index')
        ->call('edit', $category->id)
        ->assertSet('name', 'Snacks')
        ->call('save')
        ->assertHasNoErrors()
        ->call('edit', $category->id)
        ->set('name', 'Chips and Snacks')
        ->call('save')
        ->assertHasNoErrors();

    expect($category->fresh()->name)->toBe('Chips and Snacks');
});

test('removing a category keeps its products', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);

    Livewire::actingAs($this->owner)->test('categories.index')
        ->call('delete', $category->id);

    expect(Category::count())->toBe(0)
        ->and($product->fresh())->not->toBeNull()
        ->and($product->fresh()->category_id)->toBeNull();
});

test('a cashier cannot change categories', function () {
    $cashier = User::factory()->cashier()->create();
    $category = Category::factory()->create();

    Livewire::actingAs($cashier)->test('categories.index')
        ->call('delete', $category->id)
        ->assertForbidden();

    expect(Category::count())->toBe(1);
});
