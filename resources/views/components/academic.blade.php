@props(['title' => 'Akademik'])

<x-base :title="$title" body-class="academic-app">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="stylesheet" href="{{ url('assets/css/academic.css') }}">
        <link rel="stylesheet" href="{{ url('assets/css/ui.css') }}">
        <script defer src="{{ url('assets/js/alpine.min.js') }}"></script>
        <script defer src="{{ url('assets/js/ui.js') }}"></script>
        {!! $head ?? '' !!}
    </x-slot:head>

    @include('academic.partials.nav')

    <div class="academic-wrap">
        @if(session('success'))
            <div class="flash success">{{ session('success') }}</div>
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

        {{ $slot }}
    </div>
</x-base>
