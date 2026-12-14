<script>
    // Chip field: ganti input tunggal/array jadi pilihan tombol (Alpine component).
    function chipField({ options = [], multiple = false, value = null } = {}) {
        return {
            options,
            multiple,
            other: '',
            selected: [],
            init() {
                const vals = Array.isArray(value)
                    ? value
                    : (value == null ? [] : String(value).split(',').map((v) => v.trim()).filter(Boolean));
                if (this.multiple) {
                    const known = this.options.map((o) => o.value);
                    this.selected = vals.filter((v) => known.includes(v));
                    this.other = vals.filter((v) => ! known.includes(v)).join(', ');
                } else {
                    this.selected = vals.length ? [vals[0]] : [];
                }
            },
            is(v) {
                return this.selected.includes(v);
            },
            toggle(v) {
                if (this.selected.includes(v)) {
                    this.selected = this.selected.filter((x) => x !== v);
                } else if (this.multiple) {
                    this.selected.push(v);
                } else {
                    this.selected = [v];
                }
            },
            get output() {
                if (! this.multiple) {
                    return this.selected[0] ?? '';
                }
                const extra = this.other.split(',').map((v) => v.trim()).filter(Boolean);

                return [...this.selected, ...extra].join(', ');
            },
        };
    }

    function query(s) {
        return document.querySelector(s);
    }

    function queryAll(s) {
        return document.querySelectorAll(s);
    }

    function createElement(tag, prop = {}) {
        return Object.assign(document.createElement(tag), prop);
    }

    const edus = query('#edus');
    const exps = query('#exps');
    const fams = query('#fams');
    const prevImg = query('#prevImg');
    const inputImg = query('#gambar_profil');
    if (inputImg) {
        inputImg.onchange = () => {
            const reader = new FileReader();
            reader.readAsDataURL(inputImg.files[0]);
            reader.onload = () => {
                prevImg.src = reader.result;
                prevImg.hidden = false;
            };
        };
    }

    function edu_add() {
        let eduIdx = parseInt(edus.lastElementChild.dataset.eduIdx) + 1;
        let edu = createElement('div', {
            innerHTML: `<input type="number" name="pendidikan[${eduIdx}][tahun]" inputmode="numeric" placeholder="Tahun" required>
          <input type="text" name="pendidikan[${eduIdx}][nama_sekolah]" placeholder="Nama sekolah" required>
          <input type="text" name="pendidikan[${eduIdx}][jurusan]" placeholder="Jurusan" required>
          <button type="button" class="repeat-remove" onclick="delEdu(this.parentElement)">Hapus</button>`,
            className: 'repeat-group edu-group',
        });
        edu.dataset.eduIdx = eduIdx;
        edus.appendChild(edu);
    }

    function delEdu(edu) {
        if (edus.children.length < 2) {
            return;
        }
        edus.removeChild(edu);
        reindex(edus, '.edu-group', 'pendidikan');
    }

    function exp_add() {
        exps.appendChild(createElement('div', {
            innerHTML: `<input type="text" name="pengalaman[]" placeholder="mis. Magang di bengkel motor, 6 bulan">
          <button type="button" class="repeat-remove" onclick="delExp(this.parentElement)">Hapus</button>`,
            className: 'repeat-group exp-group',
        }));
    }

    function delExp(exp) {
        if (exps.children.length < 2) {
            return;
        }
        exps.removeChild(exp);
    }

    function fam_add() {
        let famIdx = parseInt(fams.lastElementChild.dataset.famIdx) + 1;
        let fam = createElement('div', {
            innerHTML: `<input type="text" name="struktur_keluarga[${famIdx}][relasi]" placeholder="Hubungan (Ayah, Ibu…)" required>
          <input type="text" name="struktur_keluarga[${famIdx}][nama]" placeholder="Nama lengkap" required>
          <input type="number" name="struktur_keluarga[${famIdx}][umur]" inputmode="numeric" placeholder="Usia" required>
          <input type="text" name="struktur_keluarga[${famIdx}][pekerjaan]" placeholder="Pekerjaan" required>
          <input type="text" name="struktur_keluarga[${famIdx}][gaji]" placeholder="Gaji / bulan" required>
          <button type="button" class="repeat-remove" onclick="delFam(this.parentElement)">Hapus</button>`,
            className: 'repeat-group family-group',
        });
        fam.dataset.famIdx = famIdx;
        fams.appendChild(fam);
    }

    function delFam(fam) {
        if (fams.children.length < 2) {
            return;
        }
        fams.removeChild(fam);
        reindex(fams, '.family-group', 'struktur_keluarga');
    }

    // Selaraskan ulang indeks name setelah item dihapus agar Laravel menerima larik rapi.
    function reindex(container, selector, field) {
        container.querySelectorAll(selector).forEach((box, idx) => {
            box.querySelectorAll('input, textarea').forEach((input) => {
                const name = input.getAttribute('name');
                if (name) {
                    input.name = name.replace(new RegExp(`${field}\\[\\d+\\]`), `${field}[${idx}]`);
                }
            });
        });
    }
</script>
