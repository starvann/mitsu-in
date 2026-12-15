<?php

namespace App\Services\Academic;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\MonthlyAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AttendanceRecapService
{
    public function monthFrom(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    public function workDays(CarbonInterface $month): int
    {
        return app(HolidayService::class)->workDays($month);
    }

    /**
     * @return array{total_hari:int,hadir:int,sakit:int,izin:int,darurat:int,alpha:int}
     */
    public function auto(Student $student, CarbonInterface $month): array
    {
        $start = Carbon::parse($month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $counts = $rows->mapWithKeys(fn (StudentAttendance $row) => [$row->status->value => (int) $row->total]);

        return [
            'total_hari' => $this->workDays($start),
            'hadir' => $counts['hadir'] ?? 0,
            'sakit' => $counts['sakit'] ?? 0,
            'izin' => $counts['izin'] ?? 0,
            'darurat' => $counts['darurat'] ?? 0,
            'alpha' => $counts['alpha'] ?? 0,
        ];
    }

    public function manual(Student $student, CarbonInterface $month): ?MonthlyAttendance
    {
        return MonthlyAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('periode', Carbon::parse($month)->startOfMonth()->toDateString())
            ->first();
    }

    public function hasDaily(Student $student, CarbonInterface $month): bool
    {
        $start = Carbon::parse($month)->startOfMonth();

        return StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereBetween('tanggal', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->exists();
    }

    /**
     * Tulis satu baris presensi harian dari log presensi siswa (QR atau pengajuan),
     * hanya bila sumber baru berperingkat lebih tinggi dari baris yang sudah ada.
     */
    public function recordFromPresence(
        Student $student,
        CarbonInterface $date,
        AttendanceStatus $status,
        AttendanceSource $source,
        ?string $catatan = null,
        ?int $userId = null,
    ): void {
        $existing = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('tanggal', $date->toDateString())
            ->first();

        if ($existing && $existing->sumber->rank() >= $source->rank()) {
            return;
        }

        StudentAttendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'tanggal' => $date->toDateString(),
            ],
            [
                'status' => $status,
                'sumber' => $source,
                'catatan' => $catatan ?? $existing?->catatan,
                'dicatat_oleh' => $userId,
            ],
        );
    }

    /**
     * @return array{total_hari:int,hadir:int,sakit:int,izin:int,darurat:int,alpha:int,sumber:string,persen:int,catatan:?string,hari_kerja:int,hari_libur:int,baris_harian:int}
     */
    public function resolve(Student $student, CarbonInterface $month): array
    {
        $auto = $this->auto($student, $month);
        $manual = $this->manual($student, $month);
        $start = Carbon::parse($month)->startOfMonth();

        if ($manual) {
            $data = [
                'total_hari' => $manual->total_hari,
                'hadir' => $manual->hadir,
                'sakit' => $manual->sakit,
                'izin' => $manual->izin,
                'darurat' => $manual->darurat,
                'alpha' => $manual->alpha,
                'sumber' => 'manual',
            ];
        } else {
            $data = $auto;
            $data['sumber'] = $this->hasDaily($student, $month) ? 'otomatis' : 'kosong';
        }

        $data['persen'] = $this->percentage($data);
        $data['catatan'] = $manual?->catatan;
        $data += $this->diagnostics($student->id, $start);

        return $data;
    }

    /**
     * Angka pendukung yang menjelaskan asal rekap (hari kerja, hari libur, jumlah baris harian).
     *
     * @return array{hari_kerja:int,hari_libur:int,baris_harian:int}
     */
    private function diagnostics(int $studentId, CarbonInterface $start): array
    {
        $end = $start->copy()->endOfMonth();

        return [
            'hari_kerja' => $this->workDays($start),
            'hari_libur' => count(app(HolidayService::class)->holidayDates($start, $end)),
            'baris_harian' => (int) StudentAttendance::query()
                ->where('student_id', $studentId)
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->count(),
        ];
    }

    /**
     * Rekap banyak siswa sekaligus tanpa query per siswa.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array{total_hari:int,hadir:int,sakit:int,izin:int,darurat:int,alpha:int,sumber:string,persen:int,catatan:?string,hari_kerja:int,hari_libur:int,baris_harian:int}>
     */
    public function resolveMany(Collection $students, CarbonInterface $month): array
    {
        $start = Carbon::parse($month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $ids = $students->pluck('id')->all();
        $workDays = $this->workDays($start);
        $holidayCount = count(app(HolidayService::class)->holidayDates($start, $end));

        $daily = StudentAttendance::query()
            ->whereIn('student_id', $ids)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('student_id, status, COUNT(*) as total')
            ->groupBy('student_id', 'status')
            ->get()
            ->groupBy('student_id');

        $manual = MonthlyAttendance::query()
            ->whereIn('student_id', $ids)
            ->whereDate('periode', $start->toDateString())
            ->get()
            ->keyBy('student_id');

        $result = [];

        foreach ($students as $student) {
            $rows = $daily->get($student->id, collect());
            $manualRow = $manual->get($student->id);

            if ($manualRow) {
                $recap = [
                    'total_hari' => (int) $manualRow->total_hari,
                    'hadir' => (int) $manualRow->hadir,
                    'sakit' => (int) $manualRow->sakit,
                    'izin' => (int) $manualRow->izin,
                    'darurat' => (int) $manualRow->darurat,
                    'alpha' => (int) $manualRow->alpha,
                    'sumber' => 'manual',
                ];
            } else {
                $counts = $rows->mapWithKeys(fn (StudentAttendance $row) => [$row->status->value => (int) $row->total]);
                $recap = [
                    'total_hari' => $workDays,
                    'hadir' => $counts['hadir'] ?? 0,
                    'sakit' => $counts['sakit'] ?? 0,
                    'izin' => $counts['izin'] ?? 0,
                    'darurat' => $counts['darurat'] ?? 0,
                    'alpha' => $counts['alpha'] ?? 0,
                    'sumber' => $rows->isEmpty() ? 'kosong' : 'otomatis',
                ];
            }

            $recap['persen'] = $this->percentage($recap);
            $recap['catatan'] = $manualRow?->catatan;
            $recap['hari_kerja'] = $workDays;
            $recap['hari_libur'] = $holidayCount;
            $recap['baris_harian'] = (int) $rows->sum('total');
            $result[$student->id] = $recap;
        }

        return $result;
    }

    /**
     * @param  array{total_hari:int,hadir:int}  $recap
     */
    public function percentage(array $recap): int
    {
        if ((int) $recap['total_hari'] === 0) {
            return 100;
        }

        return (int) round(((int) $recap['hadir'] / (int) $recap['total_hari']) * 100);
    }

    public function snapshot(Student $student, CarbonInterface $month, ?int $userId = null): MonthlyAttendance
    {
        $auto = $this->auto($student, $month);

        return MonthlyAttendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'periode' => Carbon::parse($month)->startOfMonth()->toDateString(),
            ],
            $auto + ['diinput_oleh' => $userId],
        );
    }

    public function restoreAuto(Student $student, CarbonInterface $month): void
    {
        $this->manual($student, $month)?->delete();
    }

    /**
     * @param  array{total_hari:int,hadir:int,sakit:int,izin:int,darurat:int,alpha:int,catatan?:string|null}  $data
     */
    public function saveManual(Student $student, CarbonInterface $month, array $data, ?int $userId = null): MonthlyAttendance
    {
        return MonthlyAttendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'periode' => Carbon::parse($month)->startOfMonth()->toDateString(),
            ],
            [
                'total_hari' => $data['total_hari'],
                'hadir' => $data['hadir'],
                'sakit' => $data['sakit'],
                'izin' => $data['izin'],
                'darurat' => $data['darurat'],
                'alpha' => $data['alpha'],
                'catatan' => $data['catatan'] ?? null,
                'diinput_oleh' => $userId,
            ],
        );
    }
}
