<x-base title="Edit Profil" body-class="academic-app profile-edit" no-main>
    <x-slot:head>
        @vite(['resources/css/dashboard-ui.css'])
        <script defer src="{{ url('assets/js/alpine.min.js') }}"></script>
    </x-slot:head>

    @php
        $userDetail = $user->userDetail;
        $edu = old('pendidikan', $userDetail?->pendidikan ?? []);
        $exp = old('pengalaman', $userDetail?->pengalaman ?? []);
        $fam = old('struktur_keluarga', $userDetail?->struktur_keluarga ?? []);
        $relasi = old('relasi_di_jepang', $userDetail?->relasi_di_jepang ?? []);
        $hubunganOptions = ['Ayah', 'Ibu', 'Kakak', 'Adik', 'Saudara', 'Pasangan', 'Teman', 'Kerabat'];
        $currentHubungan = $relasi['hubungan'] ?? '';
        if ($currentHubungan !== '' && ! in_array($currentHubungan, $hubunganOptions, true)) {
            $hubunganOptions[] = $currentHubungan;
        }
    @endphp

    <div class="profile-layout">
        <aside class="profile-sidebar">
            <div class="profile-sidebar-card">
                <div class="profile-photo">
                    <img src="{{ $user->photo_url }}" alt="Foto {{ $user->nama }}">
                </div>
                <div class="profile-side-name">{{ $user->nama }}</div>
                <nav class="profile-side-nav">
                    <a class="profile-side-link" href="{{ url('dashboard/edit-user/'.$user->id) }}">Edit Profil</a>
                    @if(auth()->id() === $user->id)
                        <a class="profile-side-link" href="{{ url('dashboard/change-pass/'.$user->id) }}">Ganti Password</a>
                    @endif
                </nav>
                <a class="profile-logout" href="{{ url('logout') }}">Logout</a>
            </div>
        </aside>

        <div class="profile-main">
            @if($isAdmin ?? false)
                <div class="actions">
                    <a class="btn btn-secondary" href="{{ $back_url ?? url('dashboard/users') }}">Kembali</a>
                </div>
            @endif

            @if($errors->any())
                <div class="flash error">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ url('/dashboard/edit-user/'.$user->id) }}" method="post" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">名</span>
                        <h2>Identitas akun</h2>
                        <p class="helper-text">Data dasar dan kontak pengguna.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="form-grid">
                            <div class="field field-wide">
                                <label for="nama">Nama lengkap</label>
                                <input id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" required @error('nama') aria-invalid="true" @enderror>
                            </div>
                            <div class="field field-wide">
                                <label for="email">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required @error('email') aria-invalid="true" @enderror>
                            </div>
                            <div class="field">
                                <label for="no_hp">No. handphone</label>
                                <input id="no_hp" name="no_hp" type="text" inputmode="numeric" value="{{ old('no_hp', $user->no_hp) }}" required @error('no_hp') aria-invalid="true" @enderror>
                            </div>
                            <div class="field">
                                <label for="tanggal_lahir">Tanggal lahir</label>
                                <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}" required @error('tanggal_lahir') aria-invalid="true" @enderror>
                            </div>
                            @php $genderVal = old('gender', $userDetail?->gender) ?: 'laki-laki'; @endphp
                            <div class="field field-wide">
                                <label>Jenis kelamin</label>
                                <div class="chip-field" x-data="chipField({ options: @js([['value' => 'laki-laki', 'label' => 'Laki-laki'], ['value' => 'perempuan', 'label' => 'Perempuan']]), multiple: false, value: @js($genderVal) })">
                                    <div class="chip-options">
                                        <template x-for="opt in options" :key="opt.value">
                                            <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                        </template>
                                    </div>
                                    <input type="hidden" name="gender" :value="output">
                                </div>
                            </div>
                            @if(in_array($user->role, ['stdn', 'refl'], true))
                                <div class="field">
                                    <label for="branch_id">Cabang</label>
                                    <select id="branch_id" name="branch_id" required @error('branch_id') aria-invalid="true" @enderror>
                                        <option value="">Pilih cabang</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $userDetail?->branch_id) === (string) $branch->id)>{{ $branch->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="field">
                                <label for="tinggi_badan">Tinggi badan (cm)</label>
                                <input id="tinggi_badan" name="tinggi_badan" type="text" inputmode="numeric" value="{{ old('tinggi_badan', $userDetail?->tinggi_badan) }}" required>
                            </div>
                            <div class="field">
                                <label for="berat_badan">Berat badan (kg)</label>
                                <input id="berat_badan" name="berat_badan" type="text" inputmode="numeric" value="{{ old('berat_badan', $userDetail?->berat_badan) }}" required>
                            </div>
                            <div class="field field-wide">
                                <label for="gambar_profil">Foto profil</label>
                                <input id="gambar_profil" name="gambar_profil" type="file" accept="image/png,image/jpeg,image/webp">
                                <img id="prevImg" class="profile-photo-preview" alt="Pratinjau foto" hidden>
                            </div>
                            @if($canManageStatus ?? false)
                                @php $statusVal = old('status', $user->status); @endphp
                                <div class="field">
                                    <label>Status akun</label>
                                    <div class="chip-field" x-data="chipField({ options: @js([['value' => 'pending', 'label' => 'Proses daftar ulang'], ['value' => 'accepted', 'label' => 'Terdaftar']]), multiple: false, value: @js($statusVal) })">
                                        <div class="chip-options">
                                            <template x-for="opt in options" :key="opt.value">
                                                <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                            </template>
                                        </div>
                                        <input type="hidden" name="status" :value="output">
                                    </div>
                                </div>
                                @if($canEditRole ?? false)
                                    @php
                                        $roleVal = old('role', $user->role);
                                        $roleOptions = $user->role === 'stdn'
                                            ? [['value' => 'stdn', 'label' => 'Siswa']]
                                            : [['value' => 'refl', 'label' => 'Referrer'], ['value' => 'superadmin', 'label' => 'Superadmin'], ['value' => 'admin_akademik', 'label' => 'Admin Akademik'], ['value' => 'admin_marketing', 'label' => 'Admin Marketing'], ['value' => 'admin_finance', 'label' => 'Admin Finance'], ['value' => 'admin_jobplacement', 'label' => 'Admin Jobplacement'], ['value' => 'sensei', 'label' => 'Sensei']];
                                    @endphp
                                    <div class="field">
                                        <label>Role</label>
                                        <div class="chip-field" x-data="chipField({ options: @js($roleOptions), multiple: false, value: @js($roleVal) })">
                                            <div class="chip-options">
                                                <template x-for="opt in options" :key="opt.value">
                                                    <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                                </template>
                                            </div>
                                            <input type="hidden" name="role" :value="output">
                                        </div>
                                    </div>
                                @endif
                                @if(($canEditReferrerType ?? false) && $user->role === 'refl')
                                    @php $refTypeVal = old('referrer_type', $user->referrer_type ?? 'perorangan'); @endphp
                                    <div class="field">
                                        <label>Kategori Referrer</label>
                                        <div class="chip-field" x-data="chipField({ options: @js([['value' => 'perorangan', 'label' => 'Perorangan'], ['value' => 'sekolah', 'label' => 'Sekolah']]), multiple: false, value: @js($refTypeVal) })">
                                            <div class="chip-options">
                                                <template x-for="opt in options" :key="opt.value">
                                                    <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                                </template>
                                            </div>
                                            <input type="hidden" name="referrer_type" :value="output">
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">心</span>
                        <h2>Kondisi &amp; latar belakang</h2>
                        <p class="helper-text">Tinggal pilih yang sesuai denganmu.</p>
                    </div>
                    <div class="profile-section-body">
                        @php $statusPernikahan = old('status_pernikahan', $userDetail?->status_pernikahan); @endphp
                        <div class="field field-wide">
                            <label>Status pernikahan</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Belum menikah', 'label' => 'Belum menikah'], ['value' => 'Sudah menikah', 'label' => 'Sudah menikah'], ['value' => 'Cerai', 'label' => 'Cerai']]), multiple: false, value: @js($statusPernikahan) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="status_pernikahan" :value="output">
                            </div>
                        </div>

                        <div class="field field-wide">
                            <label>Golongan darah</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'A', 'label' => 'A'], ['value' => 'B', 'label' => 'B'], ['value' => 'AB', 'label' => 'AB'], ['value' => 'O', 'label' => 'O']]), multiple: false, value: @js(old('golongan_darah', $userDetail?->golongan_darah)) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="golongan_darah" :value="output">
                            </div>
                        </div>

                        <div class="field field-wide">
                            <label>Agama</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Islam', 'label' => 'Islam'], ['value' => 'Kristen', 'label' => 'Kristen'], ['value' => 'Katolik', 'label' => 'Katolik'], ['value' => 'Hindu', 'label' => 'Hindu'], ['value' => 'Buddha', 'label' => 'Buddha'], ['value' => 'Konghucu', 'label' => 'Konghucu']]), multiple: false, value: @js(old('agama', $userDetail?->agama)) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="agama" :value="output">
                            </div>
                        </div>

                        <div class="field">
                            <label>Pernah ke Jepang</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => '0', 'label' => 'Belum pernah'], ['value' => '1', 'label' => 'Pernah']]), multiple: false, value: @js((string) old('pernah_ke_jepang', (int) $userDetail?->pernah_ke_jepang)) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="pernah_ke_jepang" :value="output">
                            </div>
                        </div>

                        <div class="field">
                            <label>Punya paspor</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => '0', 'label' => 'Belum punya'], ['value' => '1', 'label' => 'Sudah punya']]), multiple: false, value: @js((string) old('punya_paspor', (int) $userDetail?->punya_paspor)) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="punya_paspor" :value="output">
                            </div>
                        </div>

                        <div class="field">
                            <label>Tangan ahli</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'kanan', 'label' => 'Kanan'], ['value' => 'kiri', 'label' => 'Kiri'], ['value' => 'keduanya', 'label' => 'Keduanya']]), multiple: false, value: @js(old('tangan_utama', $userDetail?->tangan_utama) ?: 'kanan') })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="hidden" name="tangan_utama" :value="output">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">学</span>
                        <h2>Alamat &amp; pendidikan</h2>
                        <p class="helper-text">Tempat tinggal, sekolah, dan pengalamanmu sejauh ini.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="field field-wide">
                            <label for="alamat">Alamat lengkap</label>
                            <textarea id="alamat" name="alamat" rows="3" required @error('alamat') aria-invalid="true" @enderror>{{ old('alamat', $userDetail?->alamat) }}</textarea>
                        </div>

                        <div class="profile-repeat">
                            <div class="repeat-head">
                                <span class="repeat-title">Pendidikan</span>
                                <button type="button" class="btn btn-secondary btn-small" onclick="edu_add()">+ Tambah pendidikan</button>
                            </div>
                            <div id="edus">
                                @forelse($edu as $i => $row)
                                    <div data-edu-idx="{{ $i }}" class="repeat-group edu-group">
                                        <input type="number" name="pendidikan[{{ $i }}][tahun]" inputmode="numeric" placeholder="Tahun" value="{{ $row['tahun'] ?? '' }}" required>
                                        <input type="text" name="pendidikan[{{ $i }}][nama_sekolah]" placeholder="Nama sekolah" value="{{ $row['nama_sekolah'] ?? '' }}" required>
                                        <input type="text" name="pendidikan[{{ $i }}][jurusan]" placeholder="Jurusan" value="{{ $row['jurusan'] ?? '' }}" required>
                                        <button type="button" class="repeat-remove" onclick="delEdu(this.parentElement)">Hapus</button>
                                    </div>
                                @empty
                                    <div data-edu-idx="0" class="repeat-group edu-group">
                                        <input type="number" name="pendidikan[0][tahun]" inputmode="numeric" placeholder="Tahun" required>
                                        <input type="text" name="pendidikan[0][nama_sekolah]" placeholder="Nama sekolah" required>
                                        <input type="text" name="pendidikan[0][jurusan]" placeholder="Jurusan" required>
                                        <button type="button" class="repeat-remove" onclick="delEdu(this.parentElement)">Hapus</button>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="profile-repeat">
                            <div class="repeat-head">
                                <span class="repeat-title">Pengalaman kerja / magang</span>
                                <button type="button" class="btn btn-secondary btn-small" onclick="exp_add()">+ Tambah pengalaman</button>
                            </div>
                            <div id="exps">
                                @forelse($exp as $item)
                                    <div class="repeat-group exp-group">
                                        <input type="text" name="pengalaman[]" placeholder="mis. Magang di bengkel motor, 6 bulan" value="{{ $item }}">
                                        <button type="button" class="repeat-remove" onclick="delExp(this.parentElement)">Hapus</button>
                                    </div>
                                @empty
                                    <div class="repeat-group exp-group">
                                        <input type="text" name="pengalaman[]" placeholder="mis. Magang di bengkel motor, 6 bulan">
                                        <button type="button" class="repeat-remove" onclick="delExp(this.parentElement)">Hapus</button>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">家</span>
                        <h2>Keluarga</h2>
                        <p class="helper-text">Siapa saja anggota keluargamu?</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="profile-repeat">
                            <div class="repeat-head">
                                <span class="repeat-title">Susunan keluarga (utama)</span>
                                <button type="button" class="btn btn-secondary btn-small" onclick="fam_add()">+ Tambah anggota</button>
                            </div>
                            <div id="fams">
                                @forelse($fam as $i => $row)
                                    <div data-fam-idx="{{ $i }}" class="repeat-group family-group">
                                        <input type="text" name="struktur_keluarga[{{ $i }}][relasi]" placeholder="Hubungan (Ayah, Ibu…)" value="{{ $row['relasi'] ?? '' }}" required>
                                        <input type="text" name="struktur_keluarga[{{ $i }}][nama]" placeholder="Nama lengkap" value="{{ $row['nama'] ?? '' }}" required>
                                        <input type="number" name="struktur_keluarga[{{ $i }}][umur]" inputmode="numeric" placeholder="Usia" value="{{ $row['umur'] ?? '' }}" required>
                                        <input type="text" name="struktur_keluarga[{{ $i }}][pekerjaan]" placeholder="Pekerjaan" value="{{ $row['pekerjaan'] ?? '' }}" required>
                                        <input type="text" name="struktur_keluarga[{{ $i }}][gaji]" placeholder="Gaji / bulan" value="{{ $row['gaji'] ?? '' }}" required>
                                        <button type="button" class="repeat-remove" onclick="delFam(this.parentElement)">Hapus</button>
                                    </div>
                                @empty
                                    <div data-fam-idx="0" class="repeat-group family-group">
                                        <input type="text" name="struktur_keluarga[0][relasi]" placeholder="Hubungan (Ayah, Ibu…)" required>
                                        <input type="text" name="struktur_keluarga[0][nama]" placeholder="Nama lengkap" required>
                                        <input type="number" name="struktur_keluarga[0][umur]" inputmode="numeric" placeholder="Usia" required>
                                        <input type="text" name="struktur_keluarga[0][pekerjaan]" placeholder="Pekerjaan" required>
                                        <input type="text" name="struktur_keluarga[0][gaji]" placeholder="Gaji / bulan" required>
                                        <button type="button" class="repeat-remove" onclick="delFam(this.parentElement)">Hapus</button>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">夢</span>
                        <h2>Rencana &amp; sertifikat</h2>
                        <p class="helper-text">Tinggal pilih yang cocok denganmu, boleh lebih dari satu.</p>
                    </div>
                    <div class="profile-section-body">
                        @php $tujuan = old('tujuan_ke_jepang', $userDetail?->tujuan_ke_jepang); @endphp
                        <div class="field field-wide">
                            <label>Tujuan ke Jepang</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Bekerja', 'label' => 'Bekerja'], ['value' => 'Membangun modal usaha', 'label' => 'Membangun modal usaha'], ['value' => 'Belajar keterampilan', 'label' => 'Belajar keterampilan'], ['value' => 'Membantu keluarga', 'label' => 'Membantu keluarga'], ['value' => 'Pengalaman baru', 'label' => 'Pengalaman baru']]), multiple: true, value: @js($tujuan) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="text" class="chip-other" placeholder="Lainnya? Tulis sendiri, pisahkan dengan koma" x-model="other">
                                <input type="hidden" name="tujuan_ke_jepang" :value="output">
                            </div>
                        </div>

                        @php $tujuanKembali = old('tujuan_stlh_kembali', $userDetail?->tujuan_stlh_kembali); @endphp
                        <div class="field field-wide">
                            <label>Setelah pulang dari Jepang, rencana apa?</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Membuka usaha', 'label' => 'Membuka usaha'], ['value' => 'Bekerja di perusahaan', 'label' => 'Bekerja di perusahaan'], ['value' => 'Melanjutkan sekolah', 'label' => 'Melanjutkan sekolah'], ['value' => 'Kembali ke Jepang', 'label' => 'Kembali ke Jepang'], ['value' => 'Belum tahu', 'label' => 'Belum tahu']]), multiple: true, value: @js($tujuanKembali) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="text" class="chip-other" placeholder="Lainnya? Tulis sendiri, pisahkan dengan koma" x-model="other">
                                <input type="hidden" name="tujuan_stlh_kembali" :value="output">
                            </div>
                        </div>

                        @php $kelebihan = old('kelebihan', $userDetail?->kelebihan); @endphp
                        <div class="field field-wide">
                            <label>Kelebihan</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Disiplin', 'label' => 'Disiplin'], ['value' => 'Rajin', 'label' => 'Rajin'], ['value' => 'Teliti', 'label' => 'Teliti'], ['value' => 'Cepat belajar', 'label' => 'Cepat belajar'], ['value' => 'Kerja sama tim', 'label' => 'Kerja sama tim'], ['value' => 'Jujur', 'label' => 'Jujur'], ['value' => 'Sabar', 'label' => 'Sabar'], ['value' => 'Bertanggung jawab', 'label' => 'Bertanggung jawab']]), multiple: true, value: @js($kelebihan) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="text" class="chip-other" placeholder="Lainnya? Tulis sendiri, pisahkan dengan koma" x-model="other">
                                <input type="hidden" name="kelebihan" :value="output">
                            </div>
                        </div>

                        @php $kekurangan = old('kekurangan', $userDetail?->kekurangan); @endphp
                        <div class="field field-wide">
                            <label>Kekurangan</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Pemalu', 'label' => 'Pemalu'], ['value' => 'Mudah gugup', 'label' => 'Mudah gugup'], ['value' => 'Kurang teliti', 'label' => 'Kurang teliti'], ['value' => 'Kurang percaya diri', 'label' => 'Kurang percaya diri'], ['value' => 'Terlalu perfeksionis', 'label' => 'Terlalu perfeksionis'], ['value' => 'Kurang sabar', 'label' => 'Kurang sabar']]), multiple: true, value: @js($kekurangan) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="text" class="chip-other" placeholder="Lainnya? Tulis sendiri, pisahkan dengan koma" x-model="other">
                                <input type="hidden" name="kekurangan" :value="output">
                            </div>
                        </div>

                        @php $hobi = old('hobi', $userDetail?->hobi); @endphp
                        <div class="field field-wide">
                            <label>Hobi</label>
                            <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Olahraga', 'label' => 'Olahraga'], ['value' => 'Membaca', 'label' => 'Membaca'], ['value' => 'Musik', 'label' => 'Musik'], ['value' => 'Memasak', 'label' => 'Memasak'], ['value' => 'Menggambar', 'label' => 'Menggambar'], ['value' => 'Game', 'label' => 'Game'], ['value' => 'Traveling', 'label' => 'Traveling'], ['value' => 'Memancing', 'label' => 'Memancing'], ['value' => 'Otomotif', 'label' => 'Otomotif']]), multiple: true, value: @js($hobi) })">
                                <div class="chip-options">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                    </template>
                                </div>
                                <input type="text" class="chip-other" placeholder="Lainnya? Tulis sendiri, pisahkan dengan koma" x-model="other">
                                <input type="hidden" name="hobi" :value="output">
                            </div>
                        </div>

                        <div class="profile-subpanel">
                            <span class="repeat-title">Sertifikat yang dimiliki</span>
                            @php $jlpt = old('sertif_jlpt', $userDetail?->sertif_jlpt); @endphp
                            <div class="field field-wide">
                                <label>Sertifikat JLPT / setara</label>
                                <div class="chip-field" x-data="chipField({ options: @js([['value' => 'Belum ada', 'label' => 'Belum ada'], ['value' => 'N5', 'label' => 'N5'], ['value' => 'N4', 'label' => 'N4'], ['value' => 'N3', 'label' => 'N3'], ['value' => 'N2', 'label' => 'N2'], ['value' => 'N1', 'label' => 'N1']]), multiple: false, value: @js($jlpt) })">
                                    <div class="chip-options">
                                        <template x-for="opt in options" :key="opt.value">
                                            <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                        </template>
                                    </div>
                                    <input type="hidden" name="sertif_jlpt" :value="output">
                                </div>
                            </div>
                            <div class="field field-wide">
                                <label>Punya SIM A</label>
                                <div class="chip-field" x-data="chipField({ options: @js([['value' => '0', 'label' => 'Belum punya'], ['value' => '1', 'label' => 'Sudah punya']]), multiple: false, value: @js((string) old('punya_sim_a', (int) $userDetail?->punya_sim_a)) })">
                                    <div class="chip-options">
                                        <template x-for="opt in options" :key="opt.value">
                                            <button type="button" class="chip" :class="{ 'is-active': is(opt.value) }" @click="toggle(opt.value)" x-text="opt.label"></button>
                                        </template>
                                    </div>
                                    <input type="hidden" name="punya_sim_a" :value="output">
                                </div>
                            </div>
                            <div class="field field-wide">
                                <label for="sertif_lain">Sertifikat lainnya</label>
                                <input id="sertif_lain" name="sertif_lain" type="text" value="{{ old('sertif_lain', $userDetail?->sertif_lain) }}">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="profile-section">
                    <div class="profile-section-aside">
                        <span class="profile-section-icon" aria-hidden="true">縁</span>
                        <h2>Kerabat / kenalan di Jepang</h2>
                        <p class="helper-text">Kalau ada yang tinggal di Jepang, isi di sini. Kosongkan jika tidak ada.</p>
                    </div>
                    <div class="profile-section-body">
                        <div class="form-grid">
                            <div class="field">
                                <label for="relasi_nama">Nama</label>
                                <input id="relasi_nama" name="relasi_di_jepang[nama]" type="text" value="{{ $relasi['nama'] ?? '' }}">
                            </div>
                            <div class="field">
                                <label for="relasi_hubungan">Hubungan</label>
                                <select id="relasi_hubungan" name="relasi_di_jepang[hubungan]">
                                    <option value="">Pilih hubungan</option>
                                    @foreach($hubunganOptions as $option)
                                        <option value="{{ $option }}" @selected(($relasi['hubungan'] ?? '') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="relasi_pekerjaan">Pekerjaan</label>
                                <input id="relasi_pekerjaan" name="relasi_di_jepang[pekerjaan]" type="text" value="{{ $relasi['pekerjaan'] ?? '' }}">
                            </div>
                            <div class="field">
                                <label for="relasi_usia">Usia</label>
                                <input id="relasi_usia" name="relasi_di_jepang[usia]" type="number" inputmode="numeric" value="{{ $relasi['usia'] ?? '' }}">
                            </div>
                            <div class="field field-wide">
                                <label for="relasi_alamat">Alamat</label>
                                <input id="relasi_alamat" name="relasi_di_jepang[alamat]" type="text" value="{{ $relasi['alamat'] ?? '' }}">
                            </div>
                            <div class="field field-wide">
                                <label for="catatan_extra">Catatan tambahan</label>
                                <textarea id="catatan_extra" name="catatan_extra" rows="3">{{ old('catatan_extra', $userDetail?->catatan_extra) }}</textarea>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="profile-form-actions">
                    <a class="btn btn-secondary" href="{{ $isAdmin ?? false ? ($back_url ?? url('dashboard/users')) : url('dashboard') }}">Batal</a>
                    <button class="btn" type="submit">Simpan Profil</button>
                </div>
            </form>
        </div>
    </div>

    @include('users.dashboard.users.edit-scripts')
</x-base>
