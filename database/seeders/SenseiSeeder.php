<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SenseiSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SENSEI_EMAIL');
        $password = env('SENSEI_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('SENSEI_EMAIL/SENSEI_PASSWORD belum diisi; akun sensei dilewati.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'nama' => env('SENSEI_NAME', 'Sensei'),
                'password' => $password,
                'role' => 'sensei',
                'status' => 'accepted',
                'no_hp' => env('SENSEI_PHONE', '080011113333'),
                'tanggal_lahir' => '2000-01-01',
            ]
        );
    }
}
