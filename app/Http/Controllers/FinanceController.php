<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentPayment;
use App\Services\StudentFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request, StudentFinanceService $finance): View
    {
        Gate::authorize('finance');

        $archived = $request->boolean('arsip') || $request->boolean('archived');
        $keyword = trim((string) $request->query('q', ''));
        $referrerFilter = (string) $request->query('referrer', '');
        if (! in_array($referrerFilter, ['with', 'without'], true)) {
            $referrerFilter = '';
        }

        $students = Student::query()
            ->visibleForDisplay()
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->when($referrerFilter === 'with', fn ($query) => $query->whereNotNull('referrer_id'))
            ->when($referrerFilter === 'without', fn ($query) => $query->whereNull('referrer_id'))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('nama', 'like', "%{$keyword}%")
                        ->orWhere('nis', 'like', "%{$keyword}%")
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$keyword}%"));
                });
            })
            ->with(['payments', 'job', 'user', 'branch'])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $summaries = [];
        foreach ($students as $student) {
            $summaries[$student->id] = $finance->summary($student);
        }

        return view('users.dashboard.finance.index', [
            'students' => $students,
            'summaries' => $summaries,
            'archived' => $archived,
            'keyword' => $keyword,
            'referrerFilter' => $referrerFilter,
            'activeCount' => Student::query()->visibleForDisplay()->whereNull('archived_at')->count(),
            'archivedCount' => Student::query()->visibleForDisplay()->whereNotNull('archived_at')->count(),
            'settings' => $finance->settings(),
        ]);
    }

    public function updateSettings(Request $request, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');

        $data = $request->validate([
            'package_total' => ['required', 'integer', 'min:1', 'max:999999999'],
            'registration_fee' => ['required', 'integer', 'min:1', 'max:999999999'],
        ]);

        if ((int) $data['registration_fee'] > (int) $data['package_total']) {
            return back()
                ->withErrors(['registration_fee' => 'Pembayaran awal tidak boleh melebihi total paket.'])
                ->withInput();
        }

        $finance->updateSettings((int) $data['package_total'], (int) $data['registration_fee']);

        return redirect()->route('dashboard.finance.index')->with('success', 'Pengaturan nominal pembayaran disimpan.');
    }

    public function show(Student $student, StudentFinanceService $finance): View
    {
        Gate::authorize('finance');
        abort_if($student->hasPendingAccount(), 404);

        $student->load(['payments.recorder', 'job', 'user', 'branch', 'referrer']);

        return view('users.dashboard.finance.show', [
            'student' => $student,
            'summary' => $finance->summary($student),
        ]);
    }

    public function recordPayment(Request $request, Student $student, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_if($student->hasPendingAccount(), 404);

        $data = $request->validate([
            'type' => ['required', Rule::in([
                StudentPayment::TYPE_PENDAFTARAN,
                StudentPayment::TYPE_LANJUTAN,
                StudentPayment::TYPE_PELUNASAN,
            ])],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $finance->recordPayment(
            $student,
            $data['type'],
            (int) $data['amount'],
            $data['paid_at'],
            $data['note'] ?? null,
            Auth::id(),
        );

        return redirect()->route('dashboard.finance.show', $student)->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function setPelunasan(Request $request, Student $student, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_if($student->hasPendingAccount(), 404);

        $data = $request->validate([
            'pelunasan_amount' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);

        $finance->setPelunasanTarget($student, (int) $data['pelunasan_amount']);

        return redirect()->route('dashboard.finance.show', $student)->with('success', 'Nominal pelunasan tahap 2 disimpan.');
    }

    public function toggleFee(Request $request, Student $student, int $stage, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_if($student->hasPendingAccount(), 404);
        abort_unless(in_array($stage, [1, 2], true), 404);

        $data = $request->validate([
            'paid' => ['required', 'boolean'],
        ]);

        $ok = $finance->setFeeStagePaid($student, $stage, (bool) $data['paid']);
        if (! $ok) {
            return back()->withErrors([
                'fee' => $student->referrer_id
                    ? 'Syarat kelayakan fee referrer tahap '.$stage.' belum terpenuhi.'
                    : 'Siswa ini tidak memiliki referrer.',
            ]);
        }

        return redirect()->route('dashboard.finance.show', $student)->with('success', 'Indikator fee referrer diperbarui.');
    }
}
