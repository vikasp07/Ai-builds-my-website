<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $businesses = Auth::user()
            ->businesses()
            ->withCount(['sources', 'facts', 'questions'])
            ->latest()
            ->get();

        return view('dashboard', compact('businesses'));
    }
}
