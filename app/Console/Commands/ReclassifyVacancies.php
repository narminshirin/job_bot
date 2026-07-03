<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\JobClassifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:reclassify')]
#[Description('Mövcud vakansiyaları relevant/remote/workplace_type/is_az_related/seniority/priority_score sahələrinə görə yenidən təsnif edir')]
class ReclassifyVacancies extends Command
{
    public function handle(JobClassifier $classifier): int
    {
        $total     = Vacancy::count();
        $relevant  = 0;
        $remote    = 0;
        $processed = 0;

        $this->info("{$total} vakansiya yenidən təsnif edilir...");

        Vacancy::query()->chunkById(200, function ($vacancies) use ($classifier, &$relevant, &$remote, &$processed) {
            foreach ($vacancies as $vacancy) {
                $class = $classifier->classify($vacancy->only(['title', 'company', 'description', 'location', 'salary']));

                // fill() (forceFill DEYİL) $fillable-a hörmət edir — beləcə classify()-ın
                // qaytardığı policy-only siqnalları (is_gambling, is_eu_only və s. — sütun
                // deyil) süzülür; firstOrCreate-dəki kütləvi mənimsətmə ilə eyni davranış.
                $vacancy->fill($class)->save();

                $relevant += $class['relevant'] ? 1 : 0;
                $remote   += $class['remote'] ? 1 : 0;
                $processed++;
            }

            $this->output->write('.');
        });

        $this->newLine();
        $this->info("Tamamlandı. {$processed} təsnif edildi — {$relevant} relevant, {$remote} remote.");

        return Command::SUCCESS;
    }
}
