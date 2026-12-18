<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->withSum('progress as total_points', 'points_awarded')
            ->withCount('progress as completed_count')
            ->orderByDesc('total_points')
            ->orderBy('name')
            ->limit(100)
            ->get();

        return view('leaderboard.index', compact('users'));
    }
}
