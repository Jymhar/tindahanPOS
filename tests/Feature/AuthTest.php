<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('guests are sent to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/products')->assertRedirect('/login');
    $this->get('/categories')->assertRedirect('/login');
});

test('the login page loads', function () {
    $this->get('/login')->assertOk()->assertSee('Log in');
});

test('a user can log in with username and password', function () {
    User::factory()->owner()->create(['username' => 'mama', 'password' => 'secret123']);

    $this->post('/login', ['username' => 'mama', 'password' => 'secret123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('the username is not case sensitive', function () {
    User::factory()->create(['username' => 'mama', 'password' => 'secret123']);

    $this->post('/login', ['username' => ' MAMA ', 'password' => 'secret123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('a wrong password is rejected with a friendly message', function () {
    User::factory()->create(['username' => 'mama', 'password' => 'secret123']);

    $this->post('/login', ['username' => 'mama', 'password' => 'nope'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('a turned-off account cannot log in', function () {
    User::factory()->inactive()->create(['username' => 'mama', 'password' => 'secret123']);

    $this->post('/login', ['username' => 'mama', 'password' => 'secret123'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('an account that is turned off while logged in is logged out', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');

    $this->assertGuest();
});

test('a user can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

test('a first-time user must choose a new password before anything else', function () {
    $user = User::factory()->owner()->mustChangePassword()->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/password/change');
    $this->actingAs($user)->get('/products')->assertRedirect('/password/change');
    $this->actingAs($user)->get('/password/change')->assertOk();
});

test('choosing a new password lets the user in', function () {
    $user = User::factory()->owner()->mustChangePassword()->create(['password' => 'oldpass123']);

    $this->actingAs($user)->put('/password/change', [
        'current_password' => 'oldpass123',
        'password' => 'brandnew456',
        'password_confirmation' => 'brandnew456',
    ])->assertRedirect('/dashboard');

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('brandnew456', $user->password))->toBeTrue();

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

test('the password change is refused when the current password is wrong', function () {
    $user = User::factory()->mustChangePassword()->create(['password' => 'oldpass123']);

    $this->actingAs($user)->put('/password/change', [
        'current_password' => 'wrong',
        'password' => 'brandnew456',
        'password_confirmation' => 'brandnew456',
    ])->assertSessionHasErrors('current_password');

    expect($user->fresh()->must_change_password)->toBeTrue();
});

test('the new password must be different and typed twice the same way', function () {
    $user = User::factory()->create(['password' => 'oldpass123']);

    $this->actingAs($user)->put('/password/change', [
        'current_password' => 'oldpass123',
        'password' => 'oldpass123',
        'password_confirmation' => 'oldpass123',
    ])->assertSessionHasErrors('password');

    $this->actingAs($user)->put('/password/change', [
        'current_password' => 'oldpass123',
        'password' => 'brandnew456',
        'password_confirmation' => 'something-else',
    ])->assertSessionHasErrors('password');
});

test('the owner can open owner pages', function () {
    $owner = User::factory()->owner()->create();

    foreach (['/dashboard', '/products', '/categories', '/inventory', '/reports', '/settings', '/pos', '/sales'] as $url) {
        $this->actingAs($owner)->get($url)->assertOk();
    }
});

test('a cashier can use the register but not the owner pages', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get('/dashboard')->assertOk();
    $this->actingAs($cashier)->get('/pos')->assertOk();
    $this->actingAs($cashier)->get('/sales')->assertOk();

    foreach (['/products', '/categories', '/inventory', '/reports', '/settings'] as $url) {
        $this->actingAs($cashier)->get($url)->assertForbidden();
    }
});

test('the sidebar only shows owner links to the owner', function () {
    $this->actingAs(User::factory()->owner()->create())->get('/dashboard')
        ->assertSee('Products')->assertSee('Settings');

    $this->actingAs(User::factory()->cashier()->create())->get('/dashboard')
        ->assertSee('Point of Sale')->assertDontSee('Settings');
});
