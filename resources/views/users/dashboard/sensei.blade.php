<x-base title="Dashboard Sensei">
    <x-slot:head>
    <style>
      body {
        margin: 0;
        background: #f3ecd2;
        font-family: Arial;
      }

      .card {
        width: 90%;
        max-width: 420px;
        margin: 60px auto;
        background: white;
        padding: 30px;
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
        text-align: center;
      }

      .card a {
        width: 100%;
      }

      h1 {
        margin: 0 0 8px 0;
        font-size: 22px;
        color: #700000;
      }

      p {
        margin: 0 0 22px;
        color: #6d6154;
        font-size: 14px;
      }
    </style>
    </x-slot:head>
    <div class="card">
        <h1>Hi Sensei!</h1>
        <p>Kelola data akademik siswa.</p>
        <div class="btn-group">
          <a href="{{ url('academic') }}" role="button">Dashboard Akademik</a>
          <a href="{{ url('academic/students') }}" role="button">Data Siswa</a>
        </div>
        <div class="btn-group">
          <a href="{{ url('academic/classes') }}" role="button">Kelas</a>
          <a href="{{ url('dashboard/change-pass') }}/{{ auth()->id() }}" role="button">Ganti Password</a>
        </div>
        <a href="{{ url('logout') }}" role="button">Log out</a>
    </div>
</x-base>
