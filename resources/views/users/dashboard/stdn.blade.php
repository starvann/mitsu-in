<x-base title="Dashboard" body-class="student-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
        <script defer src="{{ url('assets/js/ui.js') }}"></script>
    </x-slot:head>

    <div class="student-shell">
        <aside class="student-sidebar">
            <div class="sidebar-frame">
                <div class="sidebar-avatar">
                    <img id="studentAvatar" src="{{ url('/assets/profiles/'.$user->gambar_profil) }}" alt="Foto {{ $user->nama }}">
                </div>

                <nav class="sidebar-actions" aria-label="Menu siswa">
                    <a href="{{ url("dashboard/edit-user/$user->id") }}">Edit Profil</a>
                    <a href="{{ url("dashboard/change-pass/$user->id") }}">Ganti Password</a>
                    @if($user->studentProfile)
                        <a href="{{ route('academic.reports.self') }}">Rapor Saya</a>
                    @endif
                </nav>

                <div class="sidebar-spacer"></div>

                <a class="sidebar-logout" href="{{ url('logout') }}">Logout</a>
            </div>
        </aside>

        <main class="student-main">
            <section class="student-hero">
                <div class="student-hero-text">
                    <p class="jp-greeting">こんにちは</p>
                    <h1 id="studentName" class="student-name">{{ $user->nama }}</h1>
                </div>

                @if($user->status === 'accepted' && !$hasPresence)
                    <div class="student-qr-wrap">
                        <a class="student-qr" href="{{ url('presence/?token='.$token) }}" title="Buka halaman presensi">
                            <img src="{{ url('presence-qr/'.$user->id) }}" type="image/svg+xml" alt="Kode QR presensi">
                        </a>
                        <p class="student-qr-note">Pindai untuk presensi</p>
                    </div>
                @endif
            </section>

            <div class="student-timebar">
                <div class="ui-clock" data-clock aria-label="Waktu saat ini">
                    <span class="clock-part"><strong data-clock-seconds>00</strong><small>Detik</small></span>
                    <span class="clock-part"><strong data-clock-minutes>00</strong><small>Menit</small></span>
                    <span class="clock-part"><strong data-clock-hours>00</strong><small>Jam</small></span>
                </div>
                <span class="student-date">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            </div>

            @if(session('success'))
                <div class="flash success" style="margin-top:18px">{{ session('success') }}</div>
            @endif

            <div class="student-grid">
                <div class="student-col">
                    @if($user->status === 'accepted')
                        @if(!$hasPresence)
                            <form class="izin-card" action="{{ url('presence') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="izin-head">
                                    <h2>Izin</h2>
                                    <p>Sertakan dokumen yang mendukung.</p>
                                    <button class="izin-submit" type="submit">
                                        <span class="send-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M22 2 11 13"></path>
                                                <path d="m22 2-7 20-4-9-9-4Z"></path>
                                            </svg>
                                        </span>
                                        <span>Submit</span>
                                    </button>
                                </div>

                                <div class="izin-body">
                                    @if($errors->any())
                                        <div class="ui-form-error">
                                            <ul>
                                                @foreach($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <div class="izin-fields">
                                        <div class="field izin-alasan">
                                            <label for="status">Alasan</label>
                                            <select id="status" name="status" @error('status') aria-invalid="true" @enderror>
                                                <option value="sakit" @selected(!old('status') || old('status') === 'sakit')>Sakit</option>
                                                <option value="izin" @selected(old('status') === 'izin')>Izin</option>
                                                <option value="darurat" @selected(old('status') === 'darurat')>Darurat</option>
                                            </select>
                                        </div>

                                        <div class="field izin-dukung">
                                            <label for="alasan">Alasan Mendukung</label>
                                            <textarea id="alasan" name="alasan" @error('alasan') aria-invalid="true" @enderror placeholder="Tuliskan keterangan singkat">{{ old('alasan') }}</textarea>
                                        </div>

                                        <div class="field izin-upload">
                                            <span class="field-label">Upload Dokumen</span>
                                            <label class="upload-drop" data-upload-drop>
                                                <input type="file" name="doc_xtra" accept="image/*,application/pdf" @error('doc_xtra') aria-invalid="true" @enderror>
                                                <span class="upload-icon" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                        <path d="m17 8-5-5-5 5"></path>
                                                        <path d="M12 3v12"></path>
                                                    </svg>
                                                </span>
                                                <span class="upload-title" data-upload-name>Pilih file atau tarik ke sini</span>
                                                <span class="upload-hint">PDF, JPG, PNG · maks. 5 MB</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        @else
                            <section class="presence-note-card">
                                <div class="presence-note-head">
                                    <h2>Presensi Hari Ini</h2>
                                    <span class="badge badge-ok">Tercatat</span>
                                </div>
                                <div class="presence-note-body">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Terima kasih, presensi kamu hari ini sudah tercatat sebagai <strong>{{ ucfirst($status ?? 'hadir') }}</strong>.</span>
                                </div>
                            </section>
                        @endif

                        <section class="exam-card">
                            <div class="exam-art" aria-hidden="true">
                                <img src="{{ url('assets/img/maneki-neko.png') }}" alt="">
                            </div>
                            <div class="exam-copy">
                                <h3>Ready to Test Your Skills?</h3>
                                <p>Saatnya buktikan kemampuanmu!</p>
                                <div class="exam-actions">
                                    @forelse($exams as $exam)
                                        @php
                                            $hasDone = $exam->examResults()->where('user_id', Auth::id())->exists();
                                        @endphp
                                        <a class="exam-action" href="{{ url('exam/'.$exam->id) }}"
                                           @if(!$hasDone) onclick="return confirm('Yakin?')" @endif>
                                            <span>{{ $exam->judul }}</span>
                                            <span class="exam-status">{{ $hasDone ? 'Lihat Hasil' : 'Kerjakan' }}</span>
                                        </a>
                                    @empty
                                        <div class="exam-empty">Belum ada ujian yang dirilis. Cek kembali nanti.</div>
                                    @endforelse
                                </div>
                            </div>
                        </section>
                    @else
                        <section class="presence-note-card">
                            <div class="presence-note-head">
                                <h2>Akun Menunggu Verifikasi</h2>
                            </div>
                            <div class="presence-note-body">
                                <span class="status-dot" style="background:#c9a24b;box-shadow:0 0 0 5px #fdf0d5" aria-hidden="true"></span>
                                <span>Akunmu belum diverifikasi. Form izin dan ujian akan muncul setelah admin menyetujui akun.</span>
                            </div>
                        </section>
                    @endif
                </div>

                <aside class="student-col">
                    <section class="presence-card">
                        <div class="presence-ring">
                            <div id="presenceRing" class="is-loading" aria-live="polite">
                                <span class="presence-loading" aria-label="Memuat presensi"></span>
                            </div>
                        </div>
                        <div class="presence-body">
                            <span class="presence-eyebrow">Presensi</span>
                            <h3 data-presence-month>{{ now()->locale('id')->translatedFormat('F Y') }}</h3>
                            <ul class="presence-list">
                                <li><strong data-presence="hadir">0 Hari hadir</strong></li>
                                <li><strong data-presence="alpha">0 Hari alpha</strong></li>
                                <li><strong data-presence="darurat">0 Hari darurat</strong></li>
                                <li><strong data-presence="izin">0 Hari izin</strong></li>
                                <li><strong data-presence="sakit">0 Hari sakit</strong></li>
                            </ul>
                        </div>
                    </section>
                </aside>
            </div>

            <div id="presenceData" data-url="{{ url('/presence/percentage/'.$user->id) }}" hidden></div>
        </main>
    </div>
</x-base>
