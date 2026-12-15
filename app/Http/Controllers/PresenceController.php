<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\Presence;
use App\Models\User;
use App\Services\Academic\AttendanceRecapService;
use App\Services\Academic\HolidayService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PresenceController extends Controller
{
    public function lists_presence(Request $request, User $user)
    {
        Gate::authorize('admin');

        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $months = $user->presences()
            ->selectRaw("{$monthExpression} as bulan")
            ->distinct()
            ->orderByDesc('bulan')
            ->pluck('bulan');

        $perPage = 6;
        $page = max(1, (int) $request->query('page', 1));
        $visible = $months->slice(($page - 1) * $perPage, $perPage)->values();

        $presences = $user->presences()
            ->whereIn(DB::raw($monthExpression), $visible->all())
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn ($item) => Carbon::parse($item->created_at)->translatedFormat('F Y'));

        $pagination = new LengthAwarePaginator(
            $presences,
            $months->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('users.dashboard.presences.index', ['user' => $user, 'presences' => $pagination]);
    }

    public function view_presence(Presence $presence)
    {
        Gate::authorize('admin');

        return view('users.dashboard.presences.view', ['presence' => $presence->load('user')]);
    }

    public function store_presence(Request $req)
    {
        // presensi lewat token (qr/link)
        if ($req->query('token')) {
            $id = Cache::get($req->query('token'));
            // pengecekan user id
            if (is_null($id)) {
                return abort(404);
            }
            // sudah presensi hadir hari ini -> tolak scan ulang
            if (Presence::where('user_id', $id)->whereDate('created_at', today())->where('status', 'hadir')->exists()) {
                return abort(403);
            }
            // sinkronkan ke presensi harian siswa bila akun tertaut
            $student = User::find($id)?->studentProfile;
            if ($student && ! $student->trashed()) {
                app(AttendanceRecapService::class)->recordFromPresence(
                    $student,
                    today(),
                    AttendanceStatus::HADIR,
                    AttendanceSource::QR,
                );
            }
            // catat presensi
            Presence::create([
                'user_id' => $id,
                'status' => 'hadir',
            ]);
            if (Auth::check()) {
                return redirect('/dashboard')->with('success', 'Berhasil presensi');
            }

            return response('Berhasil presensi');
        }
        if (! Auth::check()) {
            return abort(403);
        }
        if (Presence::where('user_id', Auth::user()->id)->whereDate('created_at', today())->where('status', 'hadir')->exists()) {
            return abort(403);
        }
        // validasi dan catat izin/sakit
        $data = $req->validate([
            'status' => ['required', Rule::in(['sakit', 'izin', 'darurat'])],
            'alasan' => 'required|min:24',
            'doc_xtra' => 'required|file|max:4096|mimetypes:image/png,image/jpeg,image/webp',
        ]);
        $data['user_id'] = Auth::user()->id;
        $data['doc_xtra'] = $req->file('doc_xtra')->store('presence_docs');
        Presence::create($data);

        $student = Auth::user()->studentProfile;
        if ($student && ! $student->trashed()) {
            app(AttendanceRecapService::class)->recordFromPresence(
                $student,
                today(),
                AttendanceStatus::from($data['status']),
                AttendanceSource::PENGAJUAN,
                $data['alasan'],
            );
        }

        return redirect('/dashboard')->with('success', 'Berhasil presensi');
    }

    public function generate_presence_qr(Request $req, int $id)
    {
        $token = $this->get_presence_token(strval($id));
        $qr = QrCode::generate(url('presence/?token='.$token));

        return response($qr)->header('Content-Type', 'image/svg+xml')->header('Cache-Control', 'no-cache, no-store');
    }

    public function get_presence_data(User $user)
    {
        // dd();
        if ($user->status == 'pending') {
            return abort(403);
        }
        if (in_array(Auth::user()->role, ['stdn', 'refl']) and Auth::id() != $user->id) {
            return abort(403);
        }
        $data = $this->get_presence_percentage($user);
        $percent = $data['percent'];
        $circumference = 2 * M_PI * 45;
        $offset = $circumference - ($percent / 100) * $circumference;
        $color = $percent <= 50 ? '#ff4444' : ($percent <= 75 ? '#ffaa00' : '#44cc44');
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' id='percentageCircle' width='128' height='128' viewBox='0 0 100 100' >
    <circle cx='50' cy='50' r='45' fill='none' stroke='#e0e0e0' stroke-width='10'/>
    <circle id='progressCircle' cx='50' cy='50' r='45' fill='none' stroke='$color' stroke-width='10' transform='rotate(-90 50 50)' stroke-dasharray='$circumference' stroke-dashoffset='$offset'/>
    <text x='50' y='50' text-anchor='middle' dy='0.3em' font-family='Arial, sans-serif' font-size='20' fill='$color'>$percent%</text>
    </svg>";

        return response()->json([
            'hadir' => $data['hadir'],
            'sakit' => $data['sakit'],
            'izin' => $data['izin'],
            'darurat' => $data['darurat'],
            'alpha' => $data['alpha'],
            'svg' => $svg,
            'tanggal' => $data['tanggal'],
        ])->header('Cache-Control', 'no-cache, no-store');
    }

    public function get_presence_percentage(User $user, ?CarbonInterface $month = null)
    {
        $month = $month ? Carbon::parse($month)->startOfMonth() : now()->startOfMonth();
        $work_days = app(HolidayService::class)->workDays($month);
        $stats = Presence::where('user_id', $user->id)->period($month)
            ->selectRaw("COUNT(CASE WHEN status = 'hadir' THEN 1 END) as hadir_count, COUNT(CASE WHEN status = 'izin' THEN 1 END) as izin_count, COUNT(CASE WHEN status = 'sakit' THEN 1 END) as sakit_count, COUNT(CASE WHEN status = 'darurat' THEN 1 END) as darurat_count, COUNT(CASE WHEN status = 'alpha' THEN 1 END) as alpha_count")
            ->first();
        $hadir = $stats->hadir_count ?? 0;
        $sakit = $stats->sakit_count ?? 0;
        $izin = $stats->izin_count ?? 0;
        $darurat = $stats->darurat_count ?? 0;
        $alpha = $stats->alpha_count ?? 0;
        $percentage = $work_days > 0 ? ($hadir / $work_days) * 100 : 0;

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'darurat' => $darurat,
            'alpha' => $alpha,
            'percent' => round($percentage, 2),
            'tanggal' => "$month->monthName $month->year",
        ];
    }

    public static function get_presence_token(string $id)
    {
        if (Cache::has('pt_'.$id)) {
            return Cache::get('pt_'.$id)['token'];
        }
        $token = Str::random(32);
        Cache::put('pt_'.$id, [
            'token' => $token,
        ], now()->addMinutes(15));
        Cache::put($token, intval($id), now()->addMinutes(15));

        return $token;
    }
}
