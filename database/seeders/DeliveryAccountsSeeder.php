<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DeliveryAccountsSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@cassino.local'],
            [
                'name' => 'Administrador',
                'password' => 'EntregaAdmin#2026-Cassino',
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'cliente@cassino.local'],
            [
                'name' => 'Cliente',
                'password' => 'EntregaCliente#2026-Cassino',
                'is_admin' => false,
                'email_verified_at' => now(),
            ]
        );
    }
}
