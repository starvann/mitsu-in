<x-base title="Kelola {{ ucfirst($roleName) }}" no-main>
  <x-slot:head>
    <style>
      body {
        margin: 0;
        background: #f3ecd2;
        font-family: Arial;
      }

      .card {
        width: 90%;
        max-width: 450px;
        margin: 40px auto;
        background: white;
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
      }

      h1 {
        text-align: center;
        margin: 0 0 20px 0;
        color: #700000;
        font-size: 20px;
      }

      .table-wrap { overflow-x: auto; max-height: 520px; }
      table { width: 100%; border-collapse: collapse; min-width: 620px; }
      th, td { padding: 10px 8px; border-bottom: 1px solid #eee; text-align: left; font-size: 13px; }
      th { color: #700000; font-size: 11px; text-transform: uppercase; }
      .user-row { cursor: pointer; }
      .user-row:hover { background: #faf5e7; }
      .user-cell { display: flex; align-items: center; gap: 10px; }
      .user-cell img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
      .status { display: inline-block; padding: 3px 8px; border-radius: 999px; background: #f3ecd2; font-size: 11px; }
      #list { max-height: 520px; overflow-y: auto; }
      .empty { text-align: center; padding: 20px; }
    </style>
  </x-slot:head>
  @if(session('success'))
  <div class="success-msg">
    {{ session('success') }}
  </div>
  @endif
  <div class="card">
    <h1>Data {{ ucfirst($roleName) }}</h1>
    <p>Jumlah Data : {{ $dataCount }} {{ ucfirst($roleName) }}</p>

    <div class="search-box">
      <input type="text" id="search" placeholder="Cari nama/email {{ $roleName }}..." />
    </div>

    <div class="table-wrap">
      <table>
        <thead><tr><th>Pengguna</th><th>Email</th><th>Status</th></tr></thead>
        <tbody id="list"></tbody>
      </table>
    </div>
    <a href="{{ url('dashboard') }}" role="button" style="align-self: center;">Kembali</a>
  </div>

  <script>
    const BASEURL = "{{ url('/') }}";
    let searchInput = document.getElementById("search");
    let timeoutId;

    async function get_student(keyword = "") {
      let url = `{{ url('dashboard/get-users') }}?type={{ $roleCode }}`;
      if(keyword !== '') {
        url += `&q=${encodeURIComponent(keyword)}`;
      }
      try {
        const response = await fetch(url);
        const result = await response.json();
        return result;
      } catch (err) {
        console.error("Fetch error:", err);
        return null;
      }
    }

    async function renderList(keyword = "") {
      if(keyword.length < 3 && keyword.length > 0) {return;}
      const dataSiswa = await get_student(keyword);
      const list = document.getElementById("list");
      if(!dataSiswa) {return;}
      list.innerHTML = "";
      if(dataSiswa.length < 1) {list.innerHTML = `<tr><td colspan="3" class="empty">-- Kosong --</td></tr>`; return;}

      dataSiswa.forEach((s) => {
        const el = document.createElement("tr");
        el.className = "user-row";
        el.onclick = () => { window.location.href = "{{ url('dashboard/view-user') }}/" + s.id; };
        el.innerHTML = `
          <td><div class="user-cell"><img src="${BASEURL + '/assets/profiles/' + s.gambar_profil}" alt=""><strong>${s.nama}</strong></div></td>
          <td>${s.email}</td>
          <td><span class="status">${s.status == 'accepted' ? 'Terdaftar' : 'Proses daftar ulang'}</span></td>`;
        list.appendChild(el);
      });
    }

    // event pencarian
    searchInput.addEventListener("input", function () {
      clearTimeout(timeoutId);
      timeoutId = setTimeout(() => {
        renderList(searchInput.value);
      }, 500);
    });

    renderList();
  </script>
</x-base>