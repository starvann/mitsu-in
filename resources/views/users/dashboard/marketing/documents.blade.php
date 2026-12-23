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
                <p>{{ $user->nama }} · {{ $user->email }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard/view-user/'.$user->id) }}">Kembali</a>
            </div>
        </div>

        @if(! $student)
            <div class="flash error">Akun siswa ini belum tertaut ke data siswa akademik, sehingga dokumen belum dapat diunggah.</div>
        @else
            <section class="panel">
                <div class="panel-head"><h2>Unggah Dokumen</h2></div>
                <form method="POST" action="{{ route('dashboard.marketing.documents.update', $user) }}" enctype="multipart/form-data">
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
        @endif
    </div>
</x-base>
