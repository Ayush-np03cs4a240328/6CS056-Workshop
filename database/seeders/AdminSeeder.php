<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // 'role' is not mass-assignable (so nobody can register as admin),
        // therefore the seeder sets it explicitly with forceFill().
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        $admin->forceFill([
            'name' => 'Admin',
            'password' => Hash::make('Admin@123'),
            'role' => 'admin',
        ])->save();
    }
}