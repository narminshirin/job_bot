<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * POLICY ENGINE — the ONE and ONLY place filtering is allowed.
 *
 * Given a normalised job and its classification, decide whether it is kept for
 * a given scope. Scrapers, the normalizer and the classifier never reject rows;
 * every keep/drop decision is made here so the rules are centralised, explicit
 * and testable.
 */
class JobPolicyEngine
{
    /** AZ-related remote jobs (onsite/hybrid are excluded product-wide). */
    public const SCOPE_AZ = 'az';

    /**
     * AZ LOCAL MARKET section: AZ-related PHP **or** Java jobs. Unlike every
     * remote scope this keeps onsite/hybrid (the local market is mostly onsite)
     * and accepts Java as well as PHP. Enrichment-only — it does not touch the
     * global remote PHP/Laravel flow. Backed by the (is_az_related, category) idx.
     */
    public const SCOPE_AZ_MARKET = 'az_market';

    /** Remote jobs only — onsite and hybrid are rejected. */
    public const SCOPE_GLOBAL_REMOTE_ONLY = 'global_remote_only';

    /** No filtering at all — everything scraped is kept. */
    public const SCOPE_ALL = 'all';

    /**
     * Default blend: AZ-eligible remote jobs plus remote jobs that need manual
     * review. Onsite/hybrid are excluded by the remote-first gate in allows().
     */
    public const SCOPE_AZ_REMOTE_BLEND = 'az_remote_blend';

    /**
     * Rich Djinni rule set for an AZ-based PHP/Laravel developer:
     * 100% remote + Worldwide/AZ-eligible + recent (≤30d) + salary ≥$1500 (if
     * disclosed); rejects gambling, WordPress-only, native-Ukrainian and EU-only.
     */
    public const SCOPE_DJINNI_RICH = 'djinni_rich';

    /**
     * Maximum age (days) for a posting to be kept. 1 = today or yesterday
     * (compared by calendar day). Postings with an unknown date are kept.
     */
    public const MAX_AGE_DAYS = 1;

    /** Minimum disclosed monthly salary (USD). */
    public const MIN_SALARY = 1500;

    public const SCOPES = [
        self::SCOPE_AZ,
        self::SCOPE_AZ_MARKET,
        self::SCOPE_GLOBAL_REMOTE_ONLY,
        self::SCOPE_ALL,
        self::SCOPE_AZ_REMOTE_BLEND,
        self::SCOPE_DJINNI_RICH,
    ];

    /**
     * Decide whether a job passes the given scope.
     *
     * @param  array<string, mixed>  $job          normalised job
     * @param  array<string, mixed>  $class        classification (see JobClassifier)
     */
    public function allows(array $job, array $class, string $scope): bool
    {
        $this->assertValidScope($scope);

        // ALL scope: no filtering whatsoever.
        if ($scope === self::SCOPE_ALL) {
            return true;
        }

        // AZ LOCAL MARKET: AZ-related PHP/Java jobs. Bypasses the PHP-relevant and
        // remote-first gates below — the local market is mostly onsite and Java is
        // not "relevant" in the PHP sense, yet both belong in this section.
        if ($scope === self::SCOPE_AZ_MARKET) {
            return ($class['is_az_related'] ?? false)
                && in_array($class['category'] ?? null, ['php', 'java'], true);
        }

        // Every other scope requires PHP/Laravel relevance.
        if (! ($class['relevant'] ?? false)) {
            return false;
        }

        $workplace = (string) ($class['workplace_type'] ?? 'unknown');

        // Remote-first product rule: hybrid and on-site jobs are excluded in every
        // scope except SCOPE_ALL (handled above). Only 'remote' and 'unknown'
        // (geography/mode ambiguous → needs review) survive this gate.
        if ($workplace === 'onsite' || $workplace === 'hybrid') {
            return false;
        }

        return match ($scope) {
            self::SCOPE_AZ                 => (bool) ($class['is_az_related'] ?? false),
            self::SCOPE_GLOBAL_REMOTE_ONLY => $workplace === 'remote' && $this->isRecent($job),
            self::SCOPE_AZ_REMOTE_BLEND    => $this->allowsAzRemoteBlend($class),
            self::SCOPE_DJINNI_RICH        => $this->allowsDjinniRich($job, $class, $workplace),
            default                        => false, // unreachable (validated above)
        };
    }

    /**
     * Rich Djinni rules (see SCOPE_DJINNI_RICH). `relevant` is already enforced
     * by the caller; here we apply the remote / geography / domain / language /
     * salary / recency rules an AZ-based PHP/Laravel developer wants.
     */
    private function allowsDjinniRich(array $job, array $class, string $workplace): bool
    {
        // 100% remote only.
        if ($workplace !== 'remote') {
            return false;
        }

        // Domain / framework / language exclusions.
        if (($class['is_gambling'] ?? false)
            || ($class['is_wordpress_only'] ?? false)
            || ($class['requires_ukrainian_native'] ?? false)
            || ($class['is_eu_only'] ?? false)) {
            return false;
        }

        // Worldwide or explicitly AZ-eligible (drops Europe-only / Ukraine-only / single-country).
        if (! ($class['is_available_for_azerbaijan'] ?? false)) {
            return false;
        }

        // Salary, only if disclosed.
        $salaryMin = $class['salary_min'] ?? null;
        if ($salaryMin !== null && $salaryMin < self::MIN_SALARY) {
            return false;
        }

        // Recency: today or yesterday only (when the posting date is known).
        if (! $this->isRecent($job)) {
            return false;
        }

        return true;
    }

    /**
     * Recency gate: keep a posting only if it is at most MAX_AGE_DAYS old.
     *
     * Dates are compared by CALENDAR DAY (start-of-day on both sides) so Carbon
     * 3's fractional diffInDays does not reject a job posted late yesterday
     * (~1.6 days ago in wall-clock terms but 1 calendar day). A posting with an
     * unknown or unparseable date is kept — sources without reliable dates
     * (e.g. AZ boards) must not be silently emptied by this gate.
     *
     * @param  array<string, mixed>  $job  normalised job (expects 'posted_at')
     */
    private function isRecent(array $job): bool
    {
        $postedAt = $job['posted_at'] ?? null;
        if ($postedAt === null || $postedAt === '') {
            return true;
        }

        try {
            $ageDays = Carbon::parse($postedAt)->startOfDay()
                ->diffInDays(Carbon::now()->startOfDay(), true);
        } catch (\Throwable $e) {
            return true; // unparseable → treat as unknown → keep
        }

        return $ageDays <= self::MAX_AGE_DAYS;
    }

    /**
     * Blend: keep AZ-eligible remote jobs plus jobs whose geography is ambiguous
     * (needs_review). Onsite/hybrid are already dropped by the remote-first gate
     * in allows(), so only 'remote'/'unknown' workplace types reach here.
     */
    private function allowsAzRemoteBlend(array $class): bool
    {
        $availableForAz = (bool) ($class['is_available_for_azerbaijan'] ?? false);
        $needsReview    = (bool) ($class['needs_review'] ?? false);

        // Drop jobs that are neither AZ-eligible nor ambiguous.
        if (! $availableForAz && ! $needsReview) {
            return false;
        }

        return true;
    }

    public function assertValidScope(string $scope): void
    {
        if (! in_array($scope, self::SCOPES, true)) {
            throw new InvalidArgumentException(
                "Unknown scope [{$scope}]. Valid scopes: " . implode(', ', self::SCOPES)
            );
        }
    }
}
