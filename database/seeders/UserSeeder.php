<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create(array(
            'name' => 'Brayan Rodriguez',
            'email' => 'brarodriguez14@gmail.com',
            'password' => bcrypt('S0p0rt32025*'),
            'active' => 1
        ));

        $user->assignRole('Administrador');
    }
}
