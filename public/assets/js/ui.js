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

    function init() {
        startClock(document);
        startUploads(document);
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
