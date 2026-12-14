<x-base title="Onboarding" body-class="screen-onboard" main-class="onboard-page">
  <x-slot:head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300..700&family=Shippori+Mincho:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('assets/css/auth-v1.css') }}">
  </x-slot:head>

  @include('partials.onboarding-screen')
</x-base>
