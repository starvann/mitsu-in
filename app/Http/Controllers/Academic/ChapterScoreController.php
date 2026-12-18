<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AssessmentCategory;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Academic\GradeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChapterScoreController extends Controller
{
    public function upsert(Request $request, GradeEntryService $grades): JsonResponse
    {
        Gate::authorize('staff');

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kategori' => ['required', Rule::in([
                AssessmentCategory::KANJI->value,
                AssessmentCategory::KOTOBA->value,
            ])],
            'bab' => ['required', 'integer', 'between:1,50'],
            'nilai' => ['nullable'],
            'konfirmasi' => ['nullable', 'boolean'],
        ]);

        $student = Student::query()->with('schoolClass')->findOrFail($data['student_id']);
        $kategori = AssessmentCategory::from($data['kategori']);

        $result = $grades->saveChapter(
            $student,
            $kategori,
            (int) $data['bab'],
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
