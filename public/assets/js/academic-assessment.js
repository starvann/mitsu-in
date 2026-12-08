(() => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const inputs = document.querySelectorAll('.grade-input');

    if (!inputs.length || !token) {
        return;
    }

    const formatAverage = (value) => {
        if (value === null || value === undefined) {
            return '—';
        }

        return Number(value).toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    const updateTargets = (input, data) => {
        const averageTarget = input.dataset.avgTarget
            ? document.getElementById(input.dataset.avgTarget)
            : null;

        if (averageTarget) {
            averageTarget.textContent = formatAverage(data.average);
        }

        const letterTarget = input.dataset.letterTarget
            ? document.getElementById(input.dataset.letterTarget)
            : null;

        if (letterTarget) {
            letterTarget.textContent = data.letter ?? '';
        }

        const badgeTarget = input.dataset.badgeTarget
            ? document.getElementById(input.dataset.badgeTarget)
            : null;

        if (badgeTarget) {
            badgeTarget.classList.remove('badge-ok', 'badge-warn', 'badge-muted');
            badgeTarget.classList.add(data.badge_class || 'badge-muted');
            badgeTarget.textContent = data.badge ?? '—';
        }
    };

    const save = async (input) => {
        const raw = input.value.trim().replace(',', '.');

        if (raw === (input.dataset.last ?? '')) {
            return;
        }

        if (raw !== '') {
            const value = Number(raw);

            if (! Number.isFinite(value) || value < 0 || value > 100 || ! /^\d{1,3}(\.\d{1,2})?$/.test(raw)) {
                input.classList.remove('grade-saving', 'grade-saved');
                input.classList.add('grade-error');
                input.title = 'Nilai harus 0–100 dengan maksimal 2 angka desimal.';

                return;
            }
        }

        const payload = {
            student_id: Number(input.dataset.studentId),
            period_id: Number(input.dataset.periodId),
            nilai: raw === '' ? null : raw,
        };

        if (input.dataset.examTypeId) {
            payload.exam_type_id = Number(input.dataset.examTypeId);
            payload.percobaan = Number(input.dataset.attempt);
        }

        if (input.dataset.kategori) {
            payload.kategori = input.dataset.kategori;
            payload.bab = Number(input.dataset.bab);
        }

        input.classList.remove('grade-error', 'grade-saved');
        input.classList.add('grade-saving');
        input.title = '';

        try {
            const response = await fetch(input.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(payload),
            });

            if (! response.ok) {
                let message = 'Gagal menyimpan nilai.';

                if (response.status === 422) {
                    const body = await response.json();
                    message = Object.values(body.errors ?? {}).flat().join(' ') || message;
                } else if (response.status === 403) {
                    message = 'Anda tidak berhak mengubah nilai ini.';
                }

                throw new Error(message);
            }

            const data = await response.json();

            input.value = data.nilai === null ? '' : String(data.nilai);
            input.dataset.last = input.value;
            input.classList.add('grade-saved');
            updateTargets(input, data);

            window.setTimeout(() => {
                input.classList.remove('grade-saved');
            }, 1200);
        } catch (error) {
            input.classList.add('grade-error');
            input.title = error.message;
        } finally {
            input.classList.remove('grade-saving');
        }
    };

    inputs.forEach((input) => {
        input.dataset.last = input.value;

        input.addEventListener('blur', () => {
            save(input);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                input.blur();
            }
        });
    });
})();
