<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            'mimin@mitsu-in.com' => [
                'nama' => 'Mimin',
                'password' => '${N1-Ustim?}',
                'role' => User::ROLE_SUPERADMIN,
                'status' => 'accepted',
                'no_hp' => '080011112222',
                'tanggal_lahir' => '2000-01-01',
            ],
            'akademik@mitsu-in.local' => [
                'nama' => 'Admin Akademik',
                'password' => 'Akademik123!',
                'role' => User::ROLE_AKADEMIK,
                'status' => 'accepted',
                'no_hp' => '080011112223',
                'tanggal_lahir' => '2000-01-01',
            ],
            'marketing@mitsu-in.local' => [
                'nama' => 'Admin Marketing',
                'password' => 'Marketing123!',
                'role' => User::ROLE_MARKETING,
                'status' => 'accepted',
                'no_hp' => '080011112224',
                'tanggal_lahir' => '2000-01-01',
            ],
            'finance@mitsu-in.local' => [
                'nama' => 'Admin Finance',
                'password' => 'Finance123!',
                'role' => User::ROLE_FINANCE,
                'status' => 'accepted',
                'no_hp' => '080011112225',
                'tanggal_lahir' => '2000-01-01',
            ],
            'jobplacement@mitsu-in.local' => [
                'nama' => 'Admin Jobplacement',
                'password' => 'Jobplacement123!',
                'role' => User::ROLE_JOBPLACEMENT,
                'status' => 'accepted',
                'no_hp' => '080011112226',
                'tanggal_lahir' => '2000-01-01',
            ],
            'referrer@mitsu-in.local' => [
                'nama' => 'Referrer Contoh',
                'password' => 'Referrer123!',
                'role' => User::ROLE_REFERRER,
                'status' => 'accepted',
                'referrer_type' => 'perorangan',
                'kode_ref_saya' => 'REFL0001',
                'no_hp' => '080011112227',
                'tanggal_lahir' => '2000-01-01',
            ],
            'siswa@mitsu-in.local' => [
                'nama' => 'Siswa Contoh',
                'password' => 'Siswa123!',
                'role' => User::ROLE_STUDENT,
                'status' => 'accepted',
                'no_hp' => '080011112228',
                'tanggal_lahir' => '2000-01-01',
            ],
        ];

        $users = [];
        foreach ($accounts as $email => $attributes) {
            $attributes['password'] = Hash::make($attributes['password']);
            $users[$email] = User::updateOrCreate(['email' => $email], $attributes);
        }

        $this->call([
            ClassSeedSeeder::class,
            StudentSeedSeeder::class,
            AcademicExamTypeSeeder::class,
            AssessmentPeriodSeeder::class,
            ViolationTypeSeeder::class,
            SenseiSeeder::class,
        ]);

        $studentUser = $users['siswa@mitsu-in.local'];
        $referrer = $users['referrer@mitsu-in.local'];
        $branchId = Branch::query()->where('nama', 'MITSU Batang')->value('id');

        Student::updateOrCreate(
            ['nis' => 'CONTOH-001'],
            [
                'user_id' => $studentUser->id,
                'nama' => $studentUser->nama,
                'jenis_kelamin' => 'Laki-laki',
                'no_hp' => $studentUser->no_hp,
                'branch_id' => $branchId,
                'tanggal_masuk' => '2026-01-01',
                'status' => 'Aktif',
                'referrer_id' => $referrer->id,
            ]
        );
    }
}
