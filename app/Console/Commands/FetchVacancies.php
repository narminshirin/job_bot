<?php

namespace App\Console\Commands;

use App\Services\JobPolicyEngine;
use App\Services\JobScraperService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('bot:fetch {--scope= : Policy scope (az|global_remote_only|all|az_remote_blend); defaults to config} {--queue : Dispatch async queued jobs (one per source) instead of running synchronously}')]
#[Description('Vakansiyaları çəkir: Scraper → Normalizer → Classifier → PolicyEngine → Fingerprint → DB. Filtrləmə yalnız seçilmiş scope-a görə PolicyEngine-də baş verir.')]
class FetchVacancies extends Command
{
    public function handle(JobScraperService $scraper, JobPolicyEngine $policy): int
    {
        // No --scope → null → each source uses its own policy (config map).
        $scope = $this->option('scope') ?: null;

        if ($scope !== null) {
            try {
                $policy->assertValidScope($scope);
            } catch (InvalidArgumentException $e) {
                $this->error($e->getMessage());

                return Command::FAILURE;
            }
        }

        $label = $scope ?? 'per-source map';

        if ($this->option('queue')) {
            $dispatched = $scraper->dispatchAll($scope);
            $this->info("{$dispatched} mənbə növbəyə əlavə edildi (scope: {$label}). Worker: php artisan queue:work");

            return Command::SUCCESS;
        }

        $this->info("Vakansiyalar yoxlanılır (scope: {$label})...");

        $newCount = $scraper->scrapeAll($scope);

        $this->info("Tamamlandı. {$newCount} yeni vakansiya tapıldı.");

        return Command::SUCCESS;
    }
}
