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
            'total_subscribers'  => Subscriber::count(),
            'active_subscribers' => Subscriber::where('active', true)->count(),
            'today_vacancies'    => Vacancy::whereDate('created_at', today())->count(),
        ];

        $recentVacancies = Vacancy::latest()->limit(10)->get();

        $sourceStats = Vacancy::selectRaw('source, count(*) as count')
            ->groupBy('source')
            ->orderByDesc('count')
            ->get();

        return view('dashboard.index', compact('stats', 'recentVacancies', 'sourceStats'));
    }
}
