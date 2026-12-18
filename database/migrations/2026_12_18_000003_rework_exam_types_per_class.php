<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exam_types', 'slot')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->unsignedTinyInteger('slot')->nullable()->after('kelas_id');
            });
        }

        // The legacy unique index is global (kategori, kode), so it blocks the
        // same generated Ujikom code from existing in more than one class.
        if (Schema::hasIndex('exam_types', 'exam_types_kategori_kode_unique')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->dropUnique('exam_types_kategori_kode_unique');
            });
        }

        $now = now();

        $allTypes = DB::table('exam_types')->orderBy('urutan')->orderBy('id')->get();
        $globalUjikom = $allTypes->where('kategori', 'ujikom')->whereNull('kelas_id')->values();

        // Map global Ujikom types to slots 1 and 2.
        $globalSlotByTypeId = [];
        foreach ($globalUjikom->take(2) as $index => $type) {
            $globalSlotByTypeId[$type->id] = $index + 1;
        }

        $classUjikom = [];
        $extraTypeIds = [];

        foreach (DB::table('classes')->orderBy('id')->pluck('id') as $classId) {
            $existing = DB::table('exam_types')
                ->where('kelas_id', $classId)
                ->where('kategori', 'ujikom')
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->values();

            foreach ($existing->take(2) as $index => $type) {
                $slot = $index + 1;
                DB::table('exam_types')->where('id', $type->id)->update(['slot' => $slot]);
                $classUjikom[$classId][$slot] = $type->id;
            }

            foreach ($existing->slice(2) as $extra) {
                $extraTypeIds[] = $extra->id;
            }

            for ($slot = 1; $slot <= 2; $slot++) {
                if (isset($classUjikom[$classId][$slot])) {
                    continue;
                }

                $source = $globalUjikom->get($slot - 1);
                $kode = 'ujikom-'.$slot;
                $suffix = 1;
                while (DB::table('exam_types')
                    ->where('kelas_id', $classId)
                    ->where('kategori', 'ujikom')
                    ->where('kode', $kode)
                    ->exists()) {
                    $kode = 'ujikom-'.$slot.'-'.(++$suffix);
                }

                $typeId = DB::table('exam_types')->insertGetId([
                    'kategori' => 'ujikom',
                    'kelas_id' => $classId,
                    'slot' => $slot,
                    'kode' => $kode,
                    'label' => 'Ujikom '.$slot,
                    'urutan' => $slot,
                    'bab_awal' => $source?->bab_awal,
                    'bab_akhir' => $source?->bab_akhir,
                    'max_remedial' => 2,
                    'aktif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $classUjikom[$classId][$slot] = $typeId;
            }
        }

        $typeMeta = DB::table('exam_types')
            ->select('exam_types.id', 'exam_types.kategori', 'exam_types.kelas_id', 'exam_types.kode')
            ->get()
            ->keyBy('id');

        $validClassUjikomIds = [];
        foreach ($classUjikom as $slots) {
            foreach ($slots as $typeId) {
                $validClassUjikomIds[$typeId] = true;
            }
        }

        $scores = DB::table('exam_scores')
            ->join('assessment_periods', 'assessment_periods.id', '=', 'exam_scores.period_id')
            ->leftJoin('students', 'students.id', '=', 'exam_scores.student_id')
            ->select([
                'exam_scores.*',
                'assessment_periods.label as period_label',
                'students.nis as student_nis',
                'students.kelas_id as student_kelas_id',
            ])
            ->get();

        foreach ($scores as $score) {
            $type = $typeMeta->get($score->exam_type_id);
            $newTypeId = null;

            if ($type) {
                if ($type->kategori === 'ujikom') {
                    if ($type->kelas_id !== null) {
                        if (isset($validClassUjikomIds[$type->id])) {
                            $newTypeId = $type->id;
                        }
                    } elseif (isset($globalSlotByTypeId[$type->id]) && $score->student_kelas_id) {
                        $slot = $globalSlotByTypeId[$type->id];
                        $newTypeId = $classUjikom[$score->student_kelas_id][$slot] ?? null;
                    }
                } elseif ($type->kategori === 'shiken') {
                    if ($type->kelas_id !== null) {
                        $newTypeId = $type->id;
                    }
                }
            }

            if ($newTypeId !== null && (int) $newTypeId !== (int) $score->exam_type_id) {
                DB::table('exam_scores')->where('id', $score->id)->update(['exam_type_id' => $newTypeId]);
            } elseif ($newTypeId === null) {
                DB::table('archived_exam_scores')->insert([
                    'original_id' => $score->id,
                    'student_id' => $score->student_id,
                    'nis' => $score->student_nis,
                    'exam_type_id' => $score->exam_type_id,
                    'kategori' => $type?->kategori,
                    'kode_ujian' => $type?->kode,
                    'period_id' => $score->period_id,
                    'period_label' => $score->period_label,
                    'percobaan' => $score->percobaan,
                    'nilai' => $score->nilai,
                    'diinput_oleh' => $score->diinput_oleh,
                    'original_created_at' => $score->created_at,
                    'original_updated_at' => $score->updated_at,
                    'alasan' => 'Ujian global/tidak memiliki kelas yang sesuai saat migrasi.',
                    'archived_at' => $now,
                ]);

                DB::table('exam_scores')->where('id', $score->id)->delete();
            }
        }

        // Archive scores belonging to exam types that will be removed.
        $blockingTypeIds = DB::table('exam_types')->whereNull('kelas_id')->pluck('id')
            ->merge($extraTypeIds)
            ->unique()
            ->values();

        if ($blockingTypeIds->isNotEmpty()) {
            $left = DB::table('exam_scores')
                ->join('assessment_periods', 'assessment_periods.id', '=', 'exam_scores.period_id')
                ->leftJoin('students', 'students.id', '=', 'exam_scores.student_id')
                ->leftJoin('exam_types', 'exam_types.id', '=', 'exam_scores.exam_type_id')
                ->whereIn('exam_scores.exam_type_id', $blockingTypeIds)
                ->select([
                    'exam_scores.*',
                    'assessment_periods.label as period_label',
                    'students.nis as student_nis',
                    'exam_types.kategori as type_kategori',
                    'exam_types.kode as type_kode',
                ])
                ->get();

            foreach ($left as $score) {
                DB::table('archived_exam_scores')->insert([
                    'original_id' => $score->id,
                    'student_id' => $score->student_id,
                    'nis' => $score->student_nis,
                    'exam_type_id' => $score->exam_type_id,
                    'kategori' => $score->type_kategori,
                    'kode_ujian' => $score->type_kode,
                    'period_id' => $score->period_id,
                    'period_label' => $score->period_label,
                    'percobaan' => $score->percobaan,
                    'nilai' => $score->nilai,
                    'diinput_oleh' => $score->diinput_oleh,
                    'original_created_at' => $score->created_at,
                    'original_updated_at' => $score->updated_at,
                    'alasan' => 'Konfigurasi ujian lama diarsipkan saat migrasi per kelas.',
                    'archived_at' => $now,
                ]);
            }

            DB::table('exam_scores')->whereIn('exam_type_id', $blockingTypeIds)->delete();
            DB::table('exam_types')->whereIn('id', $blockingTypeIds)->delete();
        }

        // Ensure no global types remain.
        $remainingGlobal = DB::table('exam_types')->whereNull('kelas_id')->pluck('id');
        if ($remainingGlobal->isNotEmpty()) {
            DB::table('exam_types')->whereIn('id', $remainingGlobal)->delete();
        }

        // Normalise remaining exam types.
        foreach (DB::table('classes')->pluck('id') as $classId) {
            $shiken = DB::table('exam_types')
                ->where('kelas_id', $classId)
                ->where('kategori', 'shiken')
                ->orderByRaw('bab_awal IS NULL')
                ->orderBy('bab_awal')
                ->orderBy('bab_akhir')
                ->orderBy('id')
                ->get();

            foreach ($shiken->values() as $index => $type) {
                DB::table('exam_types')->where('id', $type->id)->update([
                    'urutan' => $index + 1,
                    'max_remedial' => 0,
                ]);
            }

            DB::table('exam_types')
                ->where('kelas_id', $classId)
                ->where('kategori', 'ujikom')
                ->update(['max_remedial' => 2]);
        }

        if (Schema::hasForeignKey('exam_types', 'exam_types_kelas_id_foreign')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->dropForeign(['kelas_id']);
            });
        }

        Schema::table('exam_types', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable(false)->change();
        });

        $hasForeign = Schema::hasForeignKey('exam_types', 'exam_types_kelas_id_foreign');
        $hasKodeUnique = Schema::hasIndex('exam_types', 'exam_types_class_kategori_kode_unique');
        $hasSlotUnique = Schema::hasIndex('exam_types', 'exam_types_class_kategori_slot_unique');

        Schema::table('exam_types', function (Blueprint $table) use ($hasForeign, $hasKodeUnique, $hasSlotUnique) {
            if (! $hasForeign) {
                $table->foreign('kelas_id')->references('id')->on('classes')->restrictOnDelete();
            }

            if (! $hasKodeUnique) {
                $table->unique(['kelas_id', 'kategori', 'kode'], 'exam_types_class_kategori_kode_unique');
            }

            if (! $hasSlotUnique) {
                $table->unique(['kelas_id', 'kategori', 'slot'], 'exam_types_class_kategori_slot_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_types', function (Blueprint $table) {
            if (Schema::hasIndex('exam_types', 'exam_types_class_kategori_kode_unique')) {
                $table->dropUnique('exam_types_class_kategori_kode_unique');
            }

            if (Schema::hasIndex('exam_types', 'exam_types_class_kategori_slot_unique')) {
                $table->dropUnique('exam_types_class_kategori_slot_unique');
            }
        });

        if (Schema::hasForeignKey('exam_types', 'exam_types_kelas_id_foreign')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->dropForeign(['kelas_id']);
            });
        }

        if (Schema::hasColumn('exam_types', 'slot')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->dropColumn('slot');
            });
        }

        Schema::table('exam_types', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable()->change();
        });

        if (! Schema::hasForeignKey('exam_types', 'exam_types_kelas_id_foreign')) {
            Schema::table('exam_types', function (Blueprint $table) {
                $table->foreign('kelas_id')->references('id')->on('classes')->cascadeOnDelete();
            });
        }

        if (! Schema::hasIndex('exam_types', 'exam_types_kategori_kode_unique')) {
            $hasDuplicates = DB::table('exam_types')
                ->select('kategori', 'kode')
                ->groupBy('kategori', 'kode')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if (! $hasDuplicates) {
                Schema::table('exam_types', function (Blueprint $table) {
                    $table->unique(['kategori', 'kode']);
                });
            }
        }
    }
};
