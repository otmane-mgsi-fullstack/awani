<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Compte administrateur de démonstration.
        User::factory()->create([
            'name' => 'Administrateur Awani',
            'email' => 'admin@awani.ma',
            'role' => 'admin',
        ]);

        // Contenu de la vitrine.
        $this->call([
            StoreSettingsSeeder::class,
            DemoProductsSeeder::class,
            DemoActivitySeeder::class,
        ]);
    }
}
