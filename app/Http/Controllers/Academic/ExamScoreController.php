<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use App\Models\Student;
use App\Services\Academic\GradeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamScoreController extends Controller
{
    public function upsert(Request $request, GradeEntryService $grades): JsonResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'percobaan' => ['required', 'integer', 'min:0', 'max:2'],
            'nilai' => ['nullable'],
            'konfirmasi' => ['nullable', 'boolean'],
        ]);

        $student = Student::query()->with('schoolClass')->findOrFail($data['student_id']);
        $type = ExamType::findOrFail($data['exam_type_id']);

        $result = $grades->saveExam(
            $student,
            $type,
            (int) $data['percobaan'],
            $data['nilai'] ?? null,
            $request->boolean('konfirmasi'),
        );

        return response()->json([
            'ok' => true,
            'nilai' => $result['nilai'],
            'average' => $result['average'],
        ]);
    }
}
