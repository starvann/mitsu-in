<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ExamScore;
use App\Models\RunningSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Violation;
use App\Services\Academic\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');

        return view('academic.settings.backup', [
            'stats' => session('backup_stats'),
            'counts' => $this->counts(),
        ]);
    }

    public function exportMitsu(BackupService $backup): StreamedResponse
    {
        Gate::authorize('admin');

        $payload = $backup->export();

        return response()->streamDownload(
            fn () => print json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'mitsu-in-backup-'.now()->format('Y-m-d-His').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function exportSispensi(BackupService $backup): StreamedResponse
    {
        Gate::authorize('admin');

        $payload = $backup->exportSispensi();

        return response()->streamDownload(
            fn () => print json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sispensi-backup-'.now()->format('Y-m-d-His').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function preview(Request $request, BackupService $backup)
    {
        Gate::authorize('superadmin');

        $request->validate([
            'file' => ['required', 'file', 'max:51200'],
        ]);

        try {
            $payload = $backup->readFile($request->file('file')->getRealPath());
            $preview = $backup->preview($payload);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        $token = Str::uuid()->toString();
        Cache::put('backup_preview_'.$token, $payload, now()->addMinutes(30));

        return view('academic.settings.backup', [
            'stats' => session('backup_stats'),
            'counts' => $this->counts(),
            'backupPreview' => $preview,
            'backupToken' => $token,
        ]);
    }

    public function import(Request $request, BackupService $backup): RedirectResponse
    {
        Gate::authorize('superadmin');

        $request->validate([
            'file' => ['nullable', 'required_without:token', 'file', 'max:51200'],
            'token' => ['nullable', 'required_without:file', 'string'],
            'overwrite_conflicts' => ['nullable', 'boolean'],
        ]);

        try {
            if ($request->filled('token')) {
                $payload = Cache::pull('backup_preview_'.$request->input('token'));
                if (! is_array($payload)) {
                    throw new RuntimeException('Sesi pratinjau sudah kedaluwarsa. Unggah ulang berkas backup.');
                }
            } else {
                $payload = $backup->readFile($request->file('file')->getRealPath());
            }

            $stats = $backup->import($payload, [
                'overwrite_conflicts' => $request->boolean('overwrite_conflicts'),
            ]);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()->route('academic.settings.backup')->with([
            'success' => "Restore selesai: {$stats['dibuat']} dibuat, {$stats['diperbarui']} diperbarui, {$stats['dilewati']} dilewati, {$stats['gagal']} gagal.",
            'backup_stats' => $stats,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'students' => Student::withTrashed()->count(),
            'classes' => SchoolClass::count(),
            'exam_scores' => ExamScore::count(),
            'violations' => Violation::count(),
            'running_sessions' => RunningSession::count(),
        ];
    }
}
