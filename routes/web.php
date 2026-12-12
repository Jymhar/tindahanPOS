<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Login (only for people who are not logged in yet)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

// Everything below needs a logged-in user
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::put('/password/change', [AuthController::class, 'updatePassword'])->name('password.update');

    // Account must be active and must not be waiting for a first-time password change
    Route::middleware('account.ready')->group(function () {
        // Available to the owner and cashiers
        Route::livewire('/dashboard', 'dashboard.index')->name('dashboard');

        Route::view('/pos', 'coming-soon', [
            'title' => 'Point of Sale',
            'step' => 'Step 4: POS and barcode scanning',
        ])->name('pos');

        Route::view('/sales', 'coming-soon', [
            'title' => 'Sales History',
            'step' => 'Step 5: Receipts, sales history and voids',
        ])->name('sales');

        // Store owner only
        Route::middleware('owner')->group(function () {
            Route::livewire('/products', 'products.index')->name('products.index');
            Route::livewire('/categories', 'categories.index')->name('categories.index');

            Route::view('/inventory', 'coming-soon', [
                'title' => 'Inventory',
                'step' => 'Step 3: Restocking, stock adjustments and stock history',
            ])->name('inventory');

            Route::view('/reports', 'coming-soon', [
                'title' => 'Reports',
                'step' => 'Step 6: Dashboard figures and reports',
            ])->name('reports');

            Route::view('/settings', 'coming-soon', [
                'title' => 'Settings',
                'step' => 'Step 7: Store settings, users, backup and restore',
            ])->name('settings');
        });
    });
});
