<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            InstitutionSeeder::class,
            FacilitySeeder::class,
        ]);

        // Default admin account so the Admin panel is reachable immediately.
        User::firstOrCreate(
            ['email' => 'admin@rentalhub.test'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_verified' => true,
                'status' => 'active',
            ]
        );
    }
}
