<?php

use App\Models\User;

test('an unknown address shows a friendly page', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('Go to the store');
});

test('a cashier opening an owner page sees a friendly explanation', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get('/products')
        ->assertForbidden()
        ->assertSee('Not allowed')
        ->assertSee('only for the store owner');
});
