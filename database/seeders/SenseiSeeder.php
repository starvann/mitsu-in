<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SenseiSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SENSEI_EMAIL') ?: 'sensei@mitsu-in.local';
        $password = env('SENSEI_PASSWORD') ?: 'Sensei123!';

        User::updateOrCreate(
            ['email' => $email],
            [
                'nama' => env('SENSEI_NAME', 'Sensei'),
                'password' => Hash::make($password),
                'role' => 'sensei',
                'status' => 'accepted',
                'no_hp' => env('SENSEI_PHONE', '080011113333'),
                'tanggal_lahir' => '2000-01-01',
            ]
        );
    }
}
