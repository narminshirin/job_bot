<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\Vacancy;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_vacancies'    => Vacancy::count(),
            'sent_vacancies'     => Vacancy::where('sent', true)->count(),
            'unsent_vacancies'   => Vacancy::where('sent', false)->count(),
            'viewed_vacancies'   => Vacancy::where('viewed', true)->count(),
            // "Baxılmamış" = yalnız PHP/Laravel (relevant) növbəsi — aşağıdakı siyahı ilə eyni dəst.
            'unviewed_vacancies' => Vacancy::where('relevant', true)->where('viewed', false)->count(),
            'applied_vacancies'  => Vacancy::where('applied', true)->count(),
            'total_subscribers'  => Subscriber::count(),
            'active_subscribers' => Subscriber::where('active', true)->count(),
            'today_vacancies'    => Vacancy::whereDate('created_at', today())->count(),
        ];

        // Dashboard yalnız baxılmamış PHP/Laravel elanlarını göstərir (prioritetə görə).
        // Yuxarıdakı "Baxılmamış" stat kartı ilə (unviewed_vacancies) eyni dəsti verir.
        // Açılan (baxılan) elan siyahıdan düşür — bu, "baxılacaq işlər" növbəsidir.
        $vacancies = Vacancy::where('relevant', true)
            ->where('viewed', false)
            ->orderByDesc('priority_score')
            ->latest()
            ->paginate(10);

        $sourceStats = Vacancy::selectRaw('source, count(*) as count')
            ->groupBy('source')
            ->orderByDesc('count')
            ->get();

        return view('dashboard.index', compact('stats', 'vacancies', 'sourceStats'));
    }
}
