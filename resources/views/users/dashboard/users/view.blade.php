<x-base title="Profil Pengguna" body-class="academic-app profile-edit" no-main>
    <x-slot:head>
        @vite(['resources/css/dashboard-ui.css'])
    </x-slot:head>

    @php
        $userDetail = $user->userDetail;
        $roleLabel = $user->roleLabel();
        $isStudent = $user->role === 'stdn';
    @endphp

    <div class="profile-layout">
        <aside class="profile-sidebar">
            <div class="profile-sidebar-card">
                <div class="profile-photo">
                    <img id="studentAvatar" src="{{ $user->photo_url }}" alt="Foto {{ $user->nama }}">
                </div>
                <div class="profile-side-name">{{ $user->nama }}</div>
                <nav class="profile-side-nav">
                    <a class="profile-side-link" href="{{ $back_url }}">Kembali</a>
                    @if($canManageUser ?? true)
                        <a class="profile-side-link" href="{{ url('dashboard/edit-user/'.$user->id) }}">Edit Profil</a>
                    @endif
                    @if($isStudent)
                        @can('admin')
                            <a class="profile-side-link" href="{{ url('dashboard/presences/'.$user->id) }}">Presensi</a>
                        @endcan
                        <a class="profile-side-link" href="{{ url('view-payment/'.$user->id) }}">Bukti Pembayaran</a>
                        @if($studentProfile && in_array(auth()->user()->role, ['superadmin', 'admin_marketing'], true))
                            <a class="profile-side-link" href="{{ route('dashboard.marketing.documents', $studentProfile) }}">Dokumen Siswa</a>
                        @endif
                    @endif
                </nav>
            </div>
        </aside>

        <div class="profile-main">
            @if(session('success'))
                <div class="flash success">{{ session('success') }}</div>
            @endif

            <div class="page-head">
                <div>
                    <span class="eyebrow">{{ $roleLabel }}</span>
                    <h1>{{ $user->nama }}</h1>
                    <p>{{ $user->email }}</p>
                </div>
                <div class="actions">
                    <span class="badge {{ $user->status === 'accepted' ? 'badge-ok' : 'badge-warn' }}">
                        {{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}
                    </span>
                </div>
            </div>

            <section class="panel">
                <div class="panel-head">
                    <h2>Status Akun</h2>
                </div>
                <div class="profile-facts">
                    <div class="profile-fact">
                        <span>Status</span>
                        @if($canManageStatus ?? false)
                            <form action="{{ url('/dashboard/edit-user/'.$user->id) }}" method="post" id="edit-user">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="stat_only" value="true">
                                <select name="status" onchange="document.getElementById('edit-user').submit()">
                                    <option value="pending" @selected($user->status == 'pending')>Proses daftar ulang</option>
                                    <option value="accepted" @selected($user->status != 'pending')>Terdaftar</option>
                                </select>
                            </form>
                        @else
                            <strong>{{ $user->status === 'accepted' ? 'Terdaftar' : 'Proses daftar ulang' }}</strong>
                        @endif
                    </div>
                    <div class="profile-fact">
                        <span>Role</span>
                        <strong>{{ $roleLabel }}</strong>
                    </div>
                    @if($isStudent)
                        @if($studentProfile)
                            <div class="profile-fact"><span>NIS</span><strong>{{ $studentProfile->nis }}</strong></div>
                            <div class="profile-fact">
                                <span>Referrer</span>
                                <strong>
                                    @if($referrerUser)
                                        <a href="{{ url('dashboard/view-user/'.$referrerUser->id) }}">{{ $referrerUser->nama }}</a>
                                    @else
                                        —
                                    @endif
                                </strong>
                            </div>
                        @endif
                    @elseif($user->role === 'refl')
                        <div class="profile-fact">
                            <span>Kode referral</span>
                            <strong>{{ $user->kode_ref_saya ?? '-' }}</strong>
                        </div>
                        <div class="profile-fact">
                            <span>Kategori</span>
                            <strong>{{ ucfirst($user->referrer_type ?? '-') }}</strong>
                        </div>
                    @endif
                </div>
            </section>

            @can('admin')
                @if($isStudent and $user->status === 'accepted')
                    <section class="panel">
                        <div class="panel-head">
                            <h2>Presensi</h2>
                        </div>
                        <div class="presence-box" id="presenceBox"></div>
                    </section>
                @endif
            @endcan

            @if($isStudent && $userDetail)
                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">名</span>
                        <h2>Identitas</h2>
                        <p class="helper-text">Data dasar dan kontak.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-facts">
                            <div class="profile-fact"><span>Cabang</span><strong>{{ $userDetail->branch?->nama ?? '-' }}</strong></div>
                            <div class="profile-fact"><span>No. handphone</span><strong>{{ $user->no_hp ?? '-' }}</strong></div>
                            <div class="profile-fact"><span>Umur</span><strong>{{ $user->umur }} tahun</strong></div>
                            <div class="profile-fact"><span>Jenis kelamin</span><strong>{{ $userDetail->gender ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Tinggi badan</span><strong>{{ $userDetail->tinggi_badan ?? '?' }} cm</strong></div>
                            <div class="profile-fact"><span>Berat badan</span><strong>{{ $userDetail->berat_badan ?? '?' }} kg</strong></div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">心</span>
                        <h2>Kondisi &amp; latar belakang</h2>
                        <p class="helper-text">Keadaan dan kesiapan.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-facts">
                            <div class="profile-fact"><span>Status pernikahan</span><strong>{{ $userDetail->status_pernikahan ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Golongan darah</span><strong>{{ $userDetail->golongan_darah ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Agama</span><strong>{{ $userDetail->agama ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Pernah ke Jepang</span><strong>{{ $userDetail->pernah_ke_jepang ? 'Ya' : 'Tidak' }}</strong></div>
                            <div class="profile-fact"><span>Punya paspor</span><strong>{{ $userDetail->punya_paspor ? 'Ya' : 'Tidak' }}</strong></div>
                            <div class="profile-fact"><span>Tangan ahli</span><strong>{{ ucfirst($userDetail->tangan_utama ?? '?') }}</strong></div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">学</span>
                        <h2>Alamat &amp; pendidikan</h2>
                        <p class="helper-text">Tempat tinggal, sekolah, dan pengalaman.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-fact"><span>Alamat lengkap</span><strong>{{ $userDetail->alamat ?? '?' }}</strong></div>

                        <div class="profile-repeat">
                            <div class="repeat-head"><span class="repeat-title">Pendidikan</span></div>
                            @forelse($userDetail->pendidikan ?? [] as $pend)
                                <div class="profile-facts">
                                    <div class="profile-fact"><span>Tahun lulus</span><strong>{{ $pend['tahun'] ?? '-' }}</strong></div>
                                    <div class="profile-fact"><span>Nama sekolah</span><strong>{{ $pend['nama_sekolah'] ?? '-' }}</strong></div>
                                    <div class="profile-fact"><span>Jurusan</span><strong>{{ $pend['jurusan'] ?? '-' }}</strong></div>
                                </div>
                            @empty
                                <p class="empty">Tidak ada data.</p>
                            @endforelse
                        </div>

                        <div class="profile-repeat">
                            <div class="repeat-head"><span class="repeat-title">Pengalaman kerja / magang</span></div>
                            @forelse($userDetail->pengalaman ?? [] as $exp)
                                <div class="profile-fact"><strong>{{ $exp }}</strong></div>
                            @empty
                                <p class="empty">Tidak ada data.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">家</span>
                        <h2>Keluarga</h2>
                        <p class="helper-text">Anggota keluarga utama.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-repeat">
                            <div class="repeat-head"><span class="repeat-title">Susunan keluarga (utama)</span></div>
                            @forelse($userDetail->struktur_keluarga ?? [] as $fam)
                                <div class="profile-facts">
                                    <div class="profile-fact"><span>Hubungan</span><strong>{{ $fam['relasi'] ?? '-' }}</strong></div>
                                    <div class="profile-fact"><span>Nama</span><strong>{{ $fam['nama'] ?? '-' }}</strong></div>
                                    <div class="profile-fact"><span>Umur</span><strong>{{ $fam['umur'] ?? '-' }} tahun</strong></div>
                                    <div class="profile-fact"><span>Pekerjaan</span><strong>{{ $fam['pekerjaan'] ?? '-' }}</strong></div>
                                    <div class="profile-fact"><span>Gaji / bulan</span><strong>{{ $fam['gaji'] ?? '-' }}</strong></div>
                                </div>
                            @empty
                                <p class="empty">Tidak ada data.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">夢</span>
                        <h2>Rencana &amp; sertifikat</h2>
                        <p class="helper-text">Tujuan dan keahlian.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-facts">
                            <div class="profile-fact"><span>Tujuan ke Jepang</span><strong>{{ $userDetail->tujuan_ke_jepang ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Setelah pulang</span><strong>{{ $userDetail->tujuan_stlh_kembali ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Kelebihan</span><strong>{{ $userDetail->kelebihan ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Kekurangan</span><strong>{{ $userDetail->kekurangan ?? '?' }}</strong></div>
                            <div class="profile-fact"><span>Hobi</span><strong>{{ $userDetail->hobi ?? '?' }}</strong></div>
                        </div>
                        <div class="profile-facts">
                            <div class="profile-fact"><span>Sertifikat JLPT</span><strong>{{ $userDetail->sertif_jlpt ?? 'Tidak ada' }}</strong></div>
                            <div class="profile-fact"><span>Punya SIM A</span><strong>{{ $userDetail->punya_sim_a ? 'Ya' : 'Tidak' }}</strong></div>
                            <div class="profile-fact"><span>Sertifikat lain</span><strong>{{ $userDetail->sertif_lain ?? 'Tidak ada' }}</strong></div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">縁</span>
                        <h2>Kerabat / kenalan di Jepang</h2>
                        <p class="helper-text">Relasi yang tinggal di Jepang.</p>
                    </div>
                    <div class="profile-section-body">
                        @if(! empty($userDetail->relasi_di_jepang))
                            <div class="profile-facts">
                                <div class="profile-fact"><span>Nama</span><strong>{{ $userDetail->relasi_di_jepang['nama'] ?? '-' }}</strong></div>
                                <div class="profile-fact"><span>Hubungan</span><strong>{{ $userDetail->relasi_di_jepang['hubungan'] ?? '-' }}</strong></div>
                                <div class="profile-fact"><span>Pekerjaan</span><strong>{{ $userDetail->relasi_di_jepang['pekerjaan'] ?? '-' }}</strong></div>
                                <div class="profile-fact"><span>Umur</span><strong>{{ $userDetail->relasi_di_jepang['usia'] ?? '-' }} tahun</strong></div>
                                <div class="profile-fact"><span>Alamat</span><strong>{{ $userDetail->relasi_di_jepang['alamat'] ?? '-' }}</strong></div>
                            </div>
                        @else
                            <p class="empty">Tidak ada relasi di Jepang.</p>
                        @endif
                        @if($userDetail?->catatan_extra)
                            <div class="profile-fact"><span>Catatan tambahan</span><strong>{{ $userDetail->catatan_extra }}</strong></div>
                        @endif
                    </div>
                </section>
            @endif

            @isset($ref_users_count)
                <section class="panel">
                    <div class="panel-head"><h2>Referral</h2></div>
                    <div class="profile-facts">
                        <div class="profile-fact"><span>Jumlah pengguna kode referral</span><strong>{{ $ref_users_count }}</strong></div>
                    </div>
                </section>
            @endisset

            @can('superadmin')
                <div class="profile-form-actions">
                    <form action="{{ url('/dashboard/del-user/'.$user->id) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-danger" type="submit" onclick="return confirm('Hapus user ini? Tindakan tidak dapat dibatalkan.')">Hapus user</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>

    <script>
        // Presensi ring: hanya dimuat kalau kotaknya tersedia (khusus siswa terdaftar).
        const presenceBox = document.querySelector('#presenceBox');
        if (presenceBox) {
            fetch('{{ url('/presence/percentage/'.$user->id) }}')
                .then((res) => res.json())
                .then((data) => {
                    presenceBox.innerHTML = `
                        ${data.svg}
                        <div>
                            <p>${data.hadir} Hari hadir</p>
                            <p>${data.alpha} Hari alpha</p>
                            <p>${data.darurat} Hari darurat</p>
                            <p>${data.izin} Hari izin</p>
                            <p>${data.sakit} Hari sakit</p>
                            <p class="mt-4">${data.tanggal}</p>
                        </div>`;
                })
                .catch(() => {});
        }
    </script>
</x-base>
