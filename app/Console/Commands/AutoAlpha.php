<?php

namespace App\Console\Commands;

use App\Models\Presence;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoAlpha extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-alpha';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto alpha bagi student yang belum presensi.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $users = User::select('id', 'created_at')->where('role', 'stdn')->where('status', 'accepted')->get();
        $prevDays = today()->startOfMonth()->diffInDays(today()) + 1;
        $year = today()->year;
        $month = today()->month;
        foreach ($users as $user) {
            // Hanya cek hari kerja bulan ini.
            for ($day = 1; $day <= $prevDays; $day++) {
                $date = Carbon::create($year, $month, $day);
                if ($date->isWeekend()) {
                    continue;
                }
                if ($date->lt($user->created_at)) {
                    continue;
                }
                // jika sudah presensi maka skip
                if (Presence::where('user_id', $user->id)->whereDate('created_at', $date)->exists()) {
                    continue;
                }
                // alpha jika masih belum presensi
                Presence::create([
                    'user_id' => $user->id,
                    'status' => 'alpha',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        }

        // Sinkronkan auto-alpha ke presensi harian siswa.
        $students = Student::select('id', 'created_at')
            ->whereNotNull('user_id')
            ->aktif()
            ->get();

        foreach ($students as $student) {
            for ($day = 1; $day <= $prevDays; $day++) {
                $date = Carbon::create($year, $month, $day);
                if ($date->isWeekend()) {
                    continue;
                }
                if ($date->lt($student->created_at)) {
                    continue;
                }
                StudentAttendance::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'tanggal' => $date->toDateString(),
                    ],
                    [
                        'status' => 'alpha',
                        'sumber' => 'auto',
                        'dicatat_oleh' => null,
                    ],
                );
            }
        }
    }
}
