<?php

namespace App\Services;

/**
 * CLASSIFICATION LAYER (deterministic).
 *
 * Detects job attributes using strict, deterministic rules. It performs NO
 * filtering — it only attaches verdicts that the PolicyEngine later acts on.
 *
 * The deterministic rule set lives in {@see JobRelevanceFilter} (the single
 * source of truth shared with bot:reclassify). This class is the pipeline-facing
 * wrapper: it takes a normalised job and returns the full classification array
 * persisted on the vacancy, including the scope-facing flags
 * `is_relevant`, `is_az_related` and `workplace_type`.
 */
class JobClassifier
{
    public function __construct(private JobRelevanceFilter $filter) {}

    /**
     * Classify a normalised job.
     *
     * @param  array<string, mixed>  $job
     * @return array{
     *     relevant:bool,
     *     remote:bool,
     *     workplace_type:string,
     *     remote_eligibility:string,
     *     is_available_for_azerbaijan:bool,
     *     needs_review:bool,
     *     is_az_related:bool,
     *     category:?string,
     *     seniority:string,
     *     priority_score:int
     * }
     */
    public function classify(array $job): array
    {
        $title       = (string) ($job['title'] ?? '');
        $description = (string) ($job['description'] ?? '');
        $location    = (string) ($job['location'] ?? '');
        $company     = $job['company'] ?? null;
        $salary      = (string) ($job['salary'] ?? '');
        $blob        = $title . ' ' . $description . ' ' . $location;

        return $this->filter->classify($job) + [
            'is_az_related' => $this->filter->isAzRelated($title, $description, $location, $company),
            // AZ bazarı bölməsi üçün texnologiya kateqoriyası: php | java | null.
            'category'      => $this->filter->category($title, $description),
            // Persisted enrichment.
            'english_level' => $this->filter->englishLevel($blob),
            'salary_min'    => $this->filter->salaryMin($salary),
            // Policy-only signals (not persisted — ignored by mass assignment).
            'is_gambling'               => $this->filter->isGambling($blob),
            'is_wordpress_only'         => $this->filter->isWordPressOnly($title, $description),
            'requires_ukrainian_native' => $this->filter->requiresUkrainianNative($title . ' ' . $description),
            'is_eu_only'                => $this->filter->isEuOnly($blob),
        ];
    }
}
