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
    $password = env('ADMIN_PASSWORD');

    if (! $password) {
        throw new \RuntimeException('Define ADMIN_PASSWORD en el .env antes de ejecutar el seeder.');
    }

    $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@appweb.test')]);

    $admin->forceFill([
        'name' => 'Administrador',
        'password' => $password, // el cast 'hashed' del modelo la cifra
        'rol' => 'administrador',
        'activo' => true,
        'email_verified_at' => now(),
    ])->save();
}
}
