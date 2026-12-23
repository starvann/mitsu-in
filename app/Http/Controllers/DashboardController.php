<?php

namespace App\Http\Controllers;

use App\Events\PaymentProofUpdated;
use App\Models\Branch;
use App\Models\PaymentProof;
use App\Models\Presence;
use App\Models\Student;
use App\Models\User;
use App\Services\PublicFileService;
use App\Services\StudentFinanceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(Request $req)
    {
        $user = Auth::user();
        if ($user->status == 'pending') {
            return redirect('pending');
        }
        if ($user->isAdminRole()) {
            if ($user->status == 'pending') {
                Auth::logout();
                $req->session()->invalidate();
                $req->session()->regenerateToken();

                return redirect('/login')->withErrors(['Admin tidak terverifikasi!']);
            }

            $finance = app(StudentFinanceService::class);

            return view('users.dashboard.admn', [
                'packageTotal' => $finance->packageTotal(),
                'registrationFee' => $finance->registrationFee(),
            ]);
        } elseif ($user->role === 'refl') {
            $finance = app(StudentFinanceService::class);
            $archived = $req->boolean('arsip') || $req->boolean('archived');
            $refUsers = Student::query()
                ->where('referrer_id', $user->id)
                ->with(['payments', 'job', 'user'])
                ->orderByDesc('created_at')
                ->get()
                ->map(function (Student $ref) use ($finance) {
                    $summary = $finance->summary($ref);

                    return [
                        'student' => $ref,
                        'joined_at' => $ref->created_at,
                        'stage_1_paid' => $summary['fee_stage_1_paid'],
                        'stage_2_paid' => $summary['fee_stage_2_paid'],
                        'pencairan' => $summary['pencairan'],
                        'paid' => $summary['total_complete'],
                    ];
                });

            $activeRefUsers = $refUsers->filter(fn (array $row): bool => $row['student']->archived_at === null)->values();
            $archivedRefUsers = $refUsers->filter(fn (array $row): bool => $row['student']->archived_at !== null)->values();
            $visibleRefUsers = $archived ? $archivedRefUsers : $activeRefUsers;
            $paidCount = $activeRefUsers->where('paid', true)->count();

            return view('users.dashboard.refl', [
                'refUsers' => $visibleRefUsers,
                'user' => $user,
                'archived' => $archived,
                'activeCount' => $activeRefUsers->count(),
                'archivedCount' => $archivedRefUsers->count(),
                'packageTotal' => $finance->packageTotal(),
                'summary' => [
                    'referrals' => $activeRefUsers->count(),
                    'paid' => $paidCount,
                    'unpaid' => $activeRefUsers->count() - $paidCount,
                ],
            ]);
        } elseif ($user->role === 'sensei') {
            return view('users.dashboard.sensei');
        } else {
            $token = PresenceController::get_presence_token(Auth::id());
            $status = Presence::select('status')->where('user_id', Auth::id())->whereBetween('created_at', [today()->startOfDay(), today()->endOfDay()])->first();

            return view('users.dashboard.stdn', [
                'token' => $token,
                'user' => Auth::user(), 'hasPresence' => boolval($status),
                'status' => is_null($status) ? null : $status['status'],
            ]);
        }
    }

    // users
    public const USER_TABS = [
        'stdn' => 'Siswa',
        'refl' => 'Referrer',
        'superadmin' => 'Superadmin',
        'admin_akademik' => 'Admin Akademik',
        'admin_marketing' => 'Admin Marketing',
        'admin_finance' => 'Admin Finance',
        'admin_jobplacement' => 'Admin Jobplacement',
        'sensei' => 'Sensei',
    ];

    public function users_index(Request $req)
    {
        Gate::authorize('admin_area');

        $tab = (string) $req->input('tab', 'stdn');
        if (! array_key_exists($tab, self::USER_TABS)) {
            $tab = 'stdn';
        }
        if (Auth::user()->role === User::ROLE_MARKETING) {
            $tab = User::ROLE_STUDENT;
        }

        return $this->render_users($req, $tab);
    }

    private function render_users(Request $req, string $tab)
    {
        Gate::authorize('admin_area');

        $keyword = trim((string) $req->input('q', ''));
        $status = (string) $req->input('status', '');
        $branchId = (string) $req->input('branch_id', '');
        $archived = $req->boolean('archived') || $req->boolean('arsip');

        $isMarketing = Auth::user()->role === User::ROLE_MARKETING;
        $users = User::query()
            ->with('userDetail.branch')
            ->where('role', $tab)
            ->when($tab === User::ROLE_STUDENT, function ($query) use ($archived, $isMarketing) {
                if (! $isMarketing) {
                    $query->where('status', 'accepted');
                }
                if ($archived) {
                    $query->whereHas('studentProfile', fn ($student) => $student->whereNotNull('archived_at'));
                } else {
                    $query->whereDoesntHave('studentProfile', fn ($student) => $student->whereNotNull('archived_at'));
                }
            })
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('nama', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->when(in_array($status, ['pending', 'accepted'], true), fn ($query) => $query->where('status', $status))
            ->when($branchId !== '', fn ($query) => $query->whereHas('userDetail', fn ($detail) => $detail->where('branch_id', $branchId)))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $counts = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $tabs = Auth::user()->role === User::ROLE_MARKETING
            ? [User::ROLE_STUDENT => self::USER_TABS[User::ROLE_STUDENT]]
            : self::USER_TABS;

        return view('users.dashboard.users.index', [
            'users' => $users,
            'tabs' => $tabs,
            'tab' => $tab,
            'keyword' => $keyword,
            'status' => $status,
            'branchId' => $branchId,
            'archived' => $archived,
            'branches' => Branch::query()->orderBy('nama')->get(),
            'counts' => $counts,
        ]);
    }

    private function backUrlFor(User $user): string
    {
        return match ($user->role) {
            'stdn' => url('dashboard/users').'?tab=stdn',
            'refl' => url('dashboard/users').'?tab=refl',
            'superadmin' => url('dashboard/users').'?tab=superadmin',
            'admin_akademik' => url('dashboard/users').'?tab=admin_akademik',
            'admin_marketing' => url('dashboard/users').'?tab=admin_marketing',
            'admin_finance' => url('dashboard/users').'?tab=admin_finance',
            'admin_jobplacement' => url('dashboard/users').'?tab=admin_jobplacement',
            'sensei' => url('dashboard/users').'?tab=sensei',
            default => url('dashboard/users').'?tab=stdn',
        };
    }

    private function canManageUser(User $actor, User $target): bool
    {
        if ($actor->status !== 'accepted') {
            return false;
        }
        if ($actor->id === $target->id) {
            return true;
        }
        if ($actor->role === User::ROLE_SUPERADMIN) {
            return true;
        }
        if ($actor->role === User::ROLE_MARKETING) {
            return $target->role === User::ROLE_STUDENT;
        }

        return false;
    }

    public function edit_user(User $user)
    {
        abort_unless($this->canManageUser(Auth::user(), $user), 403);
        $actor = Auth::user();
        $user->load('userDetail.branch');
        $canManageStatus = $actor->role === User::ROLE_SUPERADMIN;
        $data = [
            'user' => $user,
            'isAdmin' => true,
            'canManageStatus' => $canManageStatus,
            'canEditRole' => $actor->role === User::ROLE_SUPERADMIN,
            'canEditReferrerType' => $actor->role === User::ROLE_SUPERADMIN,
            'back_url' => $this->backUrlFor($user),
            'branches' => Branch::query()->orderBy('nama')->get(),
        ];

        return view('users.dashboard.users.edit', $data);
    }

    public function view_user(User $user)
    {
        abort_unless($this->canViewUser(Auth::user(), $user), 403);
        $user->load('userDetail.branch');
        $data = [
            'user' => $user,
            'back_url' => $this->backUrlFor($user),
            'canManageUser' => $this->canManageUser(Auth::user(), $user),
            'canManageStatus' => Auth::user()->role === User::ROLE_SUPERADMIN
                && $this->canManageUser(Auth::user(), $user),
        ];
        if ($user->role === User::ROLE_STUDENT) {
            $student = $user->studentProfile()->with(['referrer', 'branch'])->first();
            $data['studentProfile'] = $student;
            $data['referrerUser'] = $student?->referrer;
            $data['referrer_id'] = $student?->referrer_id;
        } elseif ($user->role === User::ROLE_REFERRER) {
            $data['ref_users_count'] = Student::query()
                ->where('referrer_id', $user->id)
                ->whereNull('archived_at')
                ->count();
        }

        return view('users.dashboard.users.view', $data);
    }

    private function canViewUser(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }
        if ($actor->status !== 'accepted' || ! $actor->isAdminRole()) {
            return false;
        }
        if ($actor->role === User::ROLE_MARKETING) {
            return $target->role === User::ROLE_STUDENT;
        }
        if ($target->role === User::ROLE_STUDENT && $target->status !== 'accepted') {
            return false;
        }

        return true;
    }

    public function delete_user(User $user)
    {
        Gate::authorize('superadmin');
        $files = app(PublicFileService::class);
        foreach ($user->presences()->pluck('doc_xtra') as $file) {
            $files->delete($file);
        }
        if ($user->paymentProof) {
            $files->delete($user->paymentProof->file);
        }
        $photo = $user->photoPath();
        $user->delete();
        if ($photo !== 'profiles/default.webp') {
            $files->delete($photo);
        }

        return redirect('/dashboard/users')->with('success', 'User telah dihapus.');
    }

    public function create_user_account()
    {
        Gate::authorize('superadmin');

        return view('users.dashboard.users.create', [
            'roles' => array_diff_key(User::ROLE_LABELS, [User::ROLE_STUDENT => true]),
        ]);
    }

    public function store_user_account(Request $req)
    {
        Gate::authorize('superadmin');

        $allowedRoles = array_values(array_diff(array_keys(User::ROLE_LABELS), [User::ROLE_STUDENT]));
        $data = $req->validate([
            'nama' => ['required', 'string', 'min:3'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'no_hp' => ['required', 'string', 'digits_between:9,16'],
            'tanggal_lahir' => ['required', Rule::date()->before(today()->subYears(16))],
            'role' => ['required', Rule::in($allowedRoles)],
            'referrer_type' => ['nullable', 'required_if:role,'.User::ROLE_REFERRER, Rule::in(['perorangan', 'sekolah'])],
        ]);

        if ($data['role'] === User::ROLE_REFERRER) {
            if ($data['referrer_type'] === 'sekolah') {
                $schoolExists = User::query()
                    ->where('role', User::ROLE_REFERRER)
                    ->where('referrer_type', 'sekolah')
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($data['nama']))])
                    ->exists();
                if ($schoolExists) {
                    throw ValidationException::withMessages([
                        'nama' => 'Sekolah ini sudah memiliki akun referrer.',
                    ]);
                }
            }
            $code = Str::random(8);
            while (User::where('kode_ref_saya', $code)->exists()) {
                $code = Str::random(8);
            }
            $data['kode_ref_saya'] = $code;
        } else {
            unset($data['referrer_type']);
        }

        $data['password'] = Hash::make($data['password']);
        $data['status'] = 'accepted';
        User::create($data);

        return redirect()
            ->route('dashboard.users', ['tab' => $data['role']])
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function update_user(Request $req, User $user)
    {
        abort_unless($this->canManageUser(Auth::user(), $user), 403);
        $actor = Auth::user();
        $canManageStatus = $actor->role === User::ROLE_SUPERADMIN;
        $canManageRole = $actor->role === User::ROLE_SUPERADMIN;

        if ($req->has('stat_only')) {
            abort_unless($canManageStatus, 403);
            $data = $req->validate([
                'status' => ['required', Rule::in(['pending', 'accepted'])],
            ]);
            $user->update($data);

            return redirect("dashboard/view-user/$user->id")->with('success', 'Berhasil update!');
        }

        $rules = [];
        $baseRules = [];
        if ($canManageStatus) {
            $baseRules['status'] = ['sometimes', 'required', Rule::in(['pending', 'accepted'])];
        }
        if ($canManageRole) {
            $baseRules['role'] = ['sometimes', 'required', Rule::in(array_keys(User::ROLE_LABELS))];
            $baseRules['referrer_type'] = ['nullable', Rule::in(['perorangan', 'sekolah'])];
        }
        $is_any_field_filled = ! empty($req->input('relasi_di_jepang.nama')) or ! empty($req->input('relasi_di_jepang.hubungan'))
        or ! empty($req->input('relasi_di_jepang.usia')) or ! empty($req->input('relasi_di_jepang.pekerjaan'))
        or ! empty($req->input('relasi_di_jepang.alamat'));
        if ($is_any_field_filled) {
            $rules = [
                'relasi_di_jepang' => 'required|array',
                'relasi_di_jepang.nama' => 'required|string|min:3',
                'relasi_di_jepang.hubungan' => 'required|string|min:3',
                'relasi_di_jepang.pekerjaan' => 'required|string|min:3',
                'relasi_di_jepang.usia' => 'required|numeric|integer|max_digits:3',
                'relasi_di_jepang.alamat' => 'required|string|min:3',
            ];
        }
        if ($req->has('gambar_profil')) {
            $baseRules += ['gambar_profil' => 'file|image|max:2048'];
        }
        $baseUserData = $req->validate(array_merge($baseRules, [
            'nama' => 'required|string|min:3',
            'gambar_profil' => 'nullable|file|image|max:2048',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => 'required|string|digits_between:9,16',
            'tanggal_lahir' => ['required', Rule::date()->before(today()->subYears(16))],
            'gender' => ['required', Rule::in(['laki-laki', 'perempuan'])],
        ]));
        if ($req->hasFile('gambar_profil')) {
            $baseUserData['gambar_profil'] = $req->file('gambar_profil')->store('profiles');
        } else {
            unset($baseUserData['gambar_profil']);
        }
        $targetRole = $baseUserData['role'] ?? $user->role;
        if ($targetRole === User::ROLE_STUDENT && $user->role !== User::ROLE_STUDENT) {
            throw ValidationException::withMessages([
                'role' => 'Akun siswa harus dibuat dari data siswa.',
            ]);
        }
        $referrerType = $user->referrer_type;
        if ($targetRole === User::ROLE_REFERRER) {
            if ($canManageRole) {
                $referrerType = $baseUserData['referrer_type'] ?? $user->referrer_type ?? 'perorangan';
                $baseUserData['referrer_type'] = $referrerType;
            } else {
                unset($baseUserData['referrer_type']);
            }
            if ($referrerType === 'sekolah') {
                $name = $baseUserData['nama'] ?? $user->nama;
                $schoolExists = User::query()
                    ->where('role', User::ROLE_REFERRER)
                    ->where('referrer_type', 'sekolah')
                    ->where('id', '!=', $user->id)
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($name))])
                    ->exists();
                if ($schoolExists) {
                    throw ValidationException::withMessages([
                        'nama' => 'Sekolah ini sudah memiliki akun referrer.',
                    ]);
                }
            }
            if (empty($user->kode_ref_saya)) {
                $code = Str::random(8);
                while (User::where('kode_ref_saya', $code)->exists()) {
                    $code = Str::random(8);
                }
                $baseUserData['kode_ref_saya'] = $code;
            }
        } else {
            unset($baseUserData['referrer_type']);
        }

        $userDetailData = $this->validateUserDetail($req, $rules, $targetRole, $is_any_field_filled);
        if ($req->hasFile('gambar_profil')) {
            $oldPhoto = $user->photoPath();
            if ($oldPhoto !== 'profiles/default.webp') {
                app(PublicFileService::class)->delete($oldPhoto);
            }
        }
        $userDetailData['status_pernikahan'] = str($userDetailData['status_pernikahan'])->ucfirst();
        try {
            DB::beginTransaction();
            $user->update($baseUserData);
            $user->userDetail()->updateOrCreate([], $userDetailData);
            DB::commit();
            if (Gate::allows('admin_area')) {
                return redirect('/dashboard/view-user/'.$user->id)->with('success', 'Berhasil update!');
            }

            return redirect('dashboard');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to update user.', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return redirect()->back()->withErrors(['Gagal mengubah data pengguna']);
        }
    }

    /**
     * @param  array<string, mixed>  $extraRules
     * @return array<string, mixed>
     */
    private function validateUserDetail(Request $req, array $extraRules, string $role, bool $hasJapanRelative): array
    {
        $rules = $extraRules;
        if (in_array($role, [User::ROLE_STUDENT, User::ROLE_REFERRER], true)) {
            $rules['branch_id'] = ['required', 'integer', 'exists:branches,id'];
        }

        $rules = array_merge($rules, [
            'tinggi_badan' => 'sometimes|required|numeric|integer|min:1',
            'berat_badan' => 'sometimes|required|numeric|integer|min:1',
            'status_pernikahan' => 'sometimes|required|string',
            'golongan_darah' => 'sometimes|required|max:2|alpha:ascii|uppercase',
            'agama' => 'sometimes|required|string|max:32',
            'pernah_ke_jepang' => 'sometimes|required|boolean',
            'punya_paspor' => 'sometimes|required|boolean',
            'tangan_utama' => ['sometimes', 'required', Rule::in(['kanan', 'kiri', 'keduanya'])],
            'alamat' => 'sometimes|required|string|min:9|max:512',
            'pendidikan' => 'sometimes|required|array',
            'pendidikan.*.tahun' => 'required|numeric|integer|digits:4',
            'pendidikan.*.nama_sekolah' => 'required|string|min:4',
            'pendidikan.*.jurusan' => 'required|string',
            'pengalaman' => 'sometimes|nullable|array|list',
            'struktur_keluarga' => 'sometimes|required|array',
            'struktur_keluarga.*.relasi' => 'required|string|min:3',
            'struktur_keluarga.*.nama' => 'required|string|min:3',
            'struktur_keluarga.*.umur' => 'required|numeric|integer|max_digits:3',
            'struktur_keluarga.*.pekerjaan' => 'required|string|min:3',
            'struktur_keluarga.*.gaji' => 'required|string',
            'tujuan_ke_jepang' => 'sometimes|required|max:256',
            'tujuan_stlh_kembali' => 'sometimes|required|max:256',
            'kelebihan' => 'sometimes|required|max:256',
            'kekurangan' => 'sometimes|required|max:256',
            'hobi' => 'sometimes|required|max:256',
            'sertif_jlpt' => 'nullable|string',
            'punya_sim_a' => 'sometimes|required|boolean',
            'sertif_lain' => 'nullable|max:256',
            'relasi_di_jepang' => 'nullable',
            'catatan_extra' => 'nullable|max:512',
        ]);
        $userDetailData = $req->validate($rules);
        if (! $hasJapanRelative) {
            $userDetailData['relasi_di_jepang'] = [];
        }
        $idxs = [];
        foreach ($userDetailData['pengalaman'] ?? [] as $i => $exp) {
            if (! is_string($exp) || strlen($exp) === 0) {
                $idxs[] = $i;
            }
        }
        foreach ($idxs as $i) {
            unset($userDetailData['pengalaman'][$i]);
        }
        if (isset($userDetailData['pengalaman']) && count($userDetailData['pengalaman']) === 0) {
            $userDetailData['pengalaman'] = [];
        }
        unset($userDetailData['status'], $userDetailData['role'], $userDetailData['referrer_type']);

        return $userDetailData;
    }

    public function edit_password(User $user)
    {
        Gate::authorize('same', $user);

        return view('users.dashboard.change-pass', ['id' => $user->id]);
    }

    public function update_password(Request $req, User $user)
    {
        Gate::authorize('same', $user);
        $data = $req->validate([
            'password_lama' => 'required|string',
            'password_baru' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'ulangi_password_baru' => 'required|same:password_baru',
        ]);
        if (! Hash::check($data['password_lama'], $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama tidak sama!']);
        }
        $user->update([
            'password' => Hash::make($data['password_baru']),
        ]);

        return redirect('dashboard')->with('success', 'Password telah diupdate!');
    }

    // payments
    public function pending(Request $req)
    {
        $user = Auth::user();
        if ($user->status == 'accepted') {
            return redirect()->intended('dashboard');
        }
        if ($user->isAdminRole()) {
            Auth::logout();
            $req->session()->invalidate();
            $req->session()->regenerateToken();

            return redirect('/login')->withErrors(['Admin tidak terverifikasi!']);
        }

        $finance = app(StudentFinanceService::class);

        return view('users.payment-proof.pending', [
            'user' => $user,
            'registrationFee' => $finance->registrationFee(),
            'packageTotal' => $finance->packageTotal(),
        ]);
    }

    public function view_payment(User $user)
    {
        $actor = Auth::user();
        abort_unless($this->canViewUser($actor, $user), 403);

        $user->load('paymentProof');
        $student = $user->studentProfile()->with(['payments', 'job', 'referrer'])->first();
        $finance = app(StudentFinanceService::class);

        return view('users.payment-proof.view', [
            'user' => $user,
            'student' => $student,
            'summary' => $student ? $finance->summary($student) : null,
            'registrationFee' => $finance->registrationFee(),
            'packageTotal' => $finance->packageTotal(),
        ]);
    }

    public function pending_confirm(Request $req)
    {
        $data = $req->validate([
            'file' => 'required|file|image|max:2048',
        ]);
        $data['file'] = $req->file('file')->store('payment_proofs');
        $user = User::find(Auth::id());
        $proof = PaymentProof::where('user_id', $user->id)->first();
        if ($proof) {
            app(PublicFileService::class)->delete($proof->file);
            $proof->update($data);
        } else {
            $proof = $user->paymentProof()->create($data);
        }
        event(new PaymentProofUpdated($user));

        return redirect('pending')->with('info', 'Mohon bersabar sampai admin memverifikasi akun anda.');
    }
}
