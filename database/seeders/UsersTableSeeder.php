<?php
// database/seeders/UsersTableSeeder.php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        // Primero, verificar si ya existen usuarios para no duplicar
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['SUPER_ADMIN'],
                'distrito' => 'cercado',
                'dni' => '12345678',
                'telefono' => '984123456',
            ],
            [
                'name' => 'Admin GORE Cusco',
                'email' => 'admin.gore@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['ADMIN_GORE'],
                'distrito' => 'cercado',
                'dni' => '12345679',
                'telefono' => '984123457',
            ],
            [
                'name' => 'Admin Hospital Regional',
                'email' => 'admin.hospital@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['ADMIN_HOSPITAL'],
                'distrito' => 'san_sebastian',
                'dni' => '12345680',
                'telefono' => '984123458',
            ],
            [
                'name' => 'Dr. Juan Pérez',
                'email' => 'medico@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['MEDICO'],
                'distrito' => 'san_jeronimo',
                'dni' => '12345681',
                'telefono' => '984123459',
            ],
            [
                'name' => 'María González',
                'email' => 'social@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['TRABAJADORA_SOCIAL'],
                'distrito' => 'santiago',
                'dni' => '12345682',
                'telefono' => '984123460',
            ],
            [
                'name' => 'Carlos Mendoza',
                'email' => 'cian@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['RESPONSABLE_CIAN'],
                'distrito' => 'wanchaq',
                'dni' => '12345683',
                'telefono' => '984123461',
            ],
            [
                'name' => 'Ana Flores',
                'email' => 'voluntario@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['VOLUNTARIO'],
                'distrito' => 'poroy',
                'dni' => '12345684',
                'telefono' => '984123462',
            ],
            [
                'name' => 'Usuario Test',
                'email' => 'usuario@wasiqhari.com',
                'password' => 'password123',
                'role' => User::ROLES['USUARIO'],
                'distrito' => 'calca',
                'dni' => '12345685',
                'telefono' => '984123463',
            ],
        ];

        foreach ($users as $userData) {
            // Verificar si el email ya existe
            if (!User::where('email', $userData['email'])->exists()) {
                User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password']),
                    'role' => $userData['role'],
                    'distrito' => $userData['distrito'],
                    'dni' => $userData['dni'],
                    'telefono' => $userData['telefono'],
                ]);
                $this->command->info("Usuario {$userData['name']} creado con rol {$userData['role']}");
            } else {
                $this->command->warn("Usuario {$userData['email']} ya existe, omitiendo...");
            }
        }
    }
}