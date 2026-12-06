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
            MasterDataSeeder::class,
            ProgramSeeder::class,
            ApbdAccountSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@bappeda.go.id'],
            [
                'name'     => 'Administrator Bappeda',
                'password' => Hash::make('admin123'),
            ]
        );
    }
}