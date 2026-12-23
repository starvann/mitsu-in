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

        $students = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('nama', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->with(['payments', 'studentProfile.job'])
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
            'activeCount' => User::where('role', User::ROLE_STUDENT)->whereNull('archived_at')->count(),
            'archivedCount' => User::where('role', User::ROLE_STUDENT)->whereNotNull('archived_at')->count(),
        ]);
    }

    public function show(User $user, StudentFinanceService $finance): View
    {
        Gate::authorize('finance');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $user->load(['payments.recorder', 'studentProfile.job', 'referrer']);

        return view('users.dashboard.finance.show', [
            'student' => $user,
            'summary' => $finance->summary($user),
        ]);
    }

    public function recordPayment(Request $request, User $user, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $data = $request->validate([
            'type' => ['required', Rule::in([StudentPayment::TYPE_LANJUTAN, StudentPayment::TYPE_PELUNASAN])],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $finance->recordPayment(
            $user,
            $data['type'],
            (int) $data['amount'],
            $data['paid_at'],
            $data['note'] ?? null,
            Auth::id(),
        );

        return redirect()->route('dashboard.finance.show', $user)->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function setPelunasan(Request $request, User $user, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $data = $request->validate([
            'pelunasan_amount' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);

        $finance->setPelunasanTarget($user, (int) $data['pelunasan_amount']);

        return redirect()->route('dashboard.finance.show', $user)->with('success', 'Nominal pelunasan tahap 2 disimpan.');
    }

    public function toggleFee(Request $request, User $user, int $stage, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('finance');
        abort_unless($user->role === User::ROLE_STUDENT, 404);
        abort_unless(in_array($stage, [1, 2], true), 404);

        $data = $request->validate([
            'paid' => ['required', 'boolean'],
        ]);

        $ok = $finance->setFeeStagePaid($user, $stage, (bool) $data['paid']);
        if (! $ok) {
            return back()->withErrors([
                'fee' => $user->referrer_id
                    ? 'Syarat kelayakan fee referrer tahap '.$stage.' belum terpenuhi.'
                    : 'Siswa ini tidak memiliki referrer.',
            ]);
        }

        return redirect()->route('dashboard.finance.show', $user)->with('success', 'Indikator fee referrer diperbarui.');
    }
}
