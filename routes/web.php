<?php

use App\Http\Controllers\Academic\AcademicDashboardController;
use App\Http\Controllers\Academic\AchievementController;
use App\Http\Controllers\Academic\AssessmentController;
use App\Http\Controllers\Academic\AssessmentExcelController;
use App\Http\Controllers\Academic\AssessmentPeriodController;
use App\Http\Controllers\Academic\AssessmentSettingController;
use App\Http\Controllers\Academic\AttendanceController;
use App\Http\Controllers\Academic\AttendanceSettingsController;
use App\Http\Controllers\Academic\BackupController;
use App\Http\Controllers\Academic\BranchController;
use App\Http\Controllers\Academic\BrandingController;
use App\Http\Controllers\Academic\ChapterScoreController;
use App\Http\Controllers\Academic\ExamScoreController;
use App\Http\Controllers\Academic\ExamTypeController;
use App\Http\Controllers\Academic\HolidayController;
use App\Http\Controllers\Academic\LegacyMigrationController;
use App\Http\Controllers\Academic\ReportController;
use App\Http\Controllers\Academic\RunningSessionController;
use App\Http\Controllers\Academic\SchoolClassController;
use App\Http\Controllers\Academic\SettingsController;
use App\Http\Controllers\Academic\StudentController;
use App\Http\Controllers\Academic\StudentImportController;
use App\Http\Controllers\Academic\ViolationController;
use App\Http\Controllers\Academic\ViolationTypeController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\JobplacementController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PresenceController;
use App\Services\Academic\StudentExporter;
use Illuminate\Support\Facades\Route;

// splash & onboarding
Route::get('/', function () {
    return view('splash');
});
Route::get('/onboarding', function () {
    return view('onboarding');
});
// auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'try_login']);
    Route::get('/register', [AuthController::class, 'register']);
    Route::post('/register', [AuthController::class, 'create_user']);
    Route::get('/register2', [AuthController::class, 'register2']);
    Route::post('/register2', [AuthController::class, 'create_user2']);
});
Route::middleware('auth')->group(function () {
    // dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/pending', [DashboardController::class, 'pending']);
    Route::get('/view-payment/{user}', [DashboardController::class, 'view_payment'])->name('view_payment');
    Route::post('/pending', [DashboardController::class, 'pending_confirm']);
    Route::get('/dashboard/change-pass/{user}', [DashboardController::class, 'edit_password']);
    Route::put('/dashboard/change-pass/{user}', [DashboardController::class, 'update_password']);
    Route::get('/logout', [AuthController::class, 'logout']);
    // CRUD Users
    Route::redirect('/dashboard/students', '/dashboard/users');
    Route::redirect('/dashboard/referrals', '/dashboard/users');
    Route::redirect('/dashboard/admins', '/dashboard/users');
    Route::redirect('/dashboard/senseis', '/dashboard/users');
    Route::get('/dashboard/users', [DashboardController::class, 'users_index'])->name('dashboard.users');
    Route::get('/dashboard/users/create', [DashboardController::class, 'create_user_account'])->name('dashboard.users.create');
    Route::post('/dashboard/users', [DashboardController::class, 'store_user_account'])->name('dashboard.users.store');
    Route::get('/dashboard/view-user/{user}', [DashboardController::class, 'view_user'])->name('view_user');
    Route::delete('/dashboard/del-user/{user}', [DashboardController::class, 'delete_user']);
    Route::get('/dashboard/edit-user/{user}', [DashboardController::class, 'edit_user']);
    Route::put('/dashboard/edit-user/{user}', [DashboardController::class, 'update_user']);
    // Marketing
    Route::middleware('role:superadmin,admin_marketing')->group(function () {
        Route::get('/dashboard/marketing/documents/{student}', [MarketingController::class, 'documents'])->name('dashboard.marketing.documents');
        Route::post('/dashboard/marketing/documents/{student}', [MarketingController::class, 'updateDocuments'])->name('dashboard.marketing.documents.update');
        Route::post('/dashboard/marketing/verify-payment/{student}', [MarketingController::class, 'verifyPayment'])->name('dashboard.marketing.verify-payment');
    });
    // Finance
    Route::middleware('role:superadmin,admin_finance')->group(function () {
        Route::get('/dashboard/finance', [FinanceController::class, 'index'])->name('dashboard.finance.index');
        Route::post('/dashboard/finance/settings', [FinanceController::class, 'updateSettings'])->name('dashboard.finance.settings.update');
        Route::get('/dashboard/finance/{student}', [FinanceController::class, 'show'])->name('dashboard.finance.show');
        Route::post('/dashboard/finance/{student}/payments', [FinanceController::class, 'recordPayment'])->name('dashboard.finance.payments.store');
        Route::post('/dashboard/finance/{student}/pelunasan', [FinanceController::class, 'setPelunasan'])->name('dashboard.finance.pelunasan.update');
        Route::post('/dashboard/finance/{student}/fee/{stage}', [FinanceController::class, 'toggleFee'])->name('dashboard.finance.fee.toggle');
    });
    // Jobplacement
    Route::middleware('role:superadmin,admin_jobplacement')->group(function () {
        Route::get('/dashboard/jobplacement', [JobplacementController::class, 'index'])->name('dashboard.jobplacement.index');
        Route::post('/dashboard/jobplacement/{student}', [JobplacementController::class, 'update'])->name('dashboard.jobplacement.update');
    });
    // Presence
    Route::post('/presence', [PresenceController::class, 'store_presence']);
    Route::get('/presence/percentage/{user}', [PresenceController::class, 'get_presence_data']);
    Route::get('/dashboard/presences/{user}', [PresenceController::class, 'lists_presence']);
    Route::get('/dashboard/view-presence/{presence}', [PresenceController::class, 'view_presence']);
    // Notifications
    Route::get('/dashboard/notifications', [AdminNotificationController::class, 'index']);
    Route::post('/dashboard/notifications/{id}/read', [AdminNotificationController::class, 'mark_as_read']);
    // Academic
    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/', [AcademicDashboardController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('dashboard');

        Route::middleware('role:superadmin,admin_akademik')->group(function () {
            Route::get('/settings/backup', [BackupController::class, 'index'])->name('settings.backup');
            Route::get('/settings/backup/export', [BackupController::class, 'exportMitsu'])->name('settings.backup.export');
            Route::get('/settings/backup/export-sispensi', [BackupController::class, 'exportSispensi'])->name('settings.backup.export-sispensi');
        });

        Route::middleware('role:superadmin')->group(function () {
            Route::get('/settings/branding', [BrandingController::class, 'edit'])->name('settings.branding');
            Route::put('/settings/branding', [BrandingController::class, 'update'])->name('settings.branding.update');
            Route::post('/settings/branding/reset', [BrandingController::class, 'reset'])->name('settings.branding.reset');

            Route::post('/settings/backup/preview', [BackupController::class, 'preview'])->name('settings.backup.preview');
            Route::post('/settings/backup/import', [BackupController::class, 'import'])->name('settings.backup.import');

            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings/branches', [BranchController::class, 'store'])->name('settings.branches.store');
            Route::put('/settings/branches/{branch}', [BranchController::class, 'update'])->name('settings.branches.update');
            Route::delete('/settings/branches/{branch}', [BranchController::class, 'destroy'])->name('settings.branches.destroy');
            Route::post('/settings/import', [SettingsController::class, 'updateImport'])->name('settings.import.update');
            Route::post('/settings/assessment', [AssessmentSettingController::class, 'update'])->name('settings.assessment.update');
            Route::get('/settings/holidays', fn () => redirect()->route('academic.settings.index', request()->only('year')))
                ->name('settings.holidays');
            Route::post('/settings/holidays/sync', [HolidayController::class, 'sync'])->name('settings.holidays.sync');
            Route::post('/settings/attendance', [AttendanceSettingsController::class, 'update'])->name('settings.attendance.update');
            Route::post('/settings/attendance/dry-run', [AttendanceSettingsController::class, 'dryRun'])->name('settings.attendance.dry-run');
        });
        Route::get('/classes', [SchoolClassController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('classes.index');
        Route::get('/periods', [AssessmentPeriodController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('periods.index');
        Route::get('/exam-types', [ExamTypeController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('exam-types.index');
        Route::get('/assessments', [AssessmentController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.index');
        Route::post('/assessments/exam-score', [ExamScoreController::class, 'upsert'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.exam-score.upsert');
        Route::post('/assessments/chapter-score', [ChapterScoreController::class, 'upsert'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.chapter-score.upsert');
        Route::get('/assessments/history', [AssessmentController::class, 'history'])
            ->middleware('role:superadmin,admin_akademik')->name('assessments.history');
        Route::get('/assessments/export', [AssessmentExcelController::class, 'export'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.export');
        Route::get('/assessments/import/template', [AssessmentExcelController::class, 'template'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.import.template');
        Route::post('/assessments/import/preview', [AssessmentExcelController::class, 'preview'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.import.preview');
        Route::post('/assessments/import', [AssessmentExcelController::class, 'store'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('assessments.import.store');

        // Kehadiran
        Route::get('/attendances', [AttendanceController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('attendances.index');
        Route::post('/attendances', [AttendanceController::class, 'upsert'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('attendances.upsert');
        Route::get('/attendances/monthly', [AttendanceController::class, 'monthly'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('attendances.monthly');
        Route::post('/attendances/monthly/snapshot', [AttendanceController::class, 'snapshot'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.monthly.snapshot');
        Route::post('/attendances/monthly/restore', [AttendanceController::class, 'restore'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.monthly.restore');
        Route::post('/attendances/monthly/bulk-manual', [AttendanceController::class, 'bulkManual'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.monthly.bulk-manual');
        Route::post('/attendances/monthly/bulk-auto', [AttendanceController::class, 'bulkAuto'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.monthly.bulk-auto');
        Route::post('/attendances/monthly', [AttendanceController::class, 'saveMonthly'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.monthly.save');
        Route::delete('/attendances/{attendance}', [AttendanceController::class, 'destroy'])
            ->middleware('role:superadmin,admin_akademik')->name('attendances.destroy');

        // Kedisiplinan
        Route::get('/violations', [ViolationController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('violations.index');
        Route::get('/violations/{violation}/evidence', [ViolationController::class, 'evidence'])
            ->middleware(['role:superadmin,admin_akademik,sensei', 'signed'])->name('violations.evidence');
        Route::post('/violations', [ViolationController::class, 'store'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('violations.store');
        Route::put('/violations/{violation}', [ViolationController::class, 'update'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('violations.update');
        Route::delete('/violations/{violation}', [ViolationController::class, 'destroy'])
            ->middleware('role:superadmin,admin_akademik')->name('violations.destroy');

        Route::post('/violations/types', [ViolationTypeController::class, 'store'])
            ->middleware('role:superadmin,admin_akademik')->name('violations.types.store');
        Route::put('/violations/types/{violationType}', [ViolationTypeController::class, 'update'])
            ->middleware('role:superadmin,admin_akademik')->name('violations.types.update');
        Route::post('/violations/types/{violationType}/toggle', [ViolationTypeController::class, 'toggle'])
            ->middleware('role:superadmin,admin_akademik')->name('violations.types.toggle');

        // Tes fisik lari
        Route::get('/running', [RunningSessionController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('running.index');
        Route::post('/running', [RunningSessionController::class, 'store'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('running.store');
        Route::post('/running/weeks', [RunningSessionController::class, 'saveWeeks'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('running.weeks');
        Route::put('/running/{running}', [RunningSessionController::class, 'update'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('running.update');
        Route::delete('/running/{running}', [RunningSessionController::class, 'destroy'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('running.destroy');

        // Capaian JFT dan job
        Route::get('/achievements', [AchievementController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('achievements.index');
        Route::post('/achievements', [AchievementController::class, 'save'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('achievements.save');
        Route::post('/achievements/jft', [AchievementController::class, 'upsertJft'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('achievements.jft');
        Route::post('/achievements/job', [AchievementController::class, 'upsertJob'])
            ->middleware('role:superadmin,admin_jobplacement')->name('achievements.job');

        Route::middleware('role:superadmin,admin_akademik')->group(function () {
            Route::post('/periods', [AssessmentPeriodController::class, 'store'])->name('periods.store');
            Route::put('/periods/{period}', [AssessmentPeriodController::class, 'update'])->name('periods.update');
            Route::delete('/periods/{period}', [AssessmentPeriodController::class, 'destroy'])->name('periods.destroy');
            Route::post('/periods/{period}/lock', [AssessmentPeriodController::class, 'lock'])->name('periods.lock');
            Route::post('/periods/{period}/unlock', [AssessmentPeriodController::class, 'unlock'])->name('periods.unlock');

            Route::post('/exam-types', [ExamTypeController::class, 'store'])->name('exam-types.store');
            Route::put('/exam-types/{examType}', [ExamTypeController::class, 'update'])->name('exam-types.update');
            Route::post('/exam-types/{examType}/toggle', [ExamTypeController::class, 'toggle'])->name('exam-types.toggle');
            Route::delete('/exam-types/{examType}', [ExamTypeController::class, 'destroy'])->name('exam-types.destroy');
        });

        Route::middleware('role:superadmin,admin_akademik')->group(function () {
            Route::post('/classes/{class}/status', [SchoolClassController::class, 'updateStatus'])->name('classes.status.update');
            Route::post('/classes/{class}/copy-config', [SchoolClassController::class, 'copyConfig'])->name('classes.copy-config');
            Route::post('/classes', [SchoolClassController::class, 'store'])->name('classes.store');
            Route::put('/classes/{class}', [SchoolClassController::class, 'update'])->name('classes.update');
            Route::delete('/classes/{class}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

            Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
            Route::post('/students', [StudentController::class, 'store'])->name('students.store');
            Route::get('/students/import', [StudentImportController::class, 'form'])->name('students.import.form');
            Route::post('/students/import/preview', [StudentImportController::class, 'preview'])->name('students.import.preview');
            Route::post('/students/import', [StudentImportController::class, 'store'])->name('students.import.store');
            Route::get('/students/template', [StudentImportController::class, 'template'])->name('students.template');
            Route::get('/students/template.xlsx', fn (StudentExporter $exporter) => $exporter->excelTemplate())->name('students.template.xlsx');
            Route::get('/students/migration', [LegacyMigrationController::class, 'form'])->name('students.migration.form');
            Route::post('/students/migration', [LegacyMigrationController::class, 'store'])->name('students.migration.store');
            Route::post('/students/{student}/account', [StudentController::class, 'createAccount'])->name('students.account.store');
            Route::put('/students/{student}/referrer', [StudentController::class, 'updateReferrer'])->name('students.referrer.update');
        });

        Route::get('/students/{student}/document/{field}', [StudentController::class, 'document'])
            ->middleware(['role:superadmin,admin_akademik,admin_marketing', 'signed'])
            ->name('students.document');

        Route::get('/students', [StudentController::class, 'index'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('students.index');
        Route::get('/students/export', [StudentImportController::class, 'export'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('students.export');
        Route::get('/students/{student}/summary', [StudentController::class, 'summary'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('students.summary');
        Route::get('/students/{student}', [StudentController::class, 'show'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('students.show');

        Route::middleware('role:superadmin,admin_akademik')->group(function () {
            Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
            Route::post('/students/{id}/restore', [StudentController::class, 'restore'])->name('students.restore');
            Route::post('/students/{student}/link', [StudentController::class, 'linkAccount'])->name('students.link');
            Route::delete('/students/{student}/link', [StudentController::class, 'unlinkAccount'])->name('students.unlink');
        });

        // Rapor
        Route::get('/reports/me', [ReportController::class, 'self'])->name('reports.self');
        Route::get('/reports/class/export', [ReportController::class, 'exportClass'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('reports.class.export');
        Route::get('/reports/class', [ReportController::class, 'classRecap'])
            ->middleware('role:superadmin,admin_akademik,sensei')->name('reports.class');
        Route::get('/reports/student/{student}', [ReportController::class, 'student'])->name('reports.student');
    });
});
Route::get('/presence', [PresenceController::class, 'scan'])->name('presence.scan');
Route::get('/presence-qr/{id}', [PresenceController::class, 'generate_presence_qr']);
