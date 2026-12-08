<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;

class AcademicDashboardController extends Controller
{
    public function index()
    {
        Gate::authorize('staff');

        return view('academic.dashboard', [
            'totalStudents' => Student::count(),
            'totalClasses' => SchoolClass::count(),
            'activeStudents' => Student::aktif()->count(),
            'linkedAccounts' => Student::whereNotNull('user_id')->count(),
            'openPeriods' => AssessmentPeriod::where('status', 'berjalan')->count(),
            'recentStudents' => Student::with('schoolClass')->latest()->limit(8)->get(),
        ]);
    }
}
