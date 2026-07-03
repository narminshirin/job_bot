<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use Illuminate\Http\Request;

class VacancyAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Vacancy::query();

        // Görünüş scope-ları:
        //   featured  → yalnız PHP/Laravel fokuslu remote elanlar (standart)
        //   az_market → AZ bazarı bölməsi: Azərbaycanla bağlı PHP/Java elanları
        //   all       → bütün scraped elanlar (AZ on-site, irrelevant və s.)
        $scope = match ($request->get('scope')) {
            'all'       => 'all',
            'az_market' => 'az_market',
            default     => 'featured',
        };

        if ($scope === 'featured') {
            $query->where('relevant', true)->where('remote', true);
        } elseif ($scope === 'az_market') {
            $query->azMarket();

            // Bölmə daxilində texnologiya alt-filtri (PHP / Java).
            if (in_array($request->get('category'), ['php', 'java'], true)) {
                $query->where('category', $request->get('category'));
            }

            // List "baxılacaq işlər" növbəsidir → default olaraq baxılmamışlar.
            // 'viewed' açarı ümumiyyətlə yoxdursa default tətbiq olunur; "Baxış"
            // dropdown (yes/no) və ya "Ümumi" kartı (viewed= boş) bunu üstələyir.
            if (! $request->has('viewed')) {
                $query->where('viewed', false);
            }
        }

        // AZ bazarı bölməsi üçün Dashboard üslubunda stat kartları (baxılmamış + ümumi).
        $azStats = $scope === 'az_market' ? [
            'unviewed' => Vacancy::azMarket()->where('viewed', false)->count(),
            'total'    => Vacancy::azMarket()->count(),
        ] : null;

        if ($request->filled('seniority')) {
            $query->where('seniority', $request->seniority);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('sent')) {
            $query->where('sent', $request->sent === 'yes');
        }

        if ($request->filled('viewed')) {
            $query->where('viewed', $request->viewed === 'yes');
        }

        // ?relevant=yes — yalnız PHP/Laravel fokuslu elanlar (remote tələbi olmadan).
        if ($request->filled('relevant')) {
            $query->where('relevant', $request->relevant === 'yes');
        }

        if ($request->filled('applied')) {
            $query->where('applied', $request->applied === 'yes');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        // Senior/Mid Laravel + remote + USD/EUR əvvəl gəlsin deyə prioritetə görə sıralanır.
        $vacancies = $query->orderByDesc('priority_score')->latest()->paginate(10)->withQueryString();

        $sources = Vacancy::distinct()->orderBy('source')->pluck('source');

        return view('vacancies.index', compact('vacancies', 'sources', 'scope', 'azStats'));
    }

    /**
     * Mark the vacancy as viewed, then redirect to the original posting.
     */
    public function open(Vacancy $vacancy)
    {
        $vacancy->markViewed();

        return redirect()->away($vacancy->url);
    }

    /**
     * Toggle the "applied" flag for a vacancy.
     */
    public function toggleApplied(Request $request, Vacancy $vacancy)
    {
        $applied = ! $vacancy->applied;

        $vacancy->forceFill([
            'applied' => $applied,
            'applied_at' => $applied ? now() : null,
        ])->save();

        // AJAX sorğusu üçün JSON qaytar (səhifəni yeniləmədən, ona görə sürətli)
        if ($request->wantsJson()) {
            return response()->json([
                'applied' => $vacancy->applied,
                'applied_at' => optional($vacancy->applied_at)->format('d M Y, H:i'),
            ]);
        }

        return back();
    }
}
