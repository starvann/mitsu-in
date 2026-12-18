<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\ExamType;
use App\Models\ExamTypeChangeLog;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentConfigService
{
    public function ensureUjikomForClass(SchoolClass $class): void
    {
        if (! $class->exists) {
            return;
        }

        DB::transaction(function () use ($class): void {
            foreach ([1, 2] as $slot) {
                $exists = ExamType::query()
                    ->where('kelas_id', $class->id)
                    ->where('kategori', AssessmentCategory::UJIKOM->value)
                    ->where('slot', $slot)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $kode = 'ujikom-'.$slot;
                $suffix = 1;
                while (ExamType::query()->where('kelas_id', $class->id)->where('kode', $kode)->exists()) {
                    $kode = 'ujikom-'.$slot.'-'.(++$suffix);
                }

                ExamType::create([
                    'kategori' => AssessmentCategory::UJIKOM->value,
                    'kelas_id' => $class->id,
                    'slot' => $slot,
                    'kode' => $kode,
                    'label' => 'Ujikom '.$slot,
                    'urutan' => $slot,
                    'bab_awal' => null,
                    'bab_akhir' => null,
                    'max_remedial' => 2,
                    'aktif' => true,
                ]);
            }
        });
    }

    /**
     * @return array<int, ExamType>
     */
    public function shikenForClass(SchoolClass $class): array
    {
        return ExamType::query()
            ->where('kelas_id', $class->id)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function createShiken(SchoolClass $class, int $babAkhir, ?int $babAwal = null, ?string $label = null): ExamType
    {
        $existing = collect($this->shikenForClass($class));
        $last = $existing->sortByDesc('bab_akhir')->first();
        $expectedStart = $last ? (int) $last->bab_akhir + 1 : 1;

        if ($existing->isNotEmpty() && $expectedStart > 50) {
            throw ValidationException::withMessages([
                'bab_akhir' => 'Bab 1–50 sudah seluruhnya terliput Shiken. Tidak dapat menambah Shiken baru.',
            ]);
        }

        if ($babAkhir < 1 || $babAkhir > 50) {
            throw ValidationException::withMessages([
                'bab_akhir' => 'Bab akhir harus bilangan bulat 1–50.',
            ]);
        }

        if ($existing->isEmpty()) {
            $start = $babAwal ?? 1;
        } else {
            $start = $expectedStart;
            if ($babAwal !== null && $babAwal !== $expectedStart) {
                throw ValidationException::withMessages([
                    'bab_awal' => 'Shiken baru harus dimulai tepat setelah bab akhir Shiken sebelumnya, yaitu Bab '.$expectedStart.'.',
                ]);
            }
        }

        if ($start < 1 || $start > 50) {
            throw ValidationException::withMessages([
                'bab_awal' => 'Bab awal harus bilangan bulat 1–50.',
            ]);
        }

        if ($babAkhir < $start) {
            throw ValidationException::withMessages([
                'bab_akhir' => 'Bab akhir ('.$babAkhir.') harus lebih besar atau sama dengan bab awal ('.$start.').',
            ]);
        }

        $sequence = $existing->count() + 1;
        $kodeNumber = $sequence;
        while (ExamType::query()->where('kelas_id', $class->id)->where('kode', 'shiken-'.$kodeNumber)->exists()) {
            $kodeNumber++;
        }

        $urutan = ((int) $existing->max('urutan')) + 1;

        $type = ExamType::create([
            'kategori' => AssessmentCategory::SHIKEN->value,
            'kelas_id' => $class->id,
            'slot' => null,
            'kode' => 'shiken-'.$kodeNumber,
            'label' => $label !== null && trim($label) !== '' ? trim($label) : 'Shiken '.$sequence,
            'urutan' => $urutan,
            'bab_awal' => $start,
            'bab_akhir' => $babAkhir,
            'max_remedial' => 0,
            'aktif' => true,
        ]);

        $this->logConfig($type, 'tambah', null, $this->examTypeSnapshot($type));

        return $type;
    }

    public function updateUjikom(ExamType $type, ?int $babAwal, ?int $babAkhir, ?string $label = null): void
    {
        if (! $type->isUjikom()) {
            throw ValidationException::withMessages(['exam_type' => 'Jenis ujian bukan Ujikom.']);
        }

        if (($babAwal === null) !== ($babAkhir === null)) {
            throw ValidationException::withMessages([
                'bab_awal' => 'Rentang bab Ujikom harus diisi keduanya atau dikosongkan keduanya.',
            ]);
        }

        if ($babAwal !== null) {
            if ($babAwal < 1 || $babAkhir > 50 || $babAwal > $babAkhir) {
                throw ValidationException::withMessages([
                    'bab_akhir' => 'Rentang bab Ujikom harus 1–50 dan bab awal tidak melebihi bab akhir.',
                ]);
            }
        }

        $before = $this->examTypeSnapshot($type);
        $type->fill([
            'bab_awal' => $babAwal,
            'bab_akhir' => $babAkhir,
            'label' => $label !== null && trim($label) !== '' ? trim($label) : $type->label,
        ])->save();

        $this->logConfig($type, 'ubah', $before, $this->examTypeSnapshot($type));
    }

    public function updateShiken(ExamType $type, int $babAwal, int $babAkhir, ?string $label = null, bool $confirm = false): void
    {
        if (! $type->isShiken()) {
            throw ValidationException::withMessages(['exam_type' => 'Jenis ujian bukan Shiken.']);
        }

        if ($babAwal < 1 || $babAkhir > 50 || $babAwal > $babAkhir) {
            throw ValidationException::withMessages([
                'bab_akhir' => 'Rentang bab Shiken harus 1–50 dan bab awal tidak melebihi bab akhir.',
            ]);
        }

        $hasScores = $type->scores()->exists();
        $rangeChanged = (int) $type->bab_awal !== $babAwal || (int) $type->bab_akhir !== $babAkhir;

        if ($hasScores && $rangeChanged && ! $confirm) {
            throw ValidationException::withMessages([
                'confirm' => 'Shiken sudah memiliki nilai. Konfirmasi perubahan rentang bab; perubahan akan dicatat.',
            ]);
        }

        $this->validateShikenSequence($type, $babAwal, $babAkhir);

        $before = $this->examTypeSnapshot($type);
        $type->fill([
            'bab_awal' => $babAwal,
            'bab_akhir' => $babAkhir,
            'label' => $label !== null && trim($label) !== '' ? trim($label) : $type->label,
        ])->save();

        $this->logConfig($type, $hasScores && $rangeChanged ? 'ubah-rentang-bernilai' : 'ubah', $before, $this->examTypeSnapshot($type), $hasScores && $rangeChanged ? 'Dikonfirmasi Admin meskipun sudah memiliki nilai.' : null);
    }

    public function deleteShiken(ExamType $type): void
    {
        if (! $type->isShiken()) {
            throw ValidationException::withMessages(['exam_type' => 'Ujikom tidak dapat dihapus; hanya rentang babnya yang dapat diubah Admin.']);
        }

        if ($type->scores()->exists()) {
            throw ValidationException::withMessages(['exam_type' => 'Shiken sudah memiliki nilai dan tidak dapat dihapus.']);
        }

        $this->ensureIsLastShiken($type, 'dihapus');

        $before = $this->examTypeSnapshot($type);
        $typeId = $type->id;
        $classId = $type->kelas_id;
        $type->delete();

        ExamTypeChangeLog::create([
            'exam_type_id' => $typeId,
            'class_id' => $classId,
            'aksi' => 'hapus',
            'before' => $before,
            'after' => null,
            'changed_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }

    public function toggleShiken(ExamType $type, bool $active): void
    {
        if (! $type->isShiken()) {
            throw ValidationException::withMessages(['exam_type' => 'Status aktif Ujikom tidak dapat diubah.']);
        }

        if ($active === (bool) $type->aktif) {
            return;
        }

        if ($type->scores()->exists()) {
            throw ValidationException::withMessages(['exam_type' => 'Shiken sudah memiliki nilai; status aktif tidak dapat diubah.']);
        }

        $this->ensureIsLastShiken($type, $active ? 'diaktifkan' : 'dinonaktifkan');

        $before = $this->examTypeSnapshot($type);
        $type->update(['aktif' => $active]);
        $this->logConfig($type, $active ? 'aktifkan' : 'nonaktifkan', $before, $this->examTypeSnapshot($type));
    }

    /**
     * @param  array<int, string>  $parts
     */
    public function copyConfig(SchoolClass $source, SchoolClass $target, array $parts): void
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages(['source_class_id' => 'Kelas sumber dan tujuan tidak boleh sama.']);
        }

        $parts = array_values(array_intersect($parts, ['ujikom', 'shiken']));
        if ($parts === []) {
            throw ValidationException::withMessages(['parts' => 'Pilih minimal satu konfigurasi yang akan disalin.']);
        }

        DB::transaction(function () use ($source, $target, $parts): void {
            if (in_array('ujikom', $parts, true)) {
                $targetHasScores = ExamType::query()
                    ->where('kelas_id', $target->id)
                    ->where('kategori', AssessmentCategory::UJIKOM->value)
                    ->whereHas('scores')
                    ->exists();

                if ($targetHasScores) {
                    throw ValidationException::withMessages(['parts' => 'Kelas tujuan sudah memiliki nilai Ujikom; konfigurasi Ujikom tidak dapat ditimpa.']);
                }

                $this->ensureUjikomForClass($source);
                $this->ensureUjikomForClass($target);

                $sourceUjikom = ExamType::query()
                    ->where('kelas_id', $source->id)
                    ->where('kategori', AssessmentCategory::UJIKOM->value)
                    ->orderBy('slot')
                    ->get()
                    ->keyBy('slot');

                $targetUjikom = ExamType::query()
                    ->where('kelas_id', $target->id)
                    ->where('kategori', AssessmentCategory::UJIKOM->value)
                    ->orderBy('slot')
                    ->get()
                    ->keyBy('slot');

                foreach ([1, 2] as $slot) {
                    $from = $sourceUjikom->get($slot);
                    $to = $targetUjikom->get($slot);
                    if (! $from || ! $to) {
                        continue;
                    }

                    $before = $this->examTypeSnapshot($to);
                    $to->update([
                        'bab_awal' => $from->bab_awal,
                        'bab_akhir' => $from->bab_akhir,
                    ]);
                    $this->logConfig($to, 'salin-ujikom', $before, $this->examTypeSnapshot($to), 'Disalin dari kelas '.$source->nama.'.');
                }
            }

            if (in_array('shiken', $parts, true)) {
                $targetHasScores = ExamType::query()
                    ->where('kelas_id', $target->id)
                    ->where('kategori', AssessmentCategory::SHIKEN->value)
                    ->whereHas('scores')
                    ->exists();

                if ($targetHasScores) {
                    throw ValidationException::withMessages(['parts' => 'Kelas tujuan sudah memiliki nilai Shiken; konfigurasi Shiken tidak dapat ditimpa.']);
                }

                $sourceShiken = ExamType::query()
                    ->where('kelas_id', $source->id)
                    ->where('kategori', AssessmentCategory::SHIKEN->value)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get();

                ExamType::query()
                    ->where('kelas_id', $target->id)
                    ->where('kategori', AssessmentCategory::SHIKEN->value)
                    ->delete();

                foreach ($sourceShiken as $from) {
                    if ($from->bab_awal === null || $from->bab_akhir === null) {
                        continue;
                    }

                    $to = ExamType::create([
                        'kategori' => AssessmentCategory::SHIKEN->value,
                        'kelas_id' => $target->id,
                        'slot' => null,
                        'kode' => $from->kode,
                        'label' => $from->label,
                        'urutan' => $from->urutan,
                        'bab_awal' => $from->bab_awal,
                        'bab_akhir' => $from->bab_akhir,
                        'max_remedial' => 0,
                        'aktif' => $from->aktif,
                    ]);

                    $this->logConfig($to, 'salin-shiken', null, $this->examTypeSnapshot($to), 'Disalin dari kelas '.$source->nama.'.');
                }
            }
        });
    }

    private function ensureIsLastShiken(ExamType $type, string $action): void
    {
        $hasLater = ExamType::query()
            ->where('kelas_id', $type->kelas_id)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->where('id', '!=', $type->id)
            ->where('bab_awal', '>', $type->bab_awal)
            ->exists();

        if ($hasLater) {
            throw ValidationException::withMessages([
                'exam_type' => 'Shiken di tengah rangkaian tidak dapat '.$action.'. Hanya Shiken terakhir yang belum bernilai yang dapat '.$action.'.',
            ]);
        }
    }

    private function validateShikenSequence(ExamType $current, int $babAwal, int $babAkhir): void
    {
        $ranges = ExamType::query()
            ->where('kelas_id', $current->kelas_id)
            ->where('kategori', AssessmentCategory::SHIKEN->value)
            ->where('id', '!=', $current->id)
            ->get(['bab_awal', 'bab_akhir'])
            ->map(fn ($item) => [(int) $item->bab_awal, (int) $item->bab_akhir])
            ->push([$babAwal, $babAkhir])
            ->sortBy(fn ($range) => $range[0])
            ->values();

        for ($i = 1; $i < $ranges->count(); $i++) {
            $previous = $ranges[$i - 1];
            $next = $ranges[$i];

            if ($next[0] <= $previous[1]) {
                throw ValidationException::withMessages([
                    'bab_awal' => 'Rentang bab tumpang tindih dengan Shiken Bab '.$previous[0].'–'.$previous[1].'.',
                ]);
            }

            if ($previous[1] + 1 !== $next[0]) {
                throw ValidationException::withMessages([
                    'bab_awal' => 'Bab awal Shiken ini harus '.($previous[1] + 1).' agar berurutan setelah Bab '.$previous[1].'.',
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function examTypeSnapshot(ExamType $type): array
    {
        return [
            'kategori' => $type->kategori?->value,
            'kelas_id' => $type->kelas_id,
            'slot' => $type->slot,
            'kode' => $type->kode,
            'label' => $type->label,
            'urutan' => $type->urutan,
            'bab_awal' => $type->bab_awal,
            'bab_akhir' => $type->bab_akhir,
            'aktif' => (bool) $type->aktif,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function logConfig(ExamType $type, string $aksi, ?array $before, ?array $after, ?string $note = null): void
    {
        ExamTypeChangeLog::create([
            'exam_type_id' => $type->id,
            'class_id' => $type->kelas_id,
            'aksi' => $aksi,
            'before' => $before,
            'after' => $after,
            'catatan' => $note,
            'changed_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}
