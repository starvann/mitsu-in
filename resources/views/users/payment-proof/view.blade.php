<x-base title="Bukti Pembayaran" body-class="academic-app" no-main>
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
    </x-slot:head>

    <div class="academic-wrap">
        <div class="page-head">
            <div>
                <span class="eyebrow">Bukti Pembayaran</span>
                <h1>{{ $user->nama }}</h1>
                <p>{{ $user->email }}</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ url('dashboard/users') }}">Kembali</a>
            </div>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Status Akun</h2>
            </div>
            <div class="profile-facts">
                <div class="profile-fact">
                    <span>Status</span>
                    <form action="{{ url('/dashboard/edit-user/'.$user->id) }}" method="post" id="edit-user" class="inline-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="stat_only" value="true">
                        <select name="status" onchange="document.getElementById('edit-user').submit()">
                            <option value="pending" @selected($user->status == 'pending')>Proses daftar ulang</option>
                            <option value="accepted" @selected($user->status != 'pending')>Terdaftar</option>
                        </select>
                    </form>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Bukti Pembayaran</h2>
            </div>
            @if($user->paymentProof)
                <img class="payment-proof-img" src="{{ url($user->paymentProof->file) }}" alt="Bukti pembayaran">
            @else
                <p class="empty">Belum mengirimkan bukti pembayaran.</p>
            @endif
        </section>
    </div>
</x-base>
</content>
</invoke>
