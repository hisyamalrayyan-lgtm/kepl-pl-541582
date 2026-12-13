<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Kredensial admin hanya dibuat jika SEED_ADMIN_EMAIL dan SEED_ADMIN_PASSWORD diset melalui environment.
     */
    public function run(): void
    {
        $adminEmail = env('SEED_ADMIN_EMAIL');
        $adminPassword = env('SEED_ADMIN_PASSWORD');

        if (!empty($adminEmail) && !empty($adminPassword)) {
            User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => env('SEED_ADMIN_NAME', 'Admin KEPL'),
                    'password' => Hash::make($adminPassword),
                ]
            );
        }

        $this->call([
            TugasSeeder::class,
            ProdukSeeder::class,
        ]);
    }
}
