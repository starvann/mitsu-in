<dialog id="attendance-violation-dialog" class="ui-dialog">
    <form method="POST" action="{{ route('academic.violations.store') }}">
        @csrf
        <input type="hidden" name="student_id" id="attendance-violation-student">
        <div class="ui-dialog-head">
            <div>
                <h2>Input Pelanggaran</h2>
                <p id="attendance-violation-label">Catat pelanggaran dari presensi.</p>
            </div>
            <button type="button" class="ui-modal-close" aria-label="Tutup"
                    onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <div class="ui-dialog-body">
            @if($violationTypes->isEmpty())
                <div class="flash warning">Belum ada jenis pelanggaran aktif. Admin perlu mengisi master pelanggaran terlebih dahulu.</div>
            @endif

            <div class="form-grid compact-grid">
                <div class="field field-wide">
                    <label for="attendance-violation-type">Jenis pelanggaran</label>
                    <select id="attendance-violation-type" name="violation_type_id" required data-searchable
                            onchange="syncAttendanceViolationPoints(this)">
                        <option value="">— pilih jenis pelanggaran —</option>
                        @foreach($violationTypes as $type)
                            <option value="{{ $type->id }}" data-poin="{{ $type->poin }}">{{ $type->nama }} — {{ $type->poin }} poin</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="attendance-violation-date">Tanggal</label>
                    <input id="attendance-violation-date" type="date" name="tanggal" required>
                </div>
                <div class="field">
                    <label for="attendance-violation-points">Poin</label>
                    <input id="attendance-violation-points" type="text" value="" placeholder="Otomatis" readonly>
                </div>
                <div class="field">
                    <label for="attendance-violation-action">Tindakan</label>
                    <input id="attendance-violation-action" type="text" name="tindakan" maxlength="200" placeholder="Contoh: SP1 / piket tambahan">
                </div>
                <div class="field">
                    <label for="attendance-violation-duration">Jangka waktu</label>
                    <input id="attendance-violation-duration" type="text" name="jangka_waktu" maxlength="60" placeholder="Contoh: 3 hari">
                </div>
                <div class="field">
                    <label for="attendance-violation-status">Status tindakan</label>
                    <select id="attendance-violation-status" name="status_tindakan" required>
                        @foreach($violationStatuses as $status)
                            <option value="{{ $status->value }}" @selected($status === \App\Enums\ViolationStatus::SEDANG_BERJALAN)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="attendance-violation-evidence">URL bukti</label>
                    <input id="attendance-violation-evidence" type="url" name="bukti_path" maxlength="2000" placeholder="https://...">
                </div>
                <div class="field field-wide">
                    <label for="attendance-violation-note">Keterangan bukti</label>
                    <input id="attendance-violation-note" type="text" name="keterangan_bukti" maxlength="2000">
                </div>
            </div>
        </div>
        <div class="ui-dialog-foot">
            <button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
            <button class="btn" type="submit" @disabled($violationTypes->isEmpty())>Simpan Pelanggaran</button>
        </div>
    </form>
</dialog>

@once
    <script>
        function syncAttendanceViolationPoints(select) {
            const option = select.options[select.selectedIndex];
            const points = document.getElementById('attendance-violation-points');
            points.value = option?.dataset?.poin || '';
        }

        function openAttendanceViolation(studentId, studentName, date) {
            const dialog = document.getElementById('attendance-violation-dialog');
            if (!dialog) {
                return;
            }

            dialog.querySelector('[name="student_id"]').value = studentId;
            document.getElementById('attendance-violation-label').textContent = 'Siswa: ' + studentName;
            document.getElementById('attendance-violation-date').value = date;
            document.getElementById('attendance-violation-type').value = '';
            document.getElementById('attendance-violation-points').value = '';
            document.getElementById('attendance-violation-action').value = '';
            document.getElementById('attendance-violation-duration').value = '';
            document.getElementById('attendance-violation-evidence').value = '';
            document.getElementById('attendance-violation-note').value = '';
            dialog.showModal();
        }
    </script>
@endonce
