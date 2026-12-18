(() => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const formatAverage = (value) => {
        if (value === null || value === undefined) {
            return '—';
        }

        return Number(value).toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    const normalizeRaw = (raw) => raw.trim().replace(',', '.');

    const formattedValue = (value) => {
        if (value === null || value === undefined || value === '') {
            return '';
        }

        return Number(value).toLocaleString('id-ID', {
            useGrouping: false,
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        });
    };

    const refreshEmptyState = (input) => {
        input.classList.toggle('is-empty', input.value.trim() === '');
    };

    const initTable = (section) => {
        if (!token) {
            return;
        }

        const table = section.querySelector('.grade-table');
        if (!table) {
            return;
        }

        const inputs = Array.from(section.querySelectorAll('.grade-input'));
        const historyUrl = section.dataset.historyUrl || '';
        let savingQueue = Promise.resolve();

        const grid = new Map();
        const columns = [];

        inputs.forEach((input, index) => {
            const row = Number(input.dataset.row);
            const col = input.dataset.col;

            if (!grid.has(row)) {
                grid.set(row, new Map());
            }

            grid.get(row).set(col, { input, index });

            if (!columns.includes(col)) {
                columns.push(col);
            }
        });

        const rowIndices = Array.from(grid.keys()).sort((a, b) => a - b);

        const findInput = (row, col) => grid.get(row)?.get(col)?.input ?? null;

        const setEmptyState = (input, value) => {
            input.value = value;
            refreshEmptyState(input);
            updatePrerequisites(input);
        };

        const updateAverages = (input, data) => {
            const target = input.dataset.avgTarget ? document.getElementById(input.dataset.avgTarget) : null;
            if (target) {
                target.textContent = formatAverage(data.average);
            }
        };

        const updatePrerequisites = (changed) => {
            if (changed.dataset.kind !== 'exam') {
                return;
            }

            const attempt = Number(changed.dataset.attempt || 0);
            const nextAttempt = attempt + 1;
            const studentId = changed.dataset.studentId;
            const typeId = changed.dataset.examTypeId;
            const nextCol = `${typeId}-${nextAttempt}`;
            const row = Number(changed.dataset.row);
            const next = findInput(row, nextCol);

            if (!next || Number(next.dataset.attempt || 0) === 0) {
                return;
            }

            if (!section.dataset.canEdit || section.dataset.canEdit === '0') {
                return;
            }

            const filled = changed.value.trim() !== '';
            next.disabled = !filled;
            next.title = filled ? '' : 'Isi percobaan sebelumnya terlebih dahulu.';
        };

        const save = async (input, confirmSelesai = false) => {
            const raw = normalizeRaw(input.value);
            const last = input.dataset.last ?? '';

            if (raw === normalizeRaw(last) && !confirmSelesai) {
                return;
            }

            if (raw !== '' && (!/^\d{1,4}(\.\d{1,2})?$/.test(raw) || Number(raw) < 0)) {
                input.classList.remove('grade-saving', 'grade-saved', 'is-empty');
                input.classList.add('grade-error');
                input.title = 'Nilai harus berupa angka >= 0 dengan maksimal 2 angka desimal.';

                return;
            }

            const payload = {
                student_id: Number(input.dataset.studentId),
                nilai: raw === '' ? null : raw,
            };

            if (input.dataset.kind === 'exam') {
                payload.exam_type_id = Number(input.dataset.examTypeId);
                payload.percobaan = Number(input.dataset.attempt || 0);
            } else {
                payload.kategori = input.dataset.kategori;
                payload.bab = Number(input.dataset.bab);
            }

            if (confirmSelesai) {
                payload.konfirmasi = true;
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

                if (!response.ok) {
                    let message = 'Gagal menyimpan nilai.';
                    let errors = {};

                    if (response.status === 422) {
                        const body = await response.json();
                        errors = body.errors ?? {};
                        message = Object.values(errors).flat().join(' ') || message;
                    } else if (response.status === 403) {
                        message = 'Anda tidak berhak mengubah nilai ini.';
                    }

                    if (errors.confirm && !confirmSelesai) {
                        input.classList.remove('grade-saving');
                        const ok = window.confirm(Object.values(errors.confirm).flat().join(' '));
                        if (ok) {
                            await save(input, true);
                        }
                        return;
                    }

                    throw new Error(message);
                }

                const data = await response.json();
                setEmptyState(input, formattedValue(data.nilai));
                input.dataset.last = input.value;
                input.classList.remove('grade-saving');
                input.classList.add('grade-saved');
                updateAverages(input, data);

                window.setTimeout(() => input.classList.remove('grade-saved'), 1200);
            } catch (error) {
                input.classList.remove('grade-saving', 'grade-saved');
                input.classList.add('grade-error');
                input.title = error.message || 'Gagal menyimpan nilai.';
                window.alert(error.message || 'Gagal menyimpan nilai.');
            }
        };

        const queueSave = (input) => {
            savingQueue = savingQueue.then(() => save(input));
            return savingQueue;
        };

        const focusCell = (row, col) => {
            const target = findInput(row, col);
            if (target && !target.disabled) {
                target.focus();
                target.select();
            }
        };

        const moveVertical = (input, delta) => {
            const row = Number(input.dataset.row);
            const index = rowIndices.indexOf(row);
            const nextRow = rowIndices[index + delta];

            if (nextRow !== undefined) {
                focusCell(nextRow, input.dataset.col);
            }
        };

        const moveHorizontal = (input, delta) => {
            const row = Number(input.dataset.row);
            const col = input.dataset.col;
            const colIndex = columns.indexOf(col);
            let nextColIndex = colIndex + delta;

            while (nextColIndex >= 0 && nextColIndex < columns.length) {
                const candidate = findInput(row, columns[nextColIndex]);
                if (candidate) {
                    if (!candidate.disabled) {
                        candidate.focus();
                        candidate.select();
                        return;
                    }
                    nextColIndex += delta;
                    continue;
                }
                nextColIndex += delta;
            }
        };

        inputs.forEach((input) => {
            refreshEmptyState(input);

            input.addEventListener('blur', () => {
                const raw = normalizeRaw(input.value);
                const last = normalizeRaw(input.dataset.last ?? '');

                if (raw !== last) {
                    queueSave(input);
                }
            });

            input.addEventListener('input', () => refreshEmptyState(input));

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    queueSave(input).then(() => moveVertical(input, event.shiftKey ? -1 : 1));
                    return;
                }

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    queueSave(input).then(() => moveVertical(input, 1));
                    return;
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    queueSave(input).then(() => moveVertical(input, -1));
                    return;
                }

                if (event.key === 'ArrowLeft' && input.selectionStart === 0 && input.selectionEnd === 0) {
                    event.preventDefault();
                    moveHorizontal(input, -1);
                    return;
                }

                if (event.key === 'ArrowRight' && input.selectionStart === input.value.length && input.selectionEnd === input.value.length) {
                    event.preventDefault();
                    moveHorizontal(input, 1);
                }
            });

            input.addEventListener('paste', (event) => {
                const text = event.clipboardData?.getData('text/plain') ?? '';
                if (!text.includes('\t') && !/[\r\n]/.test(text)) {
                    return;
                }

                event.preventDefault();

                const matrix = text
                    .replace(/\r/g, '')
                    .split('\n')
                    .map((line) => line.split('\t'))
                    .filter((line, lineIndex, all) => !(lineIndex === all.length - 1 && line.every((cell) => cell.trim() === '')));

                const startRow = rowIndices.indexOf(Number(input.dataset.row));
                const startCol = columns.indexOf(input.dataset.col);
                const targets = [];

                matrix.forEach((line, rOffset) => {
                    const targetRow = rowIndices[startRow + rOffset];
                    if (targetRow === undefined) {
                        return;
                    }

                    line.forEach((cell, cOffset) => {
                        const targetCol = columns[startCol + cOffset];
                        if (targetCol === undefined) {
                            return;
                        }

                        const target = findInput(targetRow, targetCol);
                        if (!target || target.disabled) {
                            return;
                        }

                        target.value = cell.trim();
                        refreshEmptyState(target);
                        targets.push(target);
                    });
                });

                targets.reduce((promise, target) => promise.then(() => save(target)), Promise.resolve());
            });
        });

        const singleSelect = section.querySelector('.single-column-select');
        if (singleSelect) {
            singleSelect.addEventListener('change', () => {
                const value = singleSelect.value;
                const headers = section.querySelectorAll('[data-col-key]');

                headers.forEach((cell) => cell.classList.remove('is-active-col'));

                if (value === '') {
                    table.dataset.mode = 'all';
                    return;
                }

                table.dataset.mode = 'single';
                headers.forEach((cell) => {
                    if (cell.dataset.colKey === value) {
                        cell.classList.add('is-active-col');
                    }
                });
            });
        }

        const modal = section.querySelector('.grade-history-modal');
        const modalBody = modal?.querySelector('.grade-history-body');
        const modalSubtitle = modal?.querySelector('.grade-history-subtitle');

        const closeHistory = () => {
            if (modal) {
                modal.hidden = true;
            }
        };

        const showHistory = async (params) => {
            if (!modal || !modalBody || !historyUrl) {
                return;
            }

            modal.hidden = false;
            modalBody.innerHTML = '<p class="empty">Memuat riwayat…</p>';
            if (modalSubtitle) {
                const labels = {
                    exam: `Ujian #${params.exam_type_id} · Percobaan ${params.percobaan + 1}`,
                    chapter: `Bab ${params.bab} · ${params.kategori}`,
                };
                modalSubtitle.textContent = labels[params.jenis] ?? '';
            }

            try {
                const url = new URL(historyUrl, window.location.origin);
                Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));

                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('Gagal memuat riwayat.');
                }

                const data = await response.json();
                const logs = data.logs ?? [];

                if (logs.length === 0) {
                    modalBody.innerHTML = '<p class="empty">Belum ada riwayat perubahan untuk sel ini.</p>';
                    return;
                }

                modalBody.innerHTML = '';

                const list = document.createElement('ul');
                list.className = 'grade-history-list';
                logs.forEach((log) => {
                    const item = document.createElement('li');
                    const before = log.nilai_lama === null ? 'kosong' : formatAverage(log.nilai_lama);
                    const after = log.nilai_baru === null ? 'kosong' : formatAverage(log.nilai_baru);
                    const context = log.konteks?.konfirmasi_kelas_selesai ? ' · konfirmasi kelas Selesai' : '';
                    item.innerHTML = `
                        <div><strong>${log.aksi}</strong> · ${log.waktu_label}</div>
                        <div class="muted">${log.pengguna} · ${before} → ${after}${context}</div>
                    `;
                    list.appendChild(item);
                });
                modalBody.appendChild(list);
            } catch (error) {
                modalBody.innerHTML = `<p class="empty">${error.message}</p>`;
            }
        };

        section.querySelectorAll('[data-history-open]').forEach((button) => {
            button.addEventListener('click', () => {
                try {
                    showHistory(JSON.parse(button.dataset.historyOpen));
                } catch (error) {
                    // ignore malformed attributes
                }
            });
        });

        if (modal) {
            modal.querySelectorAll('[data-history-close]').forEach((element) => {
                element.addEventListener('click', closeHistory);
            });
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal && !modal.hidden) {
                closeHistory();
            }
        });
    };

    document.querySelectorAll('[data-grade-table]').forEach(initTable);
})();
