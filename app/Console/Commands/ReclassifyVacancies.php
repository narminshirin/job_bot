<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\JobRelevanceFilter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:reclassify')]
#[Description('Mövcud vakansiyaları PHP/Laravel relevant/remote/seniority/priority_score sahələrinə görə yenidən təsnif edir')]
class ReclassifyVacancies extends Command
{
    public function handle(JobRelevanceFilter $filter): int
    {
        $total     = Vacancy::count();
        $relevant  = 0;
        $remote    = 0;
        $processed = 0;

        $this->info("{$total} vakansiya yenidən təsnif edilir...");

        Vacancy::query()->chunkById(200, function ($vacancies) use ($filter, &$relevant, &$remote, &$processed) {
            foreach ($vacancies as $vacancy) {
                $class = $filter->classify($vacancy->only(['title', 'description', 'location', 'salary']));

                $vacancy->forceFill($class)->save();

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
