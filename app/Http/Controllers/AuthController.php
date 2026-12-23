<?php

namespace App\Http\Controllers;

use App\Events\UserRegistered;
use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use App\Models\UserDetail;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public static function logout(Request $req)
    {
        Auth::logout();
        $req->session()->invalidate();
        $req->session()->regenerateToken();

        return redirect('/login');
    }

    public function login()
    {
        if (Auth::viaRemember()) {
            return redirect()->intended('dashboard');
        }
        if (Session::has('password')) {
            Session::forget('password');
        }
        Session::forget('register2_draft');

        return view('users.login');
    }

    public function try_login(Request $req)
    {
        $credential = $req->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);
        if (Auth::attempt($credential, $req->input('remember_me', false))) {
            $req->session()->regenerate();

            return redirect()->intended('dashboard');
        }

        return back()->withErrors(['Login gagal.']);
    }

    public function register()
    {
        return view('users.register');
    }

    public function register2()
    {
        $draft = Session::get('register2_draft');

        if (! $draft or ! Session::has('password') or empty($draft['email']) or empty($draft['nama']) or empty($draft['kode']) or empty($draft['no_hp']) or empty($draft['tanggal_lahir'])) {
            return redirect('/register');
        }

        return view('users.register2', [
            'draft' => $draft,
            'branches' => Branch::query()->orderBy('nama')->get(),
        ]);
    }

    public function create_user(Request $req)
    {
        $data = $req->validate([
            'nama' => 'required|string|min:3',
            'gambar_profil' => 'nullable|file|image|max:2048',
            'email' => 'email|unique:users,email',
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'password_confirm' => 'required|same:password',
            'kode' => 'required|string',
            'referrer_type' => 'nullable|in:perorangan,sekolah',
            'no_hp' => 'required|string|digits_between:9,16',
            'tanggal_lahir' => ['required', Rule::date()->before(today()->subYears(17))],
        ]);
        if (! in_array($data['kode'], ['stdn', 'refl'], true)) {
            return redirect('/register')->withErrors(['kode' => 'Kode tidak valid.']);
        }
        if ($data['kode'] === 'refl') {
            $data['role'] = $data['kode'];
            unset($data['kode']);
            unset($data['password_confirm']);
            // if role is referral set unique ref code
            if ($data['role'] == 'refl') {
                $data['referrer_type'] = $data['referrer_type'] ?? 'perorangan';
                if ($data['referrer_type'] === 'sekolah') {
                    $schoolExists = User::query()
                        ->where('role', 'refl')
                        ->where('referrer_type', 'sekolah')
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($data['nama']))])
                        ->exists();
                    if ($schoolExists) {
                        return back()->withInput()->withErrors(['nama' => 'Sekolah ini sudah memiliki akun referrer.']);
                    }
                }
                $data['kode_ref_saya'] = Str::random(8);
                while (User::where('kode_ref_saya', $data['kode_ref_saya'])->exists()) {
                    $data['kode_ref_saya'] = Str::random(8);
                }
                $data['status'] = 'accepted';
            } else {
                unset($data['referrer_type']);
            }
            if ($req->hasFile('gambar_profil')) {
                $data['gambar_profil'] = $req->file('gambar_profil')->store('profiles');
            } else {
                unset($data['gambar_profil']);
            }

            $user = User::create($data);
            event(new UserRegistered($user));

            return redirect('login')->with('success', 'Pendaftaran berhasil!');
        }
        Session::put('password', $req->input('password'));
        Session::put('register2_draft', [
            'email' => $data['email'],
            'nama' => $data['nama'],
            'kode' => $data['kode'],
            'no_hp' => $data['no_hp'],
            'tanggal_lahir' => $data['tanggal_lahir'],
        ]);
        unset($data['password_confirm']);

        return redirect('/register2')->withInput();
    }

    public function create_user2(Request $req)
    {
        Session::put('register2_draft', $req->except(['_token', 'password', 'gambar_profil']));
        $rules = [];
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
        $baseUserData = $req->validate([
            'nama' => 'required|string|min:3',
            'gambar_profil' => 'nullable|file|image|max:2048',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'kode' => 'required|string',
            'kode_ref' => ['nullable', 'string', 'max:8', Rule::exists('users', 'kode_ref_saya')->where('role', 'refl')],
            'no_hp' => 'required|string|digits_between:9,16',
            'tanggal_lahir' => ['required', Rule::date()->before(today()->subYears(16))],
            'gender' => ['required', Rule::in(['laki-laki', 'perempuan'])],
        ]);
        $rules = $rules + [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'tinggi_badan' => 'required|numeric|integer|min:1',
            'berat_badan' => 'required|numeric|integer|min:1',
            'status_pernikahan' => 'required|string',
            'golongan_darah' => 'required|max:2|alpha:ascii|uppercase',
            'agama' => 'required|string|max:32',
            'pernah_ke_jepang' => 'required|boolean',
            'punya_paspor' => 'required|boolean',
            'tangan_utama' => ['required', Rule::in(['kanan', 'kiri', 'keduanya'])],
            'alamat' => 'required|string|min:9|max:512',
            'pendidikan' => 'required|array',
            'pendidikan.*.tahun' => 'required|numeric|integer|digits:4',
            'pendidikan.*.nama_sekolah' => 'required|string|min:4',
            'pendidikan.*.jurusan' => 'required|string',
            'pengalaman' => 'nullable|array|list',
            'struktur_keluarga' => 'required|array',
            'struktur_keluarga.*.relasi' => 'required|string|min:3',
            'struktur_keluarga.*.nama' => 'required|string|min:3',
            'struktur_keluarga.*.umur' => 'required|numeric|integer|max_digits:3',
            'struktur_keluarga.*.pekerjaan' => 'required|string|min:3',
            'struktur_keluarga.*.gaji' => 'required|string',
            'tujuan_ke_jepang' => 'required|max:256',
            'tujuan_stlh_kembali' => 'required|max:256',
            'kelebihan' => 'required|max:256',
            'kekurangan' => 'required|max:256',
            'hobi' => 'required|max:256',
            'sertif_jlpt' => 'nullable|string',
            'punya_sim_a' => 'required|boolean',
            'sertif_lain' => 'nullable|max:256',
            'relasi_di_jepang' => 'nullable',
            'catatan_extra' => 'nullable|max:512',
        ];
        $userDetailData = $req->validate($rules);
        if (! $is_any_field_filled) {
            unset($userDetailData['relasi_di_jepang']);
        }
        if (! in_array($baseUserData['kode'], ['stdn'], true)) {
            return redirect('/register');
        }
        // set role and stable referrer relation
        $baseUserData['role'] = $baseUserData['kode'];
        unset($baseUserData['kode']);
        $referrerId = null;
        if (! empty($baseUserData['kode_ref'])) {
            $referrerId = User::where('kode_ref_saya', $baseUserData['kode_ref'])
                ->where('role', 'refl')
                ->value('id');
        }
        $idxs = [];
        foreach ($userDetailData['pengalaman'] as $i => $exp) {
            if (! is_string($exp)) {
                $idxs[] = $i;

                continue;
            }
            if (strlen($exp) === 0) {
                $idxs[] = $i;

                continue;
            }
        }
        foreach ($idxs as $i) {
            unset($userDetailData['pengalaman'][$i]);
        }
        if (count($userDetailData['pengalaman']) === 0) {
            $userDetailData['pengalaman'] = [];
        }
        // hash password and delete the session
        $baseUserData['password'] = Hash::make($baseUserData['password']);
        Session::forget('password');
        Session::forget('register2_draft');
        // upload profile picture if exists
        if ($req->hasFile('gambar_profil')) {
            $baseUserData['gambar_profil'] = $req->file('gambar_profil')->store('profiles');
        } else {
            unset($userDetailData['gambar_profil']);
        }
        $userDetailData['status_pernikahan'] = str($userDetailData['status_pernikahan'])->ucfirst();
        // create and redirect
        try {

            DB::beginTransaction();
            $user = User::create($baseUserData);
            $userDetailData['user_id'] = $user->id;
            UserDetail::create($userDetailData);
            Student::create([
                'user_id' => $user->id,
                'nis' => Student::generateTemporaryNis($user->id),
                'nama' => $user->nama,
                'jenis_kelamin' => $user->gender === 'perempuan' ? 'Perempuan' : 'Laki-laki',
                'no_hp' => $user->no_hp,
                'alamat' => $userDetailData['alamat'],
                'branch_id' => $userDetailData['branch_id'],
                'tanggal_masuk' => now()->toDateString(),
                'status' => 'Aktif',
                'referrer_id' => $referrerId,
            ]);
            DB::commit();
            event(new UserRegistered($user));

            return redirect('/login')->with('success', 'Pendaftaran Berhasil!');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Create User failed.', ['error' => $e->getMessage()]);

            return redirect('/login')->withErrors(['Registrasi gagal']);
        }
    }
}
