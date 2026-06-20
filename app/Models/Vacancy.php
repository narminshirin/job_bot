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
        'relevant',
        'remote',
        'workplace_type',
        'remote_eligibility',
        'is_available_for_azerbaijan',
        'needs_review',
        'seniority',
        'priority_score',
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
        'needs_review' => 'boolean',
        'priority_score' => 'integer',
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
