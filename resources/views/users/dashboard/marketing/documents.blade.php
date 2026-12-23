<x-base :title="'Dokumen — '.$student->nama" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Marketing</span>
                <h1>Dokumen &amp; Berkas Siswa</h1>
                <p>{{ $student->nama }} · {{ $student->email }}</p>
            </div>
            <div class="actions">
                @if($student->user)
                    <a class="btn btn-secondary" href="{{ url('dashboard/view-user/'.$student->user->id) }}">Kembali</a>
                @else
                    <a class="btn btn-secondary" href="{{ url('dashboard/users?tab=stdn') }}">Kembali</a>
                @endif
            </div>
        </div>

        @if($student->hasPendingAccount())
            <div class="flash warning">Akun siswa masih berstatus pending. Verifikasi pembayaran awal untuk mengaktifkan akun.</div>
        @endif

        <section class="panel">
            <div class="panel-head"><h2>Unggah Dokumen</h2></div>
            <form method="POST" action="{{ route('dashboard.marketing.documents.update', $student) }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    @foreach($documentLabels as $field => $label)
                        <div class="field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" type="file" name="{{ $field }}" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            @if($documentUrls[$field] ?? null)
                                <a href="{{ $documentUrls[$field] }}" target="_blank" rel="noopener">Lihat dokumen saat ini</a>
                            @else
                                <small class="muted">Belum ada dokumen.</small>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="actions" style="margin-top:16px">
                    <button class="btn" type="submit">Simpan Dokumen</button>
                </div>
            </form>
        </section>

        @can('marketing')
            <section class="panel" style="margin-top:22px">
                <div class="panel-head"><h2>Verifikasi Pembayaran Awal</h2></div>
                <form method="POST" action="{{ route('dashboard.marketing.verify-payment', $student) }}">
                    @csrf
                    <p class="helper-text">Verifikasi pembayaran awal Rp{{ number_format($registrationFee, 0, ',', '.') }} (termasuk paket Rp{{ number_format($packageTotal, 0, ',', '.') }}). Jika akun tertaut, statusnya otomatis menjadi terdaftar.</p>
                    <button class="btn" type="submit">Verifikasi Pembayaran Awal (Rp{{ number_format($registrationFee, 0, ',', '.') }})</button>
                </form>
            </section>
        @endcan
    </div>
</x-base>
