<x-base :title="'Pembayaran — '.$student->nama" body-class="academic-app" no-main>
    <x-slot:head>
        @vite(['resources/css/academic-ui.css'])
    </x-slot:head>

    @include('users.dashboard.partials.panel-nav')

    <div class="academic-wrap payment-page">
        <div class="page-head">
            <div>
                <span class="eyebrow">Panel Finance</span>
                <h1>{{ $student->nama }}</h1>
                <p>{{ $student->email }} · {{ $student->branch?->nama ?? 'Tanpa cabang' }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('dashboard.finance.show', $student) }}">Muat Ulang</a>
                <a class="btn btn-secondary" href="{{ route('dashboard.finance.index') }}">Kembali</a>
            </div>
        </div>

        @if($student->archived_at)
            <div class="flash success">Siswa sudah terarsip otomatis.</div>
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

        <div class="payment-detail-grid">
            <section class="panel">
                <div class="panel-head">
                    <h2>Paket Rp{{ number_format($summary['package_total'], 0, ',', '.') }}</h2>
                    <span class="badge {{ $summary['package_complete'] ? 'badge-ok' : 'badge-warn' }}">
                        {{ $summary['package_complete'] ? 'Lunas' : 'Belum lunas' }}
                    </span>
                </div>
                <div class="profile-facts payment-facts">
                    <div class="profile-fact">
                        <span>Paket terbayar</span>
                        <strong>Rp{{ number_format($summary['package_paid'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Sisa paket</span>
                        <strong>Rp{{ number_format($summary['package_remaining'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Status paket</span>
                        <strong>{{ $summary['package_complete'] ? 'Lunas' : 'Belum lunas' }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Job</span>
                        <strong>{{ $summary['job_passed'] ? 'Lolos job' : 'Belum lolos job' }}</strong>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Pelunasan Tahap 2</h2>
                    <span class="badge {{ $summary['pelunasan_complete'] ? 'badge-ok' : 'badge-warn' }}">
                        {{ $summary['pelunasan_complete'] ? 'Lunas' : 'Belum lunas' }}
                    </span>
                </div>
                <div class="profile-facts payment-facts">
                    <div class="profile-fact">
                        <span>Nominal target</span>
                        <strong>Rp{{ number_format($summary['pelunasan_target'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Terbayar</span>
                        <strong>Rp{{ number_format($summary['pelunasan_paid'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="profile-fact">
                        <span>Sisa pelunasan</span>
                        <strong>Rp{{ number_format($summary['pelunasan_remaining'], 0, ',', '.') }}</strong>
                    </div>
                </div>
                <form method="POST" action="{{ route('dashboard.finance.pelunasan.update', $student) }}" class="payment-inline-form">
                    @csrf
                    <div class="field">
                        <label for="pelunasan_amount">Nominal pelunasan tahap 2 (Rp)</label>
                        <input id="pelunasan_amount" type="number" name="pelunasan_amount" min="0" step="1" value="{{ old('pelunasan_amount', $student->pelunasan_amount ?? 0) }}" required>
                    </div>
                    <button class="btn" type="submit">Simpan Nominal</button>
                </form>
            </section>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Catat Pembayaran Manual</h2>
            </div>
            <form method="POST" action="{{ route('dashboard.finance.payments.store', $student) }}" class="form-grid compact-grid">
                @csrf
                <div class="field">
                    <label for="type">Jenis pembayaran</label>
                    <select id="type" name="type" required>
                        <option value="pendaftaran" @selected(old('type') === 'pendaftaran')>Pembayaran awal</option>
                        <option value="lanjutan" @selected(old('type') === 'lanjutan')>Pembayaran lanjutan (paket)</option>
                        <option value="pelunasan" @selected(old('type') === 'pelunasan')>Pelunasan tahap 2</option>
                    </select>
                </div>
                <div class="field">
                    <label for="amount">Nominal (Rp)</label>
                    <input id="amount" type="number" name="amount" min="1" step="1" value="{{ old('amount') }}" required>
                </div>
                <div class="field">
                    <label for="paid_at">Tanggal bayar</label>
                    <input id="paid_at" type="date" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}" required>
                </div>
                <div class="field field-wide">
                    <label for="note">Catatan</label>
                    <input id="note" type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Opsional">
                </div>
                <div class="field field-wide field-actions">
                    <button class="btn" type="submit">Simpan Pembayaran</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Indikator Fee Referrer</h2>
                @if($student->referrer_id)
                    <span class="badge {{ $summary['pencairan'] === 'Selesai' ? 'badge-ok' : ($summary['pencairan'] === 'Bisa dicairkan' ? 'badge-warn' : 'badge-muted') }}">
                        {{ $summary['pencairan'] }}
                    </span>
                @endif
            </div>
            @if($student->referrer_id)
                <p class="muted">Referrer: <strong>{{ $student->referrer?->nama ?? '—' }}</strong></p>
                <div class="payment-fee-grid">
                    <div class="payment-fee-card">
                        <div class="profile-fact">
                            <span>Tahap 1</span>
                            <strong>
                                {{ $summary['fee_stage_1_paid'] ? 'Sudah dibayar' : 'Belum dibayar' }}
                                · {{ $summary['fee_stage_1_eligible'] ? 'Layak' : 'Belum layak' }}
                            </strong>
                        </div>
                        <form method="POST" action="{{ route('dashboard.finance.fee.toggle', [$student, 1]) }}">
                            @csrf
                            <input type="hidden" name="paid" value="{{ $summary['fee_stage_1_paid'] ? 0 : 1 }}">
                            <button class="btn btn-secondary btn-small" type="submit"
                                @if(! $summary['fee_stage_1_paid'] && ! $summary['fee_stage_1_eligible']) disabled @endif>
                                {{ $summary['fee_stage_1_paid'] ? 'Tandai Belum Dibayar' : 'Tandai Sudah Dibayar' }}
                            </button>
                        </form>
                    </div>
                    <div class="payment-fee-card">
                        <div class="profile-fact">
                            <span>Tahap 2</span>
                            <strong>
                                {{ $summary['fee_stage_2_paid'] ? 'Sudah dibayar' : 'Belum dibayar' }}
                                · {{ $summary['fee_stage_2_eligible'] ? 'Layak' : 'Belum layak' }}
                            </strong>
                        </div>
                        <form method="POST" action="{{ route('dashboard.finance.fee.toggle', [$student, 2]) }}">
                            @csrf
                            <input type="hidden" name="paid" value="{{ $summary['fee_stage_2_paid'] ? 0 : 1 }}">
                            <button class="btn btn-secondary btn-small" type="submit"
                                @if(! $summary['fee_stage_2_paid'] && ! $summary['fee_stage_2_eligible']) disabled @endif>
                                {{ $summary['fee_stage_2_paid'] ? 'Tandai Belum Dibayar' : 'Tandai Sudah Dibayar' }}
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <p class="payment-empty">Siswa ini tidak memiliki referrer, sehingga tidak ada fee referrer.</p>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Riwayat Pembayaran</h2>
                <span class="badge badge-muted">{{ $student->payments->count() }} transaksi</span>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Catatan</th>
                            <th>Dicatat oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($student->payments->sortByDesc('paid_at') as $payment)
                            <tr>
                                <td class="nowrap">{{ $payment->paid_at?->format('d/m/Y') }}</td>
                                <td>
                                    {{ match($payment->type) {
                                        'pendaftaran' => 'Pembayaran awal',
                                        'lanjutan' => 'Pembayaran lanjutan',
                                        'pelunasan' => 'Pelunasan tahap 2',
                                        default => $payment->type,
                                    } }}
                                </td>
                                <td class="nowrap">Rp{{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td>{{ $payment->note ?? '—' }}</td>
                                <td>{{ $payment->recorder?->nama ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-base>
