<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;

class SubscriberAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Subscriber::query();

        if ($request->filled('status')) {
            $query->where('active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%");
            });
        }

        $subscribers = $query->latest()->paginate(10)->withQueryString();

        $totalCount    = Subscriber::count();
        $activeCount   = Subscriber::where('active', true)->count();
        $inactiveCount = Subscriber::where('active', false)->count();

        return view('subscribers.index', compact('subscribers', 'totalCount', 'activeCount', 'inactiveCount'));
    }
}
