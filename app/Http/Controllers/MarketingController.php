<?php

namespace App\Http\Controllers;

use App\Models\Student;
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
    public function documents(Student $student, StudentFinanceService $finance): View
    {
        Gate::authorize('marketing');

        $student->load('user');
        $documentUrls = [];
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

        return view('users.dashboard.marketing.documents', [
            'student' => $student,
            'documentLabels' => Student::DOCUMENT_FIELDS,
            'documentUrls' => $documentUrls,
            'registrationFee' => $finance->registrationFee(),
            'packageTotal' => $finance->packageTotal(),
        ]);
    }

    public function updateDocuments(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('marketing');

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

        return redirect()->route('dashboard.marketing.documents', $student)->with('success', 'Dokumen siswa berhasil diperbarui.');
    }

    public function verifyPayment(Student $student, StudentFinanceService $finance): RedirectResponse
    {
        Gate::authorize('marketing');

        $finance->verifyInitialPayment($student, Auth::id());

        return back()->with('success', 'Pembayaran awal Rp'.number_format($finance->registrationFee(), 0, ',', '.').' terverifikasi. Status siswa menjadi terdaftar.');
    }
}
