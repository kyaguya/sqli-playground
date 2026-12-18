<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Challenge;
use App\Models\Submission;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::query()->count(),
            'total_challenges' => Challenge::query()->count(),
            'active_challenges' => Challenge::query()->active()->count(),
            'total_submissions' => Submission::query()->count(),
            'correct_submissions' => Submission::query()->where('is_correct', true)->count(),
            'inactive_challenges' => Challenge::query()->where('is_active', false)->count(),
        ];

        $recentActivity = AuditLog::query()->with('user:id,name')->latest()->limit(10)->get();
        $recentSubmissions = Submission::query()
            ->with(['user:id,name', 'challenge:id,title,slug'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentActivity' => $recentActivity,
            'recentSubmissions' => $recentSubmissions,
        ]);
    }
}
