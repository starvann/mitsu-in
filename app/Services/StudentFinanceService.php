<?php

namespace App\Services;

use App\Enums\JobStatus;
use App\Enums\StudentStatus;
use App\Models\AppSetting;
use App\Models\Student;
use App\Models\StudentPayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class StudentFinanceService
{
    public const SETTING_KEY = 'student_finance';

    public const CACHE_KEY = 'app.student_finance_settings';

    public const PACKAGE_TOTAL = 4_000_000;

    public const REGISTRATION_FEE = 500_000;

    /**
     * @return array{package_total: int, registration_fee: int}
     */
    public function settings(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('app_settings')) {
                return [
                    'package_total' => self::PACKAGE_TOTAL,
                    'registration_fee' => self::REGISTRATION_FEE,
                ];
            }

            $stored = AppSetting::query()->where('key', self::SETTING_KEY)->first()?->value;

            return [
                'package_total' => max(1, (int) ($stored['package_total'] ?? self::PACKAGE_TOTAL)),
                'registration_fee' => max(1, (int) ($stored['registration_fee'] ?? self::REGISTRATION_FEE)),
            ];
        });
    }

    public function packageTotal(): int
    {
        return $this->settings()['package_total'];
    }

    public function registrationFee(): int
    {
        return $this->settings()['registration_fee'];
    }

    public function updateSettings(int $packageTotal, int $registrationFee): void
    {
        $oldTotal = $this->packageTotal();

        Student::query()
            ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
            ->whereNull('package_settled_total')
            ->orderBy('id')
            ->chunkById(200, function ($students) use ($oldTotal): void {
                foreach ($students as $student) {
                    if ($this->packagePaid($student) >= $oldTotal) {
                        Student::query()
                            ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
                            ->whereKey($student->id)
                            ->update(['package_settled_total' => $oldTotal]);
                    }
                }
            });

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => [
                'package_total' => $packageTotal,
                'registration_fee' => $registrationFee,
            ]],
        );

        Cache::forget(self::CACHE_KEY);

        Student::query()
            ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
            ->orderBy('id')
            ->chunkById(200, function ($students): void {
                foreach ($students as $student) {
                    $fresh = Student::query()
                        ->withoutGlobalScope(Student::VISIBILITY_SCOPE)
                        ->find($student->id);
                    if ($fresh) {
                        $this->syncArchive($fresh);
                    }
                }
            });
    }

    private function packagePaid(Student $student): int
    {
        $payments = $student->relationLoaded('payments') ? $student->payments : $student->payments()->get();

        return (int) $payments
            ->whereIn('type', [StudentPayment::TYPE_PENDAFTARAN, StudentPayment::TYPE_LANJUTAN])
            ->sum('amount');
    }

    /**
     * @return array{
     *     package_paid: int, package_total: int, package_remaining: int, package_complete: bool,
     *     pelunasan_target: int, pelunasan_paid: int, pelunasan_remaining: int, pelunasan_complete: bool,
     *     total_complete: bool, job_passed: bool,
     *     fee_stage_1_paid: bool, fee_stage_2_paid: bool,
     *     fee_stage_1_eligible: bool, fee_stage_2_eligible: bool,
     *     pencairan: string, has_referrer: bool
     * }
     */
    public function summary(Student $student): array
    {
        $payments = $student->relationLoaded('payments') ? $student->payments : $student->payments()->get();
        $packagePaid = (int) $payments
            ->whereIn('type', [StudentPayment::TYPE_PENDAFTARAN, StudentPayment::TYPE_LANJUTAN])
            ->sum('amount');
        $packageTarget = (int) ($student->package_settled_total ?? $this->packageTotal());
        $pelunasanTarget = (int) ($student->pelunasan_amount ?? 0);
        $pelunasanPaid = (int) $payments->where('type', StudentPayment::TYPE_PELUNASAN)->sum('amount');
        $packageComplete = $packageTarget > 0 && $packagePaid >= $packageTarget;
        $pelunasanComplete = $pelunasanTarget > 0 && $pelunasanPaid >= $pelunasanTarget;
        $jobPassed = $this->jobPassed($student);
        $stage1Paid = $student->fee_stage_1_paid_at !== null;
        $stage2Paid = $student->fee_stage_2_paid_at !== null;
        $stage1Eligible = $packageComplete;
        $stage2Eligible = $jobPassed && $pelunasanComplete;
        $hasReferrer = $student->referrer_id !== null;

        if ($stage1Paid && $stage2Paid) {
            $pencairan = 'Selesai';
        } elseif (($stage1Eligible && ! $stage1Paid) || ($stage2Eligible && ! $stage2Paid)) {
            $pencairan = 'Bisa dicairkan';
        } else {
            $pencairan = 'Belum bisa';
        }

        return [
            'package_paid' => $packagePaid,
            'package_total' => $packageTarget,
            'package_remaining' => max(0, $packageTarget - $packagePaid),
            'package_complete' => $packageComplete,
            'pelunasan_target' => $pelunasanTarget,
            'pelunasan_paid' => $pelunasanPaid,
            'pelunasan_remaining' => max(0, $pelunasanTarget - $pelunasanPaid),
            'pelunasan_complete' => $pelunasanComplete,
            'total_complete' => $packageComplete && $pelunasanComplete,
            'job_passed' => $jobPassed,
            'fee_stage_1_paid' => $stage1Paid,
            'fee_stage_2_paid' => $stage2Paid,
            'fee_stage_1_eligible' => $stage1Eligible,
            'fee_stage_2_eligible' => $stage2Eligible,
            'pencairan' => $pencairan,
            'has_referrer' => $hasReferrer,
        ];
    }

    public function jobPassed(Student $student): bool
    {
        if ($student->status === StudentStatus::LOLOS_JOB) {
            return true;
        }

        $job = $student->relationLoaded('job') ? $student->job : $student->job()->first();

        return $job?->status === JobStatus::LOLOS_JOB;
    }

    public function recordPayment(Student $student, string $type, int $amount, string $paidAt, ?string $note = null, ?int $recordedBy = null): StudentPayment
    {
        if (! in_array($type, [StudentPayment::TYPE_PENDAFTARAN, StudentPayment::TYPE_LANJUTAN, StudentPayment::TYPE_PELUNASAN], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis pembayaran tidak valid.',
            ]);
        }

        if ($type === StudentPayment::TYPE_PELUNASAN && ! $this->jobPassed($student)) {
            throw ValidationException::withMessages([
                'type' => 'Pelunasan tahap 2 hanya dapat dicatat setelah siswa lolos job.',
            ]);
        }

        $payment = $student->payments()->create([
            'type' => $type,
            'amount' => $amount,
            'paid_at' => $paidAt,
            'note' => $note,
            'recorded_by' => $recordedBy,
        ]);

        $this->syncArchive($student);

        return $payment;
    }

    public function syncArchive(Student $student): void
    {
        if ($student->package_settled_total === null) {
            $currentTotal = $this->packageTotal();
            if ($this->packagePaid($student) >= $currentTotal) {
                $student->forceFill(['package_settled_total' => $currentTotal])->saveQuietly();
            }
        }

        $student->unsetRelation('payments');
        $student->unsetRelation('job');
        $summary = $this->summary($student);
        $shouldArchive = $summary['total_complete']
            && $summary['job_passed']
            && (! $summary['has_referrer'] || ($summary['fee_stage_1_paid'] && $summary['fee_stage_2_paid']));

        if ($shouldArchive && $student->archived_at === null) {
            $student->forceFill(['archived_at' => now()])->saveQuietly();
        } elseif (! $shouldArchive && $student->archived_at !== null) {
            $student->forceFill(['archived_at' => null])->saveQuietly();
        }
    }

    public function verifyInitialPayment(Student $student, ?int $recordedBy = null): StudentPayment
    {
        $existing = $student->payments()->where('type', StudentPayment::TYPE_PENDAFTARAN)->first();
        if ($existing) {
            $this->acceptLinkedAccount($student);
            $this->syncArchive($student->fresh());

            return $existing;
        }

        $payment = $this->recordPayment(
            $student,
            StudentPayment::TYPE_PENDAFTARAN,
            $this->registrationFee(),
            now()->toDateString(),
            'Verifikasi pembayaran pendaftaran awal',
            $recordedBy ?? Auth::id(),
        );
        $this->acceptLinkedAccount($student);
        $this->syncArchive($student->fresh());

        return $payment;
    }

    public function setPelunasanTarget(Student $student, ?int $amount): void
    {
        $student->update(['pelunasan_amount' => max(0, (int) $amount)]);
        $this->syncArchive($student->fresh());
    }

    public function setFeeStagePaid(Student $student, int $stage, bool $paid): bool
    {
        if (! $student->referrer_id || ! in_array($stage, [1, 2], true)) {
            return false;
        }
        $summary = $this->summary($student);
        if ($paid) {
            if ($stage === 1 && ! $summary['fee_stage_1_eligible']) {
                return false;
            }
            if ($stage === 2 && ! $summary['fee_stage_2_eligible']) {
                return false;
            }
        }
        $field = $stage === 1 ? 'fee_stage_1_paid_at' : 'fee_stage_2_paid_at';
        $student->update([$field => $paid ? now() : null]);
        $this->syncArchive($student->fresh());

        return true;
    }

    private function acceptLinkedAccount(Student $student): void
    {
        $user = $student->user;
        if ($user && $user->status !== 'accepted') {
            $user->update(['status' => 'accepted']);
        }
    }
}
