<?php

namespace App\Services;

use App\Enums\JobStatus;
use App\Enums\StudentStatus;
use App\Models\JobAchievement;
use App\Models\Student;

class StudentJobService
{
    public function __construct(private StudentFinanceService $finance) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateStudentJob(Student $student, array $attributes): JobAchievement
    {
        $job = JobAchievement::firstOrNew(['student_id' => $student->id]);
        $job->fill($attributes);
        $job->save();

        $this->applyStudentStatus($student, $job->status);

        return $job->refresh();
    }

    public function updateStudentJobWithDate(Student $student, JobStatus $status, ?string $tanggalLulus): JobAchievement
    {
        $job = JobAchievement::firstOrNew(['student_id' => $student->id]);
        $job->fill(['status' => $status]);
        $job->save();

        $student->tanggal_lulus_job = $tanggalLulus;
        $this->applyStudentStatus($student, $status);

        return $job->refresh();
    }

    private function applyStudentStatus(Student $student, ?JobStatus $status): void
    {
        if ($status === JobStatus::LOLOS_JOB) {
            $student->status = StudentStatus::LOLOS_JOB;
        } elseif ($student->status === StudentStatus::LOLOS_JOB) {
            $student->status = StudentStatus::AKTIF;
        }

        if ($student->isDirty()) {
            $student->save();
        }

        $this->finance->syncArchive($student);
    }
}
