<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate: running the seeder again never resets a changed password.
        User::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Store Owner',
                'password' => 'changeme123',
                'role' => User::ROLE_OWNER,
                'is_active' => true,
                'must_change_password' => true,
            ],
        );

        // Sample cashier for testing. Turn it off or remove it before real use.
        User::firstOrCreate(
            ['username' => 'cashier'],
            [
                'name' => 'Sample Cashier',
                'password' => 'cashier123',
                'role' => User::ROLE_CASHIER,
                'is_active' => true,
                'must_change_password' => true,
            ],
        );
    }
}
