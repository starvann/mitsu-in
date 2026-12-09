@props(['title' => 'Rapor'])

<x-base :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ url('assets/css/academic.css') }}">
        <link rel="stylesheet" href="{{ url('assets/css/print.css') }}">
    </x-slot:head>

    <div class="report-toolbar no-print">
        <a class="btn btn-secondary" href="{{ url('dashboard') }}">Kembali</a>
        <button class="btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="report-wrap">
        {{ $slot }}
    </div>
</x-base>
