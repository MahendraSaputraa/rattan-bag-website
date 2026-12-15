<?php

namespace App\Console\Commands;

use App\Models\Visit;
use Illuminate\Console\Command;

class CleanSuspectedVisitsCommand extends Command
{
    protected $signature = 'visits:clean-suspected
        {--dry-run : Tampilkan perkiraan data mencurigakan tanpa mengubah database}
        {--delete : Hapus permanen baris mencurigakan (bawaan: tandai is_bot=true dan is_verified=false)}';

    protected $description = 'Identifikasi dan bersihkan riwayat kunjungan mencurigakan (durasi 0 detik & 1 halaman).';

    public function handle(): int
    {
        $query = Visit::query()
            ->where('is_bot', false)
            ->where('duration_seconds', 0)
            ->where('page_count', '<=', 1);

        $totalSuspected = (clone $query)->count();

        if ($totalSuspected === 0) {
            $this->info('Tidak ditemukan data kunjungan mencurigakan.');

            return self::SUCCESS;
        }

        $visits = (clone $query)->orderBy('started_at')->get(['id', 'started_at', 'landing_page']);

        $byMinute = $visits->groupBy(fn (Visit $visit): string => $visit->started_at?->format('Y-m-d H:i') ?? 'unknown');
        $burstCount = $byMinute->filter(fn ($group) => $group->count() >= 3)->sum->count();

        $this->info("Ditemukan {$totalSuspected} kunjungan mencurigakan (durasi 0 detik, 1 halaman).");
        $this->line(" - Termasuk {$burstCount} kunjungan pada menit lonjakan (>= 3 akses di menit yang sama).");

        foreach ($visits->take(5) as $sample) {
            $this->line("   Contoh: #{$sample->id} | {$sample->started_at?->format('Y-m-d H:i:s')} | {$sample->landing_page}");
        }

        if ($this->option('dry-run')) {
            $this->warn('Mode --dry-run aktif: tidak ada perubahan yang disimpan ke database.');

            return self::SUCCESS;
        }

        $affected = 0;

        if ($this->option('delete')) {
            do {
                $ids = (clone $query)->limit(500)->pluck('id');
                if ($ids->isEmpty()) {
                    break;
                }
                $affected += Visit::query()->whereIn('id', $ids)->delete();
            } while (true);

            $this->info("Berhasil menghapus permanen {$affected} kunjungan mencurigakan.");
        } else {
            do {
                $ids = (clone $query)->limit(500)->pluck('id');
                if ($ids->isEmpty()) {
                    break;
                }
                $affected += Visit::query()->whereIn('id', $ids)->update([
                    'is_bot' => true,
                    'is_verified' => false,
                ]);
            } while (true);

            $this->info("Berhasil menandai {$affected} kunjungan mencurigakan sebagai tidak valid (is_bot=true, is_verified=false).");
        }

        return self::SUCCESS;
    }
}
