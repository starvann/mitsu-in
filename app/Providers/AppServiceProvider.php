<?php

namespace App\Providers;

use App\Models\JobAchievement;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\User;
use App\Services\BrandingService;
use App\Services\StudentFinanceService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('superadmin', function (User $user) {
            return $user->role === User::ROLE_SUPERADMIN && $user->status === 'accepted';
        });
        Gate::define('admin', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_AKADEMIK], true)
                && $user->status === 'accepted';
        });
        Gate::define('staff', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_AKADEMIK, User::ROLE_SENSEI], true)
                && $user->status === 'accepted';
        });
        Gate::define('marketing', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_MARKETING], true)
                && $user->status === 'accepted';
        });
        Gate::define('finance', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_FINANCE], true)
                && $user->status === 'accepted';
        });
        Gate::define('jobplacement', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_JOBPLACEMENT], true)
                && $user->status === 'accepted';
        });
        Gate::define('student_documents', function (User $user) {
            return in_array($user->role, [User::ROLE_SUPERADMIN, User::ROLE_AKADEMIK, User::ROLE_MARKETING], true)
                && $user->status === 'accepted';
        });
        Gate::define('admin_area', function (User $user) {
            return $user->isAdminRole() && $user->status === 'accepted';
        });
        Gate::define('same', function (User $user, User $curr_user) {
            return $user->id == $curr_user->id;
        });

        Student::saved(function (Student $student) {
            if ($student->wasRecentlyCreated) {
                return;
            }
            if ($student->wasChanged(['pelunasan_amount', 'fee_stage_1_paid_at', 'fee_stage_2_paid_at', 'referrer_id', 'status', 'tanggal_lulus_job'])) {
                app(StudentFinanceService::class)->syncArchive($student);
            }
        });
        JobAchievement::saved(function (JobAchievement $job) {
            $student = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->find($job->student_id);
            if ($student) {
                app(StudentFinanceService::class)->syncArchive($student);
            }
        });
        JobAchievement::deleted(function (JobAchievement $job) {
            $student = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->find($job->student_id);
            if ($student) {
                app(StudentFinanceService::class)->syncArchive($student);
            }
        });
        StudentPayment::saved(function (StudentPayment $payment) {
            $student = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->find($payment->student_id);
            if ($student) {
                app(StudentFinanceService::class)->syncArchive($student);
            }
        });
        StudentPayment::deleted(function (StudentPayment $payment) {
            $student = Student::withTrashed()->withoutGlobalScope(Student::VISIBILITY_SCOPE)->find($payment->student_id);
            if ($student) {
                app(StudentFinanceService::class)->syncArchive($student);
            }
        });

        View::composer('*', function ($view) {
            $view->with('branding', app(BrandingService::class)->shared());
        });
    }
}
