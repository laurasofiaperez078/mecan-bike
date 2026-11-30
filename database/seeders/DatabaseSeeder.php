<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $username = config('services.initial_admin.username');
        $password = config('services.initial_admin.password');
        $document = config('services.initial_admin.document');

        if ($username === null && $password === null && $document === null) {
            return;
        }

        if (! $username || ! $password || ! $document) {
            throw new RuntimeException(
                'INITIAL_ADMIN_USERNAME, INITIAL_ADMIN_PASSWORD e INITIAL_ADMIN_DOCUMENT deben configurarse juntos.'
            );
        }

        Usuario::firstOrCreate(
            ['usuario' => $username],
            [
                'nombre' => config('services.initial_admin.name'),
                'documento' => $document,
                'clave' => Hash::make($password),
                'rol' => 'admin',
                'activo' => true,
            ]
        );
    }
}
