<?php

namespace App;

use App\Models\LegacyMigration;
use App\Services\Academic\LegacyMigrationSettingsService;
use App\Services\Academic\StudentImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LegacyMigrationService
{
    public function __construct(private LegacyMigrationSettingsService $settings) {}

    public function migrate(UploadedFile $file, string $sourceHash, StudentImportService $importer): LegacyMigration
    {
        if (! $this->settings->allowsReimport() && LegacyMigration::query()->where('migration_key', 'sispensi-v1')->exists()) {
            throw new RuntimeException('Migrasi Sispensi sudah pernah dijalankan. Aktifkan "Izinkan impor ulang" di Pengaturan untuk mengimpor lagi.');
        }

        $payload = json_decode($file->get(), true);
        $students = $payload['activeStudents'] ?? $payload['students'] ?? null;

        if (! is_array($students)) {
            throw new RuntimeException('Backup Sispensi tidak memiliki data siswa yang dikenali.');
        }

        $rows = $importer->readBackup($file->getRealPath())['rows'];
        $stats = $importer->apply($rows, 'update', Auth::id());

        return DB::transaction(fn (): LegacyMigration => LegacyMigration::create([
            'migration_key' => 'sispensi-v1',
            'user_id' => Auth::id(),
            'source_hash' => $sourceHash,
            'student_count' => count($rows),
            'created_count' => $stats['dibuat'],
            'updated_count' => $stats['diperbarui'],
            'completed_at' => now(),
        ]));
    }
}
