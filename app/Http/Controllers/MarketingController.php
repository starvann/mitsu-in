<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Services\StudentFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class MarketingController extends Controller
{
    public function documents(User $user): View
    {
        Gate::authorize('marketing');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $student = $user->studentProfile;
        $documentUrls = [];
        if ($student) {
            foreach (array_keys(Student::DOCUMENT_FIELDS) as $field) {
                $value = (string) ($student->{$field} ?? '');
                if ($value === '') {
                    $documentUrls[$field] = null;
                } elseif ($student->hasLegacyDocumentUrl($field)) {
                    $documentUrls[$field] = $value;
                } elseif ($student->hasStoredDocument($field) && Storage::disk('local')->exists($value)) {
                    $documentUrls[$field] = URL::temporarySignedRoute(
                        'academic.students.document',
                        now()->addMinutes(10),
                        ['student' => $student->id, 'field' => $field],
                    );
                } else {
                    $documentUrls[$field] = null;
                }
            }
        }

        return view('users.dashboard.marketing.documents', [
            'user' => $user,
            'student' => $student,
            'documentLabels' => Student::DOCUMENT_FIELDS,
            'documentUrls' => $documentUrls,
        ]);
    }

    public function updateDocuments(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('marketing');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $student = $user->studentProfile;
        if (! $student) {
            return back()->withErrors(['document' => 'Akun siswa ini belum tertaut ke data siswa akademik.']);
        }

        $rules = [];
        foreach (array_keys(Student::DOCUMENT_FIELDS) as $field) {
            $rules[$field] = $request->hasFile($field)
                ? ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']
                : ['nullable', 'string', 'max:2000'];
        }
        $request->validate($rules);

        foreach (Student::DOCUMENT_FIELDS as $field => $label) {
            if (! $request->hasFile($field)) {
                continue;
            }
            $file = $request->file($field);
            $old = (string) ($student->{$field} ?? '');
            if ($old !== '' && $student->hasStoredDocument($field)) {
                Storage::disk('local')->delete($old);
            }
            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $path = $file->storeAs(
                'student-documents/'.$student->id,
                $field.'-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$extension,
                'local',
            );
            $student->forceFill([$field => $path])->save();
        }

        return redirect()->route('dashboard.marketing.documents', $user)->with('success', 'Dokumen siswa berhasil diperbarui.');
    }

    public function verifyPayment(User $user, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('marketing');
        abort_unless($user->role === User::ROLE_STUDENT, 404);

        $finance->verifyInitialPayment($user, Auth::id());

        return back()->with('success', 'Pembayaran awal Rp500.000 terverifikasi. Status siswa menjadi terdaftar.');
    }
}
