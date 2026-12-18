<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Challenge;
use App\Models\Progress;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $userProgress = $user->progress()->pluck('points_awarded', 'challenge_id');

        $activeChallenges = Challenge::query()
            ->active()
            ->orderBy('points')
            ->orderBy('title')
            ->get();

        $completedChallenges = $user->progress()
            ->with('challenge')
            ->latest('completed_at')
            ->get()
            ->pluck('challenge')
            ->filter();

        $recentSubmissions = Submission::query()
            ->where('user_id', $user->getKey())
            ->with('challenge:id,title,slug')
            ->latest()
            ->limit(8)
            ->get();

        $announcements = Announcement::query()
            ->published()
            ->latest()
            ->limit(3)
            ->get();

        $progressPercent = $activeChallenges->count() > 0
            ? (int) round(($completedChallenges->count() / $activeChallenges->count()) * 100)
            : 0;

        return view('dashboard', [
            'activeChallenges' => $activeChallenges,
            'completedChallenges' => $completedChallenges,
            'userProgress' => $userProgress,
            'totalPoints' => $user->totalPoints(),
            'recentSubmissions' => $recentSubmissions,
            'announcements' => $announcements,
            'progressPercent' => min(100, $progressPercent),
        ]);
    }
}
