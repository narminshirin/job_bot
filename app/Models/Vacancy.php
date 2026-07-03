<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vacancy extends Model
{
    protected $fillable = [
        'title',
        'company',
        'description',
        'location',
        'salary',
        'url',
        'source',
        'fingerprint',
        'relevant',
        'remote',
        'workplace_type',
        'remote_eligibility',
        'is_available_for_azerbaijan',
        'is_az_related',
        'category',
        'needs_review',
        'seniority',
        'priority_score',
        'english_level',
        'salary_min',
        'posted_at',
        'sent',
        'viewed',
        'viewed_at',
        'applied',
        'applied_at',
    ];

    protected $casts = [
        'relevant' => 'boolean',
        'remote' => 'boolean',
        'is_available_for_azerbaijan' => 'boolean',
        'is_az_related' => 'boolean',
        'needs_review' => 'boolean',
        'priority_score' => 'integer',
        'salary_min' => 'integer',
        'posted_at' => 'datetime',
        'sent' => 'boolean',
        'viewed' => 'boolean',
        'viewed_at' => 'datetime',
        'applied' => 'boolean',
        'applied_at' => 'datetime',
    ];

    public function scopeUnsent($query)
    {
        return $query->where('sent', false);
    }

    /**
     * PHP/Laravel fokusuna uyğun, tam remote elanlar — prioritetə görə sıralı.
     * Dashboard və admin siyahısının standart görünüşü.
     */
    public function scopeFeatured($query)
    {
        return $query->where('relevant', true)
            ->where('remote', true)
            ->orderByDesc('priority_score')
            ->latest();
    }

    /**
     * Onsite/hybrid elanları çıxarır — yalnız remote və qeyri-müəyyən (review)
     * elanlar qalır. JobPolicyEngine-dəki remote-first qaydası ilə eyni semantika.
     */
    public function scopeRemoteFirst($query)
    {
        return $query->whereNotIn('workplace_type', ['onsite', 'hybrid']);
    }

    public function scopeSeniority($query, string $level)
    {
        return $query->where('seniority', $level);
    }

    public function scopeViewed($query)
    {
        return $query->where('viewed', true);
    }

    /**
     * Azərbaycandan remote işləməyə uyğun elanlar (valid).
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available_for_azerbaijan', true);
    }

    /**
     * Coğrafi məhdudiyyəti qeyri-müəyyən olan, əl ilə baxılmalı elanlar.
     */
    public function scopeNeedsReview($query)
    {
        return $query->where('needs_review', true);
    }

    /**
     * Azərbaycanla bağlı elanlar (location/şirkət AZ).
     */
    public function scopeAzRelated($query)
    {
        return $query->where('is_az_related', true);
    }

    /**
     * AZ bazarı bölməsi: Azərbaycanla bağlı PHP/Java elanları.
     * (is_az_related, category) indeksindən istifadə edir. Yerli bazar olduğu üçün
     * onsite/hybrid çıxarılmır — JobPolicyEngine::SCOPE_AZ_MARKET ilə eyni semantika.
     */
    public function scopeAzMarket($query)
    {
        return $query->where('is_az_related', true)
            ->whereIn('category', ['php', 'java']);
    }

    public function scopeApplied($query)
    {
        return $query->where('applied', true);
    }

    /**
     * Mark the vacancy as viewed (idempotent).
     */
    public function markViewed(): void
    {
        if (! $this->viewed) {
            $this->forceFill([
                'viewed' => true,
                'viewed_at' => now(),
            ])->save();
        }
    }
}
