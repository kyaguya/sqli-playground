<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Submission::query()->with(['user:id,name,email', 'challenge:id,title,slug']);

        $challengeId = $request->query('challenge_id');
        if (is_numeric($challengeId)) {
            $query->where('challenge_id', (int) $challengeId);
        }

        $submissions = $query->latest()->paginate(25)->withQueryString();
        $challenges = Challenge::query()->orderBy('title')->get(['id', 'title']);
        $stats = [
            'total' => Submission::query()->count(),
            'correct' => Submission::query()->where('is_correct', true)->count(),
            'incorrect' => Submission::query()->where('is_correct', false)->count(),
        ];

        return view('admin.submissions.index', [
            'submissions' => $submissions,
            'challenges' => $challenges,
            'stats' => $stats,
            'selectedChallenge' => is_numeric($challengeId) ? (int) $challengeId : null,
        ]);
    }
}
