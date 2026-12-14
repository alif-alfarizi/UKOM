<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('ADMIN_DEFAULT_PASSWORD', 'Admin123!');

        // 1 Admin
        User::updateOrCreate(
            ['email' => 'admin@sportshop.test'],
            [
                'name' => 'Administrator SportShop',
                'phone' => '081122334455',
                'role' => 'ADMIN',
                'avatar' => null,
                'avatar_url' => null,
                'is_active' => true,
                'password' => Hash::make($adminPassword),
            ]
        );

        // 4 Customer Contoh
        $customers = [
            [
                'email' => 'sheva@sportshop.test',
                'name' => 'Sheva Ananta',
                'phone' => '081298765432',
                'password' => Hash::make('Customer123!'),
            ],
            [
                'email' => 'budi@sportshop.test',
                'name' => 'Budi Santoso',
                'phone' => '081311223344',
                'password' => Hash::make('Customer123!'),
            ],
            [
                'email' => 'siti@sportshop.test',
                'name' => 'Siti Rahmawati',
                'phone' => '081455667788',
                'password' => Hash::make('Customer123!'),
            ],
            [
                'email' => 'dimas@sportshop.test',
                'name' => 'Dimas Pratama',
                'phone' => '081599887766',
                'password' => Hash::make('Customer123!'),
            ],
        ];

        foreach ($customers as $c) {
            User::updateOrCreate(
                ['email' => $c['email']],
                [
                    'name' => $c['name'],
                    'phone' => $c['phone'],
                    'role' => 'USER',
                    'avatar' => null,
                    'avatar_url' => null,
                    'is_active' => true,
                    'password' => $c['password'],
                ]
            );
        }
    }
}
