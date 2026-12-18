<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $triggers = [
        'exam_types_before_insert',
        'exam_types_before_update',
        'exam_scores_before_insert',
        'exam_scores_before_update',
        'exam_scores_before_delete',
        'chapter_scores_before_insert',
        'chapter_scores_before_update',
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->createMysqlTriggers();
        } elseif (DB::getDriverName() === 'sqlite') {
            $this->createSqliteTriggers();
        }
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'sqlite'], true)) {
            return;
        }

        foreach ($this->triggers as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }

    private function createMysqlTriggers(): void
    {
        $examTypeBody = function (string $self): string {
            $exclude = $self === 'update' ? ' AND id <> NEW.id' : '';

            return <<<SQL
BEGIN
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_prev INT DEFAULT NULL;
    DECLARE v_next INT DEFAULT NULL;

    IF NEW.kategori = 'shiken' THEN
        IF NEW.kelas_id IS NULL OR NEW.bab_awal IS NULL OR NEW.bab_akhir IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shiken wajib memiliki kelas dan rentang bab.';
        END IF;
        IF NEW.bab_awal < 1 OR NEW.bab_akhir > 50 OR NEW.bab_awal > NEW.bab_akhir THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rentang bab Shiken harus 1-50 dan bab awal tidak melebihi bab akhir.';
        END IF;
        IF NEW.max_remedial <> 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shiken tidak memiliki remedial.';
        END IF;
        SELECT COUNT(*) INTO v_count FROM exam_types
            WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id{$exclude}
              AND NOT (bab_akhir < NEW.bab_awal OR bab_awal > NEW.bab_akhir);
        IF v_count > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rentang bab Shiken tumpang tindih dengan Shiken lain.';
        END IF;
        SELECT MAX(bab_akhir) INTO v_prev FROM exam_types
            WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id{$exclude} AND bab_awal < NEW.bab_awal;
        IF v_prev IS NOT NULL AND v_prev + 1 <> NEW.bab_awal THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shiken harus berurutan dan berkelanjutan dari bab akhir Shiken sebelumnya.';
        END IF;
        SELECT MIN(bab_awal) INTO v_next FROM exam_types
            WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id{$exclude} AND bab_awal > NEW.bab_awal;
        IF v_next IS NOT NULL AND NEW.bab_akhir + 1 <> v_next THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rentang bab Shiken tidak boleh melompati Shiken berikutnya.';
        END IF;
    ELSEIF NEW.kategori = 'ujikom' THEN
        IF NEW.kelas_id IS NULL OR NEW.slot IS NULL OR NEW.slot NOT IN (1, 2) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ujikom harus dimiliki satu kelas dengan slot 1 atau 2.';
        END IF;
        IF NEW.max_remedial <> 2 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ujikom memiliki tepat dua remedial.';
        END IF;
        IF NEW.bab_awal IS NOT NULL OR NEW.bab_akhir IS NOT NULL THEN
            IF NEW.bab_awal IS NULL OR NEW.bab_akhir IS NULL OR NEW.bab_awal < 1 OR NEW.bab_akhir > 50 OR NEW.bab_awal > NEW.bab_akhir THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rentang bab Ujikom harus 1-50 dan bab awal tidak melebihi bab akhir.';
            END IF;
        END IF;
    END IF;
END
SQL;
        };

        DB::unprepared("CREATE TRIGGER exam_types_before_insert BEFORE INSERT ON exam_types FOR EACH ROW {$examTypeBody('insert')}");
        DB::unprepared("CREATE TRIGGER exam_types_before_update BEFORE UPDATE ON exam_types FOR EACH ROW {$examTypeBody('update')}");

        $scoreBody = <<<'SQL'
BEGIN
    DECLARE v_kategori VARCHAR(20) DEFAULT NULL;
    DECLARE v_type_class BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_student_class BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_student_status VARCHAR(30) DEFAULT NULL;
    DECLARE v_prev INT DEFAULT 0;

    IF NEW.percobaan < 0 OR NEW.percobaan > 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Percobaan nilai harus 0-2.';
    END IF;

    SELECT kategori, kelas_id INTO v_kategori, v_type_class FROM exam_types WHERE id = NEW.exam_type_id;
    SELECT kelas_id, status INTO v_student_class, v_student_status FROM students WHERE id = NEW.student_id;

    IF v_student_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Siswa tidak ditemukan.';
    END IF;

    IF v_student_status <> 'Aktif' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Siswa nonaktif tidak dapat menerima nilai baru.';
    END IF;

    IF v_type_class IS NULL OR v_student_class IS NULL OR v_type_class <> v_student_class THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ujian ini milik kelas lain; nilai tidak dapat disimpan untuk siswa ini.';
    END IF;

    IF v_kategori = 'shiken' AND NEW.percobaan <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shiken hanya memiliki percobaan awal.';
    END IF;

    IF NEW.percobaan > 0 THEN
        SELECT COUNT(*) INTO v_prev FROM exam_scores
            WHERE student_id = NEW.student_id
              AND exam_type_id = NEW.exam_type_id
              AND percobaan = NEW.percobaan - 1
              AND nilai IS NOT NULL
              AND id <> COALESCE(NEW.id, 0);
        IF v_prev = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Remedial harus berurutan; isi percobaan sebelumnya terlebih dahulu.';
        END IF;
    END IF;
END
SQL;

        DB::unprepared("CREATE TRIGGER exam_scores_before_insert BEFORE INSERT ON exam_scores FOR EACH ROW {$scoreBody}");
        DB::unprepared("CREATE TRIGGER exam_scores_before_update BEFORE UPDATE ON exam_scores FOR EACH ROW {$scoreBody}");

        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_scores_before_delete BEFORE DELETE ON exam_scores FOR EACH ROW
BEGIN
    DECLARE v_later INT DEFAULT 0;

    SELECT COUNT(*) INTO v_later FROM exam_scores
        WHERE student_id = OLD.student_id
          AND exam_type_id = OLD.exam_type_id
          AND percobaan > OLD.percobaan;
    IF v_later > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kosongkan remedial berurutan dari percobaan terakhir.';
    END IF;
END
SQL);

        $chapterBody = <<<'SQL'
BEGIN
    DECLARE v_student_status VARCHAR(30) DEFAULT NULL;

    SELECT status INTO v_student_status FROM students WHERE id = NEW.student_id;

    IF v_student_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Siswa tidak ditemukan.';
    END IF;

    IF v_student_status <> 'Aktif' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Siswa nonaktif tidak dapat menerima nilai baru.';
    END IF;

    IF NEW.bab < 1 OR NEW.bab > 50 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bab harus 1-50.';
    END IF;
END
SQL;

        DB::unprepared("CREATE TRIGGER chapter_scores_before_insert BEFORE INSERT ON chapter_scores FOR EACH ROW {$chapterBody}");
        DB::unprepared("CREATE TRIGGER chapter_scores_before_update BEFORE UPDATE ON chapter_scores FOR EACH ROW {$chapterBody}");
    }

    private function createSqliteTriggers(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_types_before_insert BEFORE INSERT ON exam_types
WHEN NEW.kategori = 'shiken' AND (
    NEW.kelas_id IS NULL OR NEW.bab_awal IS NULL OR NEW.bab_akhir IS NULL
    OR NEW.bab_awal < 1 OR NEW.bab_akhir > 50 OR NEW.bab_awal > NEW.bab_akhir
    OR NEW.max_remedial <> 0
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id
          AND NOT (bab_akhir < NEW.bab_awal OR bab_awal > NEW.bab_akhir)
    )
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id AND bab_awal < NEW.bab_awal
          AND bab_akhir + 1 <> NEW.bab_awal
    )
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id AND bab_awal > NEW.bab_awal
          AND NEW.bab_akhir + 1 <> bab_awal
    )
)
BEGIN
    SELECT RAISE(ABORT, 'Konfigurasi Shiken tidak valid atau tidak berurutan.');
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_types_before_update BEFORE UPDATE ON exam_types
WHEN NEW.kategori = 'shiken' AND (
    NEW.kelas_id IS NULL OR NEW.bab_awal IS NULL OR NEW.bab_akhir IS NULL
    OR NEW.bab_awal < 1 OR NEW.bab_akhir > 50 OR NEW.bab_awal > NEW.bab_akhir
    OR NEW.max_remedial <> 0
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id AND id <> NEW.id
          AND NOT (bab_akhir < NEW.bab_awal OR bab_awal > NEW.bab_akhir)
    )
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id AND id <> NEW.id AND bab_awal < NEW.bab_awal
          AND bab_akhir + 1 <> NEW.bab_awal
    )
    OR EXISTS (
        SELECT 1 FROM exam_types
        WHERE kategori = 'shiken' AND kelas_id = NEW.kelas_id AND id <> NEW.id AND bab_awal > NEW.bab_awal
          AND NEW.bab_akhir + 1 <> bab_awal
    )
)
BEGIN
    SELECT RAISE(ABORT, 'Konfigurasi Shiken tidak valid atau tidak berurutan.');
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_types_before_insert_ujikom BEFORE INSERT ON exam_types
WHEN NEW.kategori = 'ujikom' AND (
    NEW.kelas_id IS NULL OR NEW.slot IS NULL OR NEW.slot NOT IN (1, 2) OR NEW.max_remedial <> 2
)
BEGIN
    SELECT RAISE(ABORT, 'Ujikom harus dimiliki satu kelas dengan slot 1 atau 2 dan dua remedial.');
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_types_before_update_ujikom BEFORE UPDATE ON exam_types
WHEN NEW.kategori = 'ujikom' AND (
    NEW.kelas_id IS NULL OR NEW.slot IS NULL OR NEW.slot NOT IN (1, 2) OR NEW.max_remedial <> 2
)
BEGIN
    SELECT RAISE(ABORT, 'Ujikom harus dimiliki satu kelas dengan slot 1 atau 2 dan dua remedial.');
END;
SQL);

        $sqliteScoreInsert = <<<'SQL'
CREATE TRIGGER %NAME% BEFORE %EVENT% ON exam_scores
WHEN (
    (SELECT status FROM students WHERE id = NEW.student_id) IS NULL
    OR (SELECT status FROM students WHERE id = NEW.student_id) <> 'Aktif'
    OR NEW.percobaan < 0 OR NEW.percobaan > 2
    OR (SELECT kelas_id FROM exam_types WHERE id = NEW.exam_type_id) IS NULL
    OR (SELECT kelas_id FROM students WHERE id = NEW.student_id) IS NULL
    OR (SELECT kelas_id FROM exam_types WHERE id = NEW.exam_type_id)
       <> (SELECT kelas_id FROM students WHERE id = NEW.student_id)
    OR ((SELECT kategori FROM exam_types WHERE id = NEW.exam_type_id) = 'shiken' AND NEW.percobaan <> 0)
    OR (NEW.percobaan > 0 AND NOT EXISTS (
        SELECT 1 FROM exam_scores
        WHERE student_id = NEW.student_id AND exam_type_id = NEW.exam_type_id
          AND percobaan = NEW.percobaan - 1 AND nilai IS NOT NULL AND id <> %NEWID%
    ))
)
BEGIN
    SELECT RAISE(ABORT, 'Nilai ujian melanggar aturan kelas, status siswa, atau urutan remedial.');
END;
SQL;

        DB::unprepared(str_replace(
            ['%NAME%', '%EVENT%', '%NEWID%'],
            ['exam_scores_before_insert', 'INSERT', '-1'],
            $sqliteScoreInsert
        ));
        DB::unprepared(str_replace(
            ['%NAME%', '%EVENT%', '%NEWID%'],
            ['exam_scores_before_update', 'UPDATE', 'COALESCE(NEW.id, -1)'],
            $sqliteScoreInsert
        ));

        DB::unprepared(<<<'SQL'
CREATE TRIGGER exam_scores_before_delete BEFORE DELETE ON exam_scores
WHEN EXISTS (
    SELECT 1 FROM exam_scores
    WHERE student_id = OLD.student_id AND exam_type_id = OLD.exam_type_id
      AND percobaan > OLD.percobaan
)
BEGIN
    SELECT RAISE(ABORT, 'Kosongkan remedial berurutan dari percobaan terakhir.');
END;
SQL);

        $sqliteChapter = <<<'SQL'
CREATE TRIGGER %NAME% BEFORE %EVENT% ON chapter_scores
WHEN (
    (SELECT status FROM students WHERE id = NEW.student_id) IS NULL
    OR (SELECT status FROM students WHERE id = NEW.student_id) <> 'Aktif'
    OR NEW.bab < 1 OR NEW.bab > 50
)
BEGIN
    SELECT RAISE(ABORT, 'Nilai bab melanggar status siswa atau rentang bab.');
END;
SQL;

        DB::unprepared(str_replace(
            ['%NAME%', '%EVENT%'],
            ['chapter_scores_before_insert', 'INSERT'],
            $sqliteChapter
        ));
        DB::unprepared(str_replace(
            ['%NAME%', '%EVENT%'],
            ['chapter_scores_before_update', 'UPDATE'],
            $sqliteChapter
        ));
    }
};
