/* Mitsu-in UI helpers — no build step, no dependencies. */
function studentDirectory(config = {}) {
    return {
        open: false,
        loading: false,
        error: null,
        student: null,
        summary: null,
        lengkap: false,
        isAdmin: Boolean(config.isAdmin),
        show(student) {
            this.student = student;
            this.summary = null;
            this.error = null;
            this.open = true;
            this.loading = true;

            fetch('/academic/students/' + student.id + '/summary', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then((data) => {
                    this.summary = data;
                })
                .catch(() => {
                    this.error = 'Ringkasan siswa gagal dimuat. Coba tutup lalu buka kembali.';
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        close() {
            this.open = false;
            this.loading = false;
            this.error = null;
            this.student = null;
            this.summary = null;
        },
        score(value) {
            return value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
        number(value) {
            return value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID');
        },
        percent(value) {
            return value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID') + '%';
        },
    };
}

(function () {
    'use strict';

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function startClock(root) {
        var scope = root || document;
        var clocks = scope.querySelectorAll('[data-clock]');

        if (!clocks.length) {
            return;
        }

        function tick() {
            var now = new Date();

            clocks.forEach(function (clock) {
                var hours = clock.querySelector('[data-clock-hours]');
                var minutes = clock.querySelector('[data-clock-minutes]');
                var seconds = clock.querySelector('[data-clock-seconds]');

                if (hours) {
                    hours.textContent = pad(now.getHours());
                }
                if (minutes) {
                    minutes.textContent = pad(now.getMinutes());
                }
                if (seconds) {
                    seconds.textContent = pad(now.getSeconds());
                }
            });
        }

        tick();
        window.setInterval(tick, 1000);
    }

    function startUploads(root) {
        var scope = root || document;
        var drops = scope.querySelectorAll('[data-upload-drop]');

        drops.forEach(function (drop) {
            var input = drop.querySelector('input[type="file"]');
            var name = drop.querySelector('[data-upload-name]');
            var defaultText = name ? name.textContent : '';

            if (!input) {
                return;
            }

            input.addEventListener('change', function () {
                if (!name) {
                    return;
                }

                if (input.files && input.files.length) {
                    name.textContent = input.files[0].name;
                } else {
                    name.textContent = defaultText;
                }
            });

            ['dragenter', 'dragover'].forEach(function (eventName) {
                drop.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    drop.classList.add('is-dragging');
                });
            });

            ['dragleave', 'drop'].forEach(function (eventName) {
                drop.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    drop.classList.remove('is-dragging');
                });
            });

            drop.addEventListener('drop', function (event) {
                if (!event.dataTransfer || !event.dataTransfer.files.length) {
                    return;
                }

                input.files = event.dataTransfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }

    function startSearchableSelects(root) {
        var scope = root || document;

        scope.querySelectorAll('select').forEach(function (select) {
            if (select.multiple || select.size > 0 || select.dataset.searchReady) return;
            if (!select.hasAttribute('data-searchable') && select.options.length <= 20) return;

            select.dataset.searchReady = '1';
            var shell = document.createElement('div');
            var trigger = document.createElement('button');
            var value = document.createElement('span');
            var chevron = document.createElement('span');
            var dropdown = document.createElement('div');
            var search = document.createElement('input');
            var options = document.createElement('div');
            var empty = document.createElement('div');
            var items = Array.from(select.options).map(function (option) { return { option: option, label: option.textContent.trim() }; });
            var activeIndex = -1;

            shell.className = 'ui-search-select';
            trigger.type = 'button';
            trigger.className = 'ui-search-select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            value.className = 'ui-search-select-value';
            chevron.className = 'ui-search-select-chevron';
            chevron.textContent = '⌄';
            dropdown.className = 'ui-search-select-dropdown';
            dropdown.hidden = true;
            search.type = 'search';
            search.className = 'ui-search-select-search';
            search.placeholder = select.dataset.searchPlaceholder || 'Cari…';
            search.autocomplete = 'off';
            options.className = 'ui-search-select-options';
            options.setAttribute('role', 'listbox');
            empty.className = 'ui-search-select-empty';
            empty.textContent = 'Tidak ada pilihan.';
            empty.hidden = true;

            trigger.append(value, chevron);
            dropdown.append(search, options, empty);
            var parent = select.parentNode;
            parent.insertBefore(shell, select);
            shell.append(trigger, dropdown, select);
            select.hidden = true;

            function syncValue() {
                var current = select.options[select.selectedIndex];
                value.textContent = current ? current.textContent.trim() : (select.dataset.placeholder || 'Pilih…');
                trigger.classList.toggle('is-placeholder', !current || current.value === '');
            }
            function close() {
                dropdown.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                shell.classList.remove('is-open');
                activeIndex = -1;
            }
            function open() {
                dropdown.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                shell.classList.add('is-open');
                search.value = '';
                render();
                search.focus();
            }
            function filtered() {
                var query = search.value.trim().toLocaleLowerCase();
                return items.filter(function (item) { return item.label.toLocaleLowerCase().includes(query); });
            }
            function choose(item) {
                if (!item) return;
                select.value = item.option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                syncValue();
                close();
            }
            function render() {
                var visible = filtered();
                options.innerHTML = '';
                activeIndex = -1;
                empty.hidden = visible.length > 0;
                visible.forEach(function (item) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'ui-search-select-option';
                    button.setAttribute('role', 'option');
                    button.textContent = item.label;
                    button.setAttribute('aria-selected', item.option.value === select.value ? 'true' : 'false');
                    button.addEventListener('mousedown', function (event) { event.preventDefault(); choose(item); });
                    options.appendChild(button);
                });
            }
            function move(delta) {
                var buttons = options.querySelectorAll('.ui-search-select-option');
                if (!buttons.length) return;
                activeIndex = Math.max(0, Math.min(activeIndex + delta, buttons.length - 1));
                buttons[activeIndex].focus();
            }

            trigger.addEventListener('click', function () { dropdown.hidden ? open() : close(); });
            search.addEventListener('input', render);
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') close();
                else if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
                else if (event.key === 'Enter' && filtered().length) { event.preventDefault(); choose(filtered()[0]); }
            });
            options.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { close(); trigger.focus(); }
                else if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
                else if (event.key === 'ArrowUp') { event.preventDefault(); activeIndex <= 0 ? search.focus() : move(-1); }
                else if (event.key === 'Enter') { event.preventDefault(); choose(filtered()[activeIndex]); }
            });
            select.addEventListener('change', syncValue);
            document.addEventListener('click', function (event) { if (!shell.contains(event.target)) close(); });
            syncValue();
        });
    }

    function loadPresence() {
        var ring = document.getElementById('presenceRing');
        var source = document.getElementById('presenceData');

        if (!ring || !source) {
            return;
        }

        var url = source.getAttribute('data-url');

        if (!url) {
            return;
        }

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Presence request failed');
                }
                return response.json();
            })
            .then(function (data) {
                ring.innerHTML = data.svg;
                ring.classList.remove('is-loading');

                var counts = {
                    hadir: data.hadir,
                    alpha: data.alpha,
                    darurat: data.darurat,
                    izin: data.izin,
                    sakit: data.sakit,
                };

                Object.keys(counts).forEach(function (key) {
                    var target = document.querySelector('[data-presence="' + key + '"]');
                    if (target) {
                        target.textContent = counts[key] + ' Hari ' + key;
                    }
                });

                var month = document.querySelector('[data-presence-month]');
                if (month && data.tanggal) {
                    month.textContent = data.tanggal;
                }
            })
            .catch(function () {
                ring.classList.remove('is-loading');
                ring.innerHTML = '<p class="ui-helper" style="color:rgba(255,255,255,.7);text-align:center">Data presensi belum tersedia.</p>';
            });
    }

    function startActionPopovers() {
        if (!('popover' in HTMLElement.prototype)) {
            return;
        }

        document.querySelectorAll('[popovertarget]').forEach(function (trigger) {
            var id = trigger.getAttribute('popovertarget');
            var popover = id ? document.getElementById(id) : null;

            if (!popover || !popover.hasAttribute('popover')) {
                return;
            }

            popover.addEventListener('toggle', function (event) {
                if (event.newState !== 'open') {
                    return;
                }

                var rect = trigger.getBoundingClientRect();
                var gap = 6;
                var margin = 8;
                var width = popover.offsetWidth;
                var height = popover.offsetHeight;
                var left = Math.max(margin, Math.min(rect.right - width, window.innerWidth - width - margin));
                var top = rect.bottom + gap;

                if (top + height > window.innerHeight - margin) {
                    top = Math.max(margin, rect.top - height - gap);
                }

                popover.style.left = left + 'px';
                popover.style.top = top + 'px';
            });
        });
    }

    function init() {
        startClock(document);
        startUploads(document);
        startSearchableSelects(document);
        startActionPopovers();
        loadPresence();

        document.addEventListener('click', function (event) {
            document.querySelectorAll('details.academic-more[open]').forEach(function (details) {
                if (!details.contains(event.target)) {
                    details.open = false;
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
