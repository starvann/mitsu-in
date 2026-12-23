<?php

namespace App\Services;

use App\Enums\JobStatus;
use App\Enums\StudentStatus;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentFinanceService
{
    public const PACKAGE_TOTAL = 4_000_000;

    public const REGISTRATION_FEE = 500_000;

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
    public function summary(User $user): array
    {
        $payments = $user->relationLoaded('payments') ? $user->payments : $user->payments()->get();
        $packagePaid = (int) $payments
            ->whereIn('type', [StudentPayment::TYPE_PENDAFTARAN, StudentPayment::TYPE_LANJUTAN])
            ->sum('amount');
        $pelunasanTarget = (int) ($user->pelunasan_amount ?? 0);
        $pelunasanPaid = (int) $payments->where('type', StudentPayment::TYPE_PELUNASAN)->sum('amount');
        $packageComplete = $packagePaid >= self::PACKAGE_TOTAL;
        $pelunasanComplete = $pelunasanTarget > 0 && $pelunasanPaid >= $pelunasanTarget;
        $jobPassed = $this->jobPassed($user);
        $stage1Paid = $user->fee_stage_1_paid_at !== null;
        $stage2Paid = $user->fee_stage_2_paid_at !== null;
        $stage1Eligible = $packageComplete;
        $stage2Eligible = $jobPassed && $pelunasanComplete;
        $hasReferrer = $user->referrer_id !== null;

        if ($stage1Paid && $stage2Paid) {
            $pencairan = 'Selesai';
        } elseif (($stage1Eligible && ! $stage1Paid) || ($stage2Eligible && ! $stage2Paid)) {
            $pencairan = 'Bisa dicairkan';
        } else {
            $pencairan = 'Belum bisa';
        }

        return [
            'package_paid' => $packagePaid,
            'package_total' => self::PACKAGE_TOTAL,
            'package_remaining' => max(0, self::PACKAGE_TOTAL - $packagePaid),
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

        $user->unsetRelation('payments');
        $this->syncArchive($user);

        return $payment;
    }

    public function syncArchive(User $user): void
    {
        $user->unsetRelation('payments');
        $user->unsetRelation('studentProfile');
        $summary = $this->summary($user);
        $shouldArchive = $summary['total_complete']
            && $summary['job_passed']
            && (! $summary['has_referrer'] || ($summary['fee_stage_1_paid'] && $summary['fee_stage_2_paid']));

        if ($shouldArchive && $user->archived_at === null) {
            $user->forceFill(['archived_at' => now()])->saveQuietly();
        } elseif (! $shouldArchive && $user->archived_at !== null) {
            $user->forceFill(['archived_at' => null])->saveQuietly();
        }
    }

    public function verifyInitialPayment(User $user, ?int $recordedBy = null): StudentPayment
    {
        $existing = $user->payments()->where('type', StudentPayment::TYPE_PENDAFTARAN)->first();
        if ($existing) {
            if ($user->status !== 'accepted') {
                $user->update(['status' => 'accepted']);
            }
            $this->syncArchive($user->fresh());

            return $existing;
        }

        $payment = $this->recordPayment(
            $user,
            StudentPayment::TYPE_PENDAFTARAN,
            self::REGISTRATION_FEE,
            now()->toDateString(),
            'Verifikasi pembayaran pendaftaran awal',
            $recordedBy ?? Auth::id(),
        );
        if ($user->status !== 'accepted') {
            $user->update(['status' => 'accepted']);
        }
        $this->syncArchive($user->fresh());

        return $payment;
    }

    public function setPelunasanTarget(User $user, ?int $amount): void
    {
        $user->update(['pelunasan_amount' => max(0, (int) $amount)]);
        $this->syncArchive($user->fresh());
    }

    public function setFeeStagePaid(User $user, int $stage, bool $paid): bool
    {
        if (! $user->referrer_id || ! in_array($stage, [1, 2], true)) {
            return false;
        }
        $summary = $this->summary($user);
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
