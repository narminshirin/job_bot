<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use Illuminate\Http\Request;

class VacancyAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Vacancy::query();

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('sent')) {
            $query->where('sent', $request->sent === 'yes');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%");
            });
        }

        $vacancies = $query->latest()->paginate(20)->withQueryString();

        $sources = Vacancy::distinct()->orderBy('source')->pluck('source');

        return view('vacancies.index', compact('vacancies', 'sources'));
    }
}
