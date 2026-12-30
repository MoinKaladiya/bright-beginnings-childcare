<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    public function run()
    {
        foreach (['Riya Shah', 'Neha Patel', 'Aman Mehta'] as $index => $name) {
            $username = 'staff'.($index + 1);
            User::firstOrCreate(['username' => $username], [
                'name' => $name, 'email' => $username.'@example.test',
                'password' => 'Staff@12345', 'role' => 'staffAdmin', 'isActive' => true,
            ]);
        }
    }
}
