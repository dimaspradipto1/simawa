<?php

namespace App\Console\Commands;

use App\Services\DuplicateGuardService;
use Illuminate\Console\Command;

class DeduplicateDataCommand extends Command
{
    protected $signature = 'simawa:deduplicate {--dry-run : Tampilkan jumlah data duplikat tanpa menghapus}';

    protected $description = 'Hapus data duplikat yang sudah terlanjur masuk di semua modul SIMAWA (menyimpan data paling awal).';

    public function handle(DuplicateGuardService $guard): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $results = $guard->deduplicateAll($dryRun);

        $total = array_sum($results);
        $this->info($dryRun ? '=== SIMAWA Deduplicate (DRY RUN) ===' : '=== SIMAWA Deduplicate Selesai ===');

        $rows = [];
        foreach ($results as $module => $count) {
            $rows[] = [$module, $count];
        }
        $this->table(['Modul', $dryRun ? 'Duplikat Ditemukan' : 'Duplikat Dihapus'], $rows);
        $this->info("Total: {$total} data duplikat " . ($dryRun ? 'ditemukan.' : 'berhasil dibersihkan.'));

        return self::SUCCESS;
    }
}
