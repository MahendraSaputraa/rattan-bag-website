<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Console\Command;

class PruneOldVisitsCommand extends Command
{
    protected $signature = 'visits:prune';

    protected $description = 'Hapus data riwayat kunjungan yang melebihi masa simpan (UU PDP).';

    public function handle(): int
    {
        $retentionDays = max(1, (int) Setting::getValue('visit_retention_days', 1095));
        $cutoff = now()->subDays($retentionDays);

        $deletedTotal = 0;

        do {
            $ids = Visit::query()
                ->where('started_at', '<', $cutoff)
                ->limit(500)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deletedTotal += Visit::query()->whereIn('id', $ids)->delete();
        } while (true);

        $this->info("Berhasil menghapus {$deletedTotal} riwayat kunjungan sebelum {$cutoff->toDateTimeString()}.");

        return self::SUCCESS;
    }
}
